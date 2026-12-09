<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    require __DIR__ . '/../app/environment.php';
    $_SESSION['environment_csrf'] ??= bin2hex(random_bytes(32));
    $isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($isPost && (!is_string($_POST['environment_csrf'] ?? null)
        || !hash_equals($_SESSION['environment_csrf'], $_POST['environment_csrf']))) {
        http_response_code(403);
        exit('요청을 처리할 수 없어요.');
    }

    $recordExistingZone = array_key_exists('zone_id', $_GET);
    $zoneId = filter_input(INPUT_GET, 'zone_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $returnUrl = '/Nuvia/pages/environment.php';
    $title = $recordExistingZone ? '환경 기록 추가' : '센서 연결';
    $zoneName = '';
    $values = [];
    $error = '';
    $fieldErrors = [];
    $canEnterReadings = !$recordExistingZone;
    $seoul = new DateTimeZone('Asia/Seoul');
    $now = new DateTimeImmutable('now', $seoul);
    $recordedAtInput = $now->format('Y-m-d\TH:i');
    $recordedAtUtc = null;

    try {
        if ($recordExistingZone) {
            require __DIR__ . '/../app/db.php';
            $zones = environmentZones($pdo, $userId);
            if (is_int($zoneId) && isset($zones[$zoneId])) {
                $zoneName = $zones[$zoneId];
                $returnUrl .= '?zone_id=' . $zoneId;
                $canEnterReadings = true;
            } else {
                http_response_code(404);
                $error = '구역을 찾을 수 없어요.';
            }
        }

        if ($isPost && $canEnterReadings) {
            if ($recordExistingZone) {
                $submittedDate = $_POST['recorded_at'] ?? null;
                $recordedAtInput = is_string($submittedDate) ? substr($submittedDate, 0, 32) : '';
                $recordedAt = preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $recordedAtInput)
                    ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $recordedAtInput, $seoul)
                    : false;
                if ($recordedAt === false || $recordedAt->format('Y-m-d\TH:i') !== $recordedAtInput
                    || $recordedAt > $now || $recordedAt->getTimestamp() < 1 || $recordedAt->getTimestamp() > 2147483647) {
                    $fieldErrors['recorded_at'] = '현재 시각까지의 유효한 측정일시를 입력해 주세요.';
                } else {
                    $recordedAtUtc = $recordedAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                }
            } else {
                $submittedZone = $_POST['zone_name'] ?? null;
                $zoneName = is_string($submittedZone) ? mb_substr(trim($submittedZone), 0, 101, 'UTF-8') : '';
                if ($zoneName === '' || mb_strlen($zoneName, 'UTF-8') > 100) {
                    $fieldErrors['zone_name'] = '구역 이름을 1~100자로 입력해 주세요.';
                }
            }
            foreach ($environmentFields as $name => [$label, $unit, $min, $max]) {
                $submitted = $_POST[$name] ?? null;
                $values[$name] = is_string($submitted) ? substr($submitted, 0, 32) : '';
                if (!preg_match('/\A-?\d{1,10}(?:\.\d{1,2})?\z/', $values[$name])
                    || (float) $values[$name] < $min || (float) $values[$name] > $max) {
                    $fieldErrors[$name] = "입력 범위를 확인해 주세요 ({$min}~{$max} {$unit}, 소수 둘째 자리까지).";
                }
            }
            if ($fieldErrors === []) {
                if (!$recordExistingZone) {
                    require __DIR__ . '/../app/db.php';
                    $pdo->beginTransaction();
                    $zone = $pdo->prepare('INSERT INTO zones (zone_name) VALUES (:zone_name)');
                    $zone->execute(['zone_name' => $zoneName]);
                    $zoneId = (int) $pdo->lastInsertId();
                } else {
                    $pdo->exec("SET time_zone = '+00:00'");
                }

                $statement = $pdo->prepare(
                    'INSERT INTO environment_readings
                        (member_id, zone_id, air_temperature, air_humidity, soil_temperature,
                         solar_irradiance, wind_speed, co2, cumulative_solar, recorded_at)
                     VALUES (:member_id, :zone_id, :air_temperature, :air_humidity, :soil_temperature,
                             :solar_irradiance, :wind_speed, :co2, :cumulative_solar, COALESCE(:recorded_at, CURRENT_TIMESTAMP))'
                );
                $statement->execute($values + [
                    'member_id' => $userId, 'zone_id' => $zoneId,
                    'recorded_at' => $recordedAtUtc,
                ]);
                if (!$recordExistingZone) {
                    $pdo->commit();
                }
                $_SESSION['environment_saved'] = true;
                header('Location: /Nuvia/pages/environment.php?zone_id=' . $zoneId, true, 303);
                exit;
            }
            http_response_code(422);
        }
    } catch (PDOException $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($exception->getMessage());
        http_response_code(500);
        $error = !$isPost ? '구역 정보를 불러오지 못했어요.'
            : ($recordExistingZone ? '환경 기록을 저장하지 못했어요. 다시 시도해 주세요.'
                : '구역과 환경값을 저장하지 못했어요. 다시 시도해 주세요.');
    }

    $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - <?= $title ?></title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace sensor-editor">
            <a class="back-link sensor-back" href="<?= $returnUrl ?>">환경 관리로 돌아가기</a>
            <h1><?= $title ?></h1>
            <?php if ($error !== ''): ?>
                <p role="alert"><?= $escape($error) ?></p>
            <?php elseif ($fieldErrors !== []): ?>
                <p role="alert">구역과 입력값을 확인해 주세요.</p>
            <?php endif; ?>
            <?php if ($canEnterReadings): ?>
                <form class="panel editor" method="post">
                    <input type="hidden" name="environment_csrf" value="<?= $escape($_SESSION['environment_csrf']) ?>">
                    <div class="editor-fields sensor-fields">
                        <label for="zone_name">구역
                            <?php if ($recordExistingZone): ?>
                                <input id="zone_name" type="text" value="<?= $escape($zoneName) ?>" readonly>
                            <?php else: ?>
                                <input id="zone_name" name="zone_name" type="text" maxlength="100" required value="<?= $escape($zoneName) ?>"
                                    <?= isset($fieldErrors['zone_name']) ? 'aria-invalid="true" aria-describedby="zone-error"' : '' ?>>
                                <?php if (isset($fieldErrors['zone_name'])): ?>
                                    <span class="sensor-field-error" id="zone-error"><?= $escape($fieldErrors['zone_name']) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </label>
                        <?php if ($recordExistingZone): ?>
                            <label for="recorded_at">측정일시 <span class="sensor-unit">(한국 시간)</span>
                                <input id="recorded_at" name="recorded_at" type="datetime-local" required
                                    max="<?= $now->format('Y-m-d\TH:i') ?>" value="<?= $escape($recordedAtInput) ?>"
                                    <?= isset($fieldErrors['recorded_at']) ? 'aria-invalid="true" aria-describedby="recorded-at-error"' : '' ?>>
                                <?php if (isset($fieldErrors['recorded_at'])): ?>
                                    <span class="sensor-field-error" id="recorded-at-error"><?= $escape($fieldErrors['recorded_at']) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endif; ?>
                        <?php foreach ($environmentFields as $name => [$label, $unit, $min, $max]): ?>
                            <label for="<?= $name ?>"><?= $label ?> <span class="sensor-unit">(<?= $unit ?>)</span>
                                <input id="<?= $name ?>" name="<?= $name ?>" type="number" step="0.01"
                                    min="<?= $min ?>" max="<?= $max ?>" required value="<?= $escape($values[$name] ?? '') ?>"
                                    <?= isset($fieldErrors[$name]) ? 'aria-invalid="true" aria-describedby="' . $name . '-error"' : '' ?>>
                                <?php if (isset($fieldErrors[$name])): ?>
                                    <span class="sensor-field-error" id="<?= $name ?>-error"><?= $escape($fieldErrors[$name]) ?></span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-actions">
                        <a class="button button-secondary" href="<?= $returnUrl ?>">취소</a>
                        <button type="submit">저장하기</button>
                    </div>
                </form>
            <?php endif; ?>
        </main>
    </body>
</html>
