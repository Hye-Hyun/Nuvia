<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    require __DIR__ . '/../app/environment.php';
    $cropCount = null;
    $zones = [];
    $selectedZone = null;
    $measurements = [];
    $loadError = '';
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Seoul'));
    $periodStart = $today->modify('-6 days');

    try {
        require __DIR__ . '/../app/db.php';

        $cropStatement = $pdo->prepare('SELECT COUNT(*) FROM crops WHERE member_id = :user_id');
        $cropStatement->execute(['user_id' => $userId]);
        $cropCount = (int) $cropStatement->fetchColumn();

        $zones = environmentZones($pdo, $userId);
        $requestedZone = filter_input(INPUT_GET, 'zone_id', FILTER_VALIDATE_INT);
        $selectedZone = is_int($requestedZone) && isset($zones[$requestedZone])
            ? $requestedZone : array_key_first($zones);

        if ($selectedZone !== null) {
            $measurements = environmentDailyAverages($pdo, $userId, (int) $selectedZone, $periodStart, $today);
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $loadError = '대시보드 정보를 불러오지 못했어요. 다시 시도해 주세요.';
    }
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 대시보드</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
        <?php require __DIR__ . '/../includes/environment_trend_scripts.php'; ?>
    </head>
    <body class="dashboard-page">
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <header class="page-heading">
                <h1>대시보드</h1>
                <time datetime="<?= $today->format('Y-m-d') ?>"><?= $today->format('Y.m.d') ?></time>
            </header>

            <section class="farm-status" aria-labelledby="farm-status-title">
                <h2 id="farm-status-title">농장 현황</h2>
                <dl class="farm-summary">
                    <div class="panel farm-summary-row">
                        <dt><a class="farm-summary-link" href="/Nuvia/pages/crops/crop_overview.php">재배 작물</a></dt>
                        <dd><?= $cropCount === null ? '—' : $cropCount . '개' ?></dd>
                    </div>
                    <div class="panel farm-summary-row">
                        <dt>관심 작물</dt>
                        <dd class="farm-summary-pending">준비 중</dd>
                    </div>
                    <div class="panel farm-summary-row">
                        <dt>구역</dt>
                        <dd><?= $loadError !== '' && $zones === [] ? '—' : count($zones) . '개' ?></dd>
                    </div>
                </dl>
            </section>

            <?php $showTrendZonePicker = true; require __DIR__ . '/../includes/environment_trend.php'; ?>
        </main>
    </body>
</html>
