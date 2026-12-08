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
            $statement = $pdo->prepare('SELECT crop_name FROM crops WHERE crop_id = :crop_id AND member_id = :member_id');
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

    $_SESSION['measurement_csrf'] ??= bin2hex(random_bytes(32));
    $retry = $crop ? ($_SESSION['crop_record_retry'][$cropId] ?? []) : [];
    if ($crop) {
        unset($_SESSION['crop_record_retry'][$cropId]);
    }
    $values = $retry['values'] ?? [];
    $showMeasurement = ($values['record_type'] ?? '') === 'measurement';
    $value = static fn (string $field): string => htmlspecialchars($values[$field] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 기록 추가</title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
        <script defer src="/Nuvia/assets/js/crop-record.js?v=<?= filemtime(__DIR__ . '/../../assets/js/crop-record.js') ?>"></script>
    </head>
    <body>
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace record-editor">
            <div class="record-editor-content">
                <?php if ($crop): ?>
                    <a class="back-link" href="/Nuvia/pages/crops/detail.php?id=<?= $cropId ?>">← 작물 상세로 돌아가기</a>
                <?php endif; ?>
                <h1>기록 추가</h1>
                <?php if ($error !== ''): ?>
                    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <p class="record-crop-name"><?= htmlspecialchars($crop['crop_name'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (isset($retry['message'])): ?>
                        <p role="alert"><?= htmlspecialchars($retry['message'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <form class="panel editor" method="post" action="/Nuvia/actions/measurements/register.php">
                        <input type="hidden" name="crop_id" value="<?= $cropId ?>">
                        <input type="hidden" name="measurement_csrf" value="<?= htmlspecialchars($_SESSION['measurement_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                        <div class="editor-fields record-editor-fields">
                            <label for="record-type">기록 유형
                                <select id="record-type" name="record_type" required>
                                    <option value=""></option>
                                    <option value="measurement" <?= $showMeasurement ? 'selected' : '' ?>>환경 측정</option>
                                    <option value="other" <?= ($values['record_type'] ?? '') === 'other' ? 'selected' : '' ?>>그 외</option>
                                </select>
                            </label>
                            <label>기록명
                                <input name="title" maxlength="100" value="<?= $value('title') ?>" required>
                            </label>
                            <label>기록 설명
                                <input name="description" maxlength="1000" value="<?= $value('description') ?>">
                            </label>
                            <label>기록일
                                <input type="date" name="recorded_on" min="1000-01-01" max="9999-12-31" value="<?= $value('recorded_on') ?>" required>
                            </label>
                            <fieldset id="record-measurement-fields" <?= $showMeasurement ? '' : 'hidden disabled' ?>>
                                <legend>환경 측정값</legend>
                                <label>온도 (°C)
                                    <input name="temperature" type="number" min="-999.99" max="999.99" step="0.01" value="<?= $value('temperature') ?>" required>
                                </label>
                                <label>상대습도 (%)
                                    <input name="humidity" type="number" min="0" max="100" step="0.01" value="<?= $value('humidity') ?>" required>
                                </label>
                                <label>토양 수분 (%)
                                    <input name="soil_moisture" type="number" min="0" max="100" step="0.01" value="<?= $value('soil_moisture') ?>" required>
                                </label>
                                <label>측정 시각
                                    <input name="measurement_time" type="time" value="<?= $value('measurement_time') ?>" required>
                                </label>
                            </fieldset>
                        </div>
                        <div class="form-actions">
                            <a class="button button-secondary" href="/Nuvia/pages/crops/detail.php?id=<?= $cropId ?>">취소</a>
                            <button type="submit">추가하기</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </main>
    </body>
</html>
