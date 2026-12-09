<?php
    session_start();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }
    require __DIR__ . '/../app/environment.php';

    $zoneId = filter_input(INPUT_GET, 'zone_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $returnUrl = '/Nuvia/pages/environment.php';
    $_SESSION['environment_threshold_csrf'] ??= bin2hex(random_bytes(32));
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($isPost && (!is_string($_POST['csrf'] ?? null)
        || !hash_equals($_SESSION['environment_threshold_csrf'], $_POST['csrf']))) {
        http_response_code(403);
        exit('요청을 처리할 수 없어요.');
    }

    $zoneName = null;
    $values = [];
    $errors = [];
    $error = '';
    try {
        require __DIR__ . '/../app/db.php';
        $zones = environmentZones($pdo, $userId);
        if (!is_int($zoneId) || !isset($zones[$zoneId])) {
            http_response_code(404);
            $error = '구역을 찾을 수 없어요.';
        } else {
            $zoneName = $zones[$zoneId];
            $returnUrl .= '?zone_id=' . $zoneId;
            if (!$isPost) {
                $values = environmentThresholds($pdo, $userId, $zoneId);
            } else {
                foreach ($environmentFields as $metric => [$label, $unit, $fieldMin, $fieldMax]) {
                    foreach (['minimum', 'maximum'] as $bound) {
                        $submitted = $_POST[$bound][$metric] ?? '';
                        $value = is_string($submitted) ? substr(trim($submitted), 0, 32) : null;
                        $values[$metric][$bound] = $value === '' ? null : $value;
                        if ($value === null || ($value !== '' && (!preg_match('/\A-?\d{1,10}(?:\.\d{1,2})?\z/', $value)
                            || (float) $value < $fieldMin || (float) $value > $fieldMax))) {
                            $errors[$metric] = '허용 범위 안에서 소수 둘째 자리까지 입력해 주세요.';
                        }
                    }
                    $minimum = $values[$metric]['minimum'];
                    $maximum = $values[$metric]['maximum'];
                    if (!isset($errors[$metric]) && $minimum !== null && $maximum !== null
                        && (float) $minimum > (float) $maximum) {
                        $errors[$metric] = '최소값은 최대값보다 클 수 없어요.';
                    }
                }
                if ($errors === []) {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'INSERT INTO environment_thresholds (member_id, zone_id, metric, minimum, maximum)
                         VALUES (:member_id, :zone_id, :metric, :minimum, :maximum)
                         ON DUPLICATE KEY UPDATE minimum = :new_minimum, maximum = :new_maximum'
                    );
                    foreach ($values as $metric => $bounds) {
                        $statement->execute($bounds + [
                            'member_id' => $userId, 'zone_id' => $zoneId, 'metric' => $metric,
                            'new_minimum' => $bounds['minimum'], 'new_maximum' => $bounds['maximum'],
                        ]);
                    }
                    $pdo->commit();
                    $_SESSION['environment_threshold_saved'] = true;
                    header('Location: ' . $returnUrl, true, 303);
                    exit;
                }
                http_response_code(422);
            }
        }
    } catch (PDOException $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($exception->getMessage());
        http_response_code(500);
        $error = $isPost ? '정상 범위를 저장하지 못했어요.' : '정상 범위를 불러오지 못했어요.';
        if (!$isPost) {
            $zoneName = null;
        }
    }
    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 정상 범위 설정</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace sensor-editor">
            <a class="back-link sensor-back" href="<?= $escape($returnUrl) ?>">환경 관리로 돌아가기</a>
            <h1>정상 범위 설정</h1>
            <?php if ($error !== ''): ?>
                <p role="alert"><?= $escape($error) ?></p>
            <?php elseif ($errors !== []): ?>
                <p role="alert">입력한 정상 범위를 확인해 주세요.</p>
            <?php endif; ?>
            <?php if ($zoneName !== null): ?>
                <form class="panel editor" method="post">
                    <input type="hidden" name="csrf" value="<?= $escape($_SESSION['environment_threshold_csrf']) ?>">
                    <h2><?= $escape($zoneName) ?></h2>
                    <p class="muted">최소값 또는 최대값을 비워 두면 해당 기준을 적용하지 않아요.</p>
                    <div class="editor-fields sensor-fields">
                        <?php foreach ($environmentFields as $metric => [$label, $unit, $fieldMin, $fieldMax]): ?>
                            <fieldset class="environment-threshold-field">
                                <legend><?= $label ?> (<?= $unit ?>)</legend>
                                <div class="environment-threshold-bounds">
                                    <?php foreach (['minimum' => '최소값', 'maximum' => '최대값'] as $bound => $boundLabel): ?>
                                        <label><?= $boundLabel ?>
                                            <input type="number" name="<?= $bound ?>[<?= $metric ?>]" step="0.01"
                                                min="<?= $fieldMin ?>" max="<?= $fieldMax ?>"
                                                value="<?= $escape($values[$metric][$bound] ?? '') ?>">
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <?php if (isset($errors[$metric])): ?>
                                    <p class="sensor-field-error"><?= $escape($errors[$metric]) ?></p>
                                <?php endif; ?>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-actions">
                        <a class="button button-secondary" href="<?= $escape($returnUrl) ?>">취소</a>
                        <button type="submit">저장하기</button>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </body>
</html>
