<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $cropId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    $crop = false;
    $error = '';

    try {
        if (is_int($cropId)) {
            require __DIR__ . '/../../app/db.php';

            $statement = $pdo->prepare(
                'SELECT crops.crop_name, crops.variety, crops.transplant_date,
                        crops.expected_harvest_date, zones.zone_name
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
    $measurementError = '';
    $measurementFlash = '';
    if ($crop !== false) {
        $_SESSION['measurement_csrf'] ??= bin2hex(random_bytes(32));
        $measurementFlash = $_SESSION['measurement_flash'][$cropId] ?? '';
        unset($_SESSION['measurement_flash'][$cropId]);

        try {
            $statement = $pdo->prepare(
                'SELECT temperature, humidity, soil_moisture, measured_at
                 FROM measurements WHERE crop_id = :crop_id
                 ORDER BY measured_at DESC, measurement_id DESC LIMIT 10'
            );
            $statement->execute(['crop_id' => $cropId]);
            $measurements = $statement->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $measurementError = '측정 기록을 불러오지 못했어요.';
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
        <main class="workspace">
            <a class="back-link" href="/Nuvia/pages/crops/crop_overview.php">← 목록으로 돌아가기</a>
            <h1><?= htmlspecialchars($crop['crop_name'] ?? '작물 상세', ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php else: ?>
                <section class="panel">
                    <h2>작물 정보</h2>
                    <dl class="crop-facts">
                    <dt>품종</dt>
                    <dd><?= htmlspecialchars($crop['variety'] ?? '미입력', ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>정식일</dt>
                    <dd><?= htmlspecialchars($crop['transplant_date'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>수확 예정일</dt>
                    <dd><?= htmlspecialchars($crop['expected_harvest_date'], ENT_QUOTES, 'UTF-8') ?></dd>
                    <dt>재배 구역</dt>
                    <dd><?= htmlspecialchars($crop['zone_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </dl>
                </section>
                <section id="measurements" class="panel">
                    <h2>최근 측정 기록</h2>
                    <?php if ($measurementFlash !== ''): ?>
                        <p role="status"><?= htmlspecialchars($measurementFlash, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if ($measurementError !== ''): ?>
                        <p role="alert"><?= htmlspecialchars($measurementError, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php else: ?>
                        <?php if ($measurements === []): ?>
                            <p>등록된 측정 기록이 없어요.</p>
                        <?php else: ?>
                            <ul class="record-list">
                                <?php foreach ($measurements as $measurement): ?>
                                    <li>
                                        <?= htmlspecialchars($measurement['measured_at'], ENT_QUOTES, 'UTF-8') ?> ·
                                        온도 <?= htmlspecialchars($measurement['temperature'], ENT_QUOTES, 'UTF-8') ?> ℃ ·
                                        상대습도 <?= htmlspecialchars($measurement['humidity'], ENT_QUOTES, 'UTF-8') ?>% ·
                                        토양 수분 <?= htmlspecialchars($measurement['soil_moisture'], ENT_QUOTES, 'UTF-8') ?>%
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <details>
                            <summary class="button button-secondary">+ 기록 추가</summary>
                            <form method="post" action="/Nuvia/actions/measurements/register.php">
                                <input type="hidden" name="crop_id" value="<?= $cropId ?>">
                                <input type="hidden" name="measurement_csrf" value="<?= htmlspecialchars($_SESSION['measurement_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                <label for="temperature">온도 (℃)</label>
                                <input id="temperature" name="temperature" type="number" min="-999.99" max="999.99" step="0.01" required>
                                <label for="humidity">상대습도 (%)</label>
                                <input id="humidity" name="humidity" type="number" min="0" max="100" step="0.01" required>
                                <label for="soil_moisture">토양 수분 (%)</label>
                                <input id="soil_moisture" name="soil_moisture" type="number" min="0" max="100" step="0.01" required>
                                <label for="measured_at">측정일시</label>
                                <input id="measured_at" name="measured_at" type="datetime-local" required>
                                <button type="submit">기록 저장</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

        </main>
    </body>
</html>
