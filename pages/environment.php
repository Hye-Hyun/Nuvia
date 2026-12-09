<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    require __DIR__ . '/../app/environment.php';
    $zones = [];
    $zoneId = null;
    $reading = false;
    $error = '';
    $loadError = '';
    $measurements = [];
    $thresholds = [];
    $thresholdError = '';
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Seoul'));
    $periodStart = $today->modify('-6 days');
    $saved = $_SESSION['environment_saved'] ?? false;
    $thresholdsSaved = $_SESSION['environment_threshold_saved'] ?? false;
    unset($_SESSION['environment_saved']);
    unset($_SESSION['environment_threshold_saved']);

    try {
        require __DIR__ . '/../app/db.php';
        $zones = environmentZones($pdo, $userId);
        $requestedZone = filter_input(INPUT_GET, 'zone_id', FILTER_VALIDATE_INT);
        $zoneId = is_int($requestedZone) && isset($zones[$requestedZone])
            ? $requestedZone
            : array_key_first($zones);

        if ($zoneId !== null) {
            $reading = latestEnvironmentReading($pdo, $userId, (int) $zoneId);
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = '환경값을 불러오지 못했어요.';
    }

    if ($error === '' && $zoneId !== null) {
        try {
            $thresholds = environmentThresholds($pdo, $userId, (int) $zoneId);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $thresholdError = '구역의 정상 범위를 불러오지 못했어요.';
        }
        try {
            $measurements = environmentDailyAverages($pdo, $userId, (int) $zoneId, $periodStart, $today);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $loadError = '환경 변화 기록을 불러오지 못했어요.';
        }
    } elseif ($error !== '') {
        $loadError = $error;
    }
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 환경 관리</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
        <?php require __DIR__ . '/../includes/environment_trend_scripts.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <header class="page-heading">
                <h1>환경 관리</h1>
                <a class="button button-secondary" href="/Nuvia/pages/environment_sensor.php">센서 연결</a>
            </header>
            <?php if ($saved): ?>
                <p role="status">환경값을 저장했어요.</p>
            <?php endif; ?>
            <?php if ($thresholdsSaved): ?>
                <p role="status">구역의 정상 범위를 저장했어요.</p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="panel notice" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif (!$reading): ?>
                <p class="panel notice">이 구역에 입력된 환경값이 없어요.</p>
            <?php endif; ?>
            <section class="environment">
                <div class="page-heading environment-heading">
                    <h2>농장 환경</h2>
                    <?php if ($zones !== []): ?>
                        <form class="trend-controls" method="get">
                            <label for="environment-zone">구역</label>
                            <select id="environment-zone" name="zone_id">
                                <?php foreach ($zones as $id => $zoneName): ?>
                                    <option value="<?= (int) $id ?>" <?= (int) $id === $zoneId ? 'selected' : '' ?>><?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button-secondary" type="submit">보기</button>
                        </form>
                    <?php endif; ?>
                </div>
                <?php if ($thresholdError !== ''): ?>
                    <p role="alert"><?= $thresholdError ?></p>
                <?php endif; ?>
                <dl class="environment-grid">
                    <?php foreach ($environmentFields as $name => [$label, $unit]): ?>
                        <?php
                            $value = $reading[$name] ?? null;
                            $minimum = $thresholds[$name]['minimum'] ?? null;
                            $maximum = $thresholds[$name]['maximum'] ?? null;
                            $status = '';
                            if ($value !== null && $minimum !== null && (float) $value < (float) $minimum) {
                                $status = '최소 기준 미만 (' . (float) $minimum . ' ' . $unit . ')';
                            } elseif ($value !== null && $maximum !== null && (float) $value > (float) $maximum) {
                                $status = '최대 기준 초과 (' . (float) $maximum . ' ' . $unit . ')';
                            }
                        ?>
                        <div class="panel<?= $status !== '' ? ' environment-out-of-range' : '' ?>">
                            <dt><?= $label ?></dt>
                            <dd<?= $value === null ? ' aria-label="측정값 없음"' : '' ?>>
                                <?= $value === null ? '—' : (float) $value . ' ' . $unit ?>
                                <?php if ($status !== ''): ?>
                                    <span class="environment-reading-status"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
                <?php if ($zoneId !== null && $error === ''): ?>
                    <div class="environment-record-actions">
                        <a href="/Nuvia/pages/environment_sensor.php?zone_id=<?= (int) $zoneId ?>">환경 기록 추가</a>
                        <a href="/Nuvia/pages/environment_thresholds.php?zone_id=<?= (int) $zoneId ?>">정상 범위 설정</a>
                    </div>
                <?php endif; ?>
            </section>
            <?php
                $selectedZone = $zoneId;
                $showTrendZonePicker = false;
                require __DIR__ . '/../includes/environment_trend.php';
            ?>
        </main>
    </body>
</html>
