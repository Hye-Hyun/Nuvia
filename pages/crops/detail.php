<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $_SESSION['favorite_csrf'] ??= bin2hex(random_bytes(32));
    $_SESSION['crop_delete_csrf'] ??= bin2hex(random_bytes(32));

    $cropId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    require __DIR__ . '/../../app/environment.php';
    $crop = false;
    $error = '';

    try {
        if (is_int($cropId)) {
            require __DIR__ . '/../../app/db.php';

            $statement = $pdo->prepare(
                'SELECT crops.crop_name, crops.variety, crops.transplant_date,
                        crops.expected_harvest_date, crops.zone_id, zones.zone_name,
                        crops.is_favorite
                 FROM crops
                 JOIN zones ON zones.zone_id = crops.zone_id
                 WHERE crops.crop_id = :crop_id AND crops.member_id = :member_id'
            );
            $statement->execute(['crop_id' => $cropId, 'member_id' => $userId]);
            $crop = $statement->fetch(PDO::FETCH_ASSOC);
        }

        if ($crop === false) {
            http_response_code(404);
            $error = '작물을 찾을 수 없어요.';
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = '작물 정보를 불러오지 못했어요. 다시 시도해 주세요.';
    }

    $measurements = [];
    $environmentError = '';
    $zoneReading = false;
    $measurementFlash = '';
    $records = [];
    $recordsError = '';
    if ($crop !== false) {
        $_SESSION['measurement_csrf'] ??= bin2hex(random_bytes(32));
        $measurementFlash = $_SESSION['measurement_flash'][$cropId] ?? '';
        unset($_SESSION['measurement_flash'][$cropId]);

        try {
            $zoneReading = latestEnvironmentReading($pdo, $userId, (int) $crop['zone_id']);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $environmentError = '구역 환경값을 불러오지 못했어요.';
        }

        try {
            $statement = $pdo->prepare(
                'SELECT temperature, humidity, soil_moisture, measured_at,
                        NULL AS title, NULL AS description
                 FROM measurements WHERE crop_id = :crop_id
                 ORDER BY measured_at DESC, measurement_id DESC LIMIT 10'
            );
            $statement->execute(['crop_id' => $cropId]);
            $measurements = $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
        }

        $records = $measurements;
        try {
            $statement = $pdo->prepare(
                'SELECT m.measured_at AS recorded_at, m.measurement_id,
                        m.temperature, m.humidity, m.soil_moisture, r.title, r.description, r.record_id
                 FROM measurements m
                 LEFT JOIN crop_records r ON r.measurement_id = m.measurement_id AND r.crop_id = m.crop_id
                 WHERE m.crop_id = :measurement_crop_id
                 UNION ALL
                 SELECT recorded_on, NULL, NULL, NULL, NULL, title, description, record_id
                 FROM crop_records WHERE crop_id = :record_crop_id AND measurement_id IS NULL
                 ORDER BY recorded_at DESC, record_id DESC, measurement_id DESC LIMIT 10'
            );
            $statement->execute(['measurement_crop_id' => $cropId, 'record_crop_id' => $cropId]);
            $records = $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $recordsError = '전체 기록을 불러오지 못했어요.';
        }
    }
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 작물 상세</title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace crop-detail">
            <a class="back-link" href="/Nuvia/pages/crops/crop_overview.php">← 목록으로 돌아가기</a>
            <header class="page-heading crop-detail-heading">
                <h1><?= htmlspecialchars($crop['crop_name'] ?? '작물 상세', ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if ($crop !== false): ?>
                    <?php $isFavorite = (int) $crop['is_favorite'] === 1; ?>
                    <div class="crop-detail-actions">
                        <form method="post" action="/Nuvia/actions/crops/favorite.php">
                            <input type="hidden" name="crop_id" value="<?= (int) $cropId ?>">
                            <input type="hidden" name="is_favorite" value="<?= $isFavorite ? 0 : 1 ?>">
                            <input type="hidden" name="favorite_csrf"
                                value="<?= htmlspecialchars($_SESSION['favorite_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                            <button class="button-secondary crop-favorite-button" type="submit">
                                <span aria-hidden="true"><?= $isFavorite ? '♥' : '♡' ?></span>
                                <?= $isFavorite ? '관심 해제' : '관심 작물' ?>
                            </button>
                        </form>
                        <a class="button button-secondary crop-edit-button" href="/Nuvia/pages/crops/form.php?id=<?= (int) $cropId ?>">
                            <span aria-hidden="true">✎</span> 정보 수정
                        </a>
                    </div>
                <?php endif; ?>
            </header>
            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <section class="crop-detail-info" aria-labelledby="crop-info-title">
                    <h2 id="crop-info-title">작물 정보</h2>
                    <dl class="panel crop-facts">
                        <div>
                            <dt>품종</dt>
                            <dd><?= htmlspecialchars($crop['variety'] ?: '—', ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>구역</dt>
                            <dd><?= htmlspecialchars($crop['zone_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div>
                            <dt>정식일</dt>
                            <dd><time datetime="<?= htmlspecialchars($crop['transplant_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(str_replace('-', '.', $crop['transplant_date']), ENT_QUOTES, 'UTF-8') ?></time></dd>
                        </div>
                        <div>
                            <dt>수확 예정일</dt>
                            <dd><time datetime="<?= htmlspecialchars($crop['expected_harvest_date'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(str_replace('-', '.', $crop['expected_harvest_date']), ENT_QUOTES, 'UTF-8') ?></time></dd>
                        </div>
                    </dl>
                </section>

                    <section class="crop-environment" aria-labelledby="crop-environment-title">
                        <h2 id="crop-environment-title">환경</h2>
                        <?php if ($environmentError !== ''): ?>
                            <p class="panel" role="alert"><?= htmlspecialchars($environmentError, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php elseif (!$zoneReading): ?>
                            <p class="panel muted">이 구역에 입력된 환경값이 없어요.</p>
                        <?php else: ?>
                            <dl class="crop-environment-grid">
                                <?php foreach (['air_temperature', 'soil_temperature', 'air_humidity', 'solar_irradiance'] as $field): ?>
                                    <?php [$label, $unit] = $environmentFields[$field]; ?>
                                    <div class="panel">
                                        <dt><?= $field === 'solar_irradiance' ? '일사량' : $label ?></dt>
                                        <dd><?= (float) $zoneReading[$field] ?> <?= $unit ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                    </section>

                <section id="measurements" class="crop-records" aria-labelledby="crop-records-title">
                    <div class="crop-records-heading">
                        <h2 id="crop-records-title">최근 기록</h2>
                        <a class="button button-secondary crop-record-add" href="/Nuvia/pages/crops/record.php?id=<?= $cropId ?>"><span aria-hidden="true">+</span> 기록 추가</a>
                    </div>
                    <?php if ($measurementFlash !== ''): ?>
                        <p role="status"><?= htmlspecialchars($measurementFlash, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($recordsError !== ''): ?>
                        <p role="alert"><?= htmlspecialchars($recordsError, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php elseif ($records === []): ?>
                        <p class="muted">등록된 기록이 없어요.</p>
                    <?php endif; ?>
                    <?php if ($records !== []): ?>
                        <ul class="panel record-list" role="list">
                            <?php foreach ($records as $record): ?>
                                <?php
                                    $isMeasurement = $record['temperature'] !== null;
                                    $recordedAt = new DateTimeImmutable($record['recorded_at'] ?? $record['measured_at']);
                                ?>
                                <li>
                                    <strong><?= htmlspecialchars($record['title'] ?? '환경 측정', ENT_QUOTES, 'UTF-8') ?></strong>
                                    <time class="muted" datetime="<?= $recordedAt->format($isMeasurement ? 'Y-m-d\TH:i:s' : 'Y-m-d') ?>"><?= $recordedAt->format('Y.m.d') ?><?php if ($isMeasurement): ?><span class="record-time"> <?= $recordedAt->format('H:i') ?></span><?php endif; ?></time>
                                    <div class="record-notes">
                                        <?php if ($isMeasurement): ?>
                                            <div class="record-values">
                                                <span>온도 <?= (float) $record['temperature'] ?>°C</span>
                                                <span>상대습도 <?= (float) $record['humidity'] ?>%</span>
                                                <span>토양 수분 <?= (float) $record['soil_moisture'] ?>%</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!$isMeasurement || $record['description'] !== null): ?>
                                            <span class="record-description muted"><?= htmlspecialchars($record['description'] ?? '특이사항 없음', ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <div class="crop-delete-control">
                    <button class="crop-delete-button" id="crop-delete-open" type="button"
                        aria-haspopup="dialog" aria-controls="crop-delete-dialog">작물 삭제하기</button>
                </div>

                <dialog class="crop-delete-dialog" id="crop-delete-dialog"
                    aria-labelledby="crop-delete-title" aria-describedby="crop-delete-description">
                    <h2 id="crop-delete-title">작물을 삭제할까요?</h2>
                    <p id="crop-delete-description">작물을 삭제하면 기록한 정보들을 다시 볼 수 없어요.</p>
                    <form class="crop-delete-form" method="post" action="/Nuvia/actions/crops/delete.php">
                        <input type="hidden" name="crop_id" value="<?= (int) $cropId ?>">
                        <input type="hidden" name="crop_delete_csrf"
                            value="<?= htmlspecialchars($_SESSION['crop_delete_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button-secondary" id="crop-delete-cancel" type="button" autofocus>취소</button>
                        <button class="crop-delete-confirm" type="submit">삭제하기</button>
                    </form>
                </dialog>

                <script>
                    const deleteDialog = document.getElementById('crop-delete-dialog');
                    document.getElementById('crop-delete-open').addEventListener('click', () => deleteDialog.showModal());
                    document.getElementById('crop-delete-cancel').addEventListener('click', () => deleteDialog.close());
                </script>

            <?php endif; ?>

        </main>
    </body>
</html>
