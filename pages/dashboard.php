<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    require __DIR__ . '/../app/environment.php';
    $cropCount = null;
    $favoriteCount = null;
    $zones = [];
    $selectedZone = null;
    $measurements = [];
    $loadError = '';
    $recentRecords = [];
    $recentRecordsError = '';
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Seoul'));
    $periodStart = $today->modify('-6 days');

    try {
        require __DIR__ . '/../app/db.php';

        $cropStatement = $pdo->prepare(
            'SELECT COUNT(*) AS crop_count,
                    COUNT(CASE WHEN is_favorite = 1 THEN 1 END) AS favorite_count
             FROM crops
             WHERE member_id = :user_id'
        );
        $cropStatement->execute(['user_id' => $userId]);

        $counts = $cropStatement->fetch(PDO::FETCH_ASSOC);
        $cropCount = (int) $counts['crop_count'];
        $favoriteCount = (int) $counts['favorite_count'];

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

    try {
        if (!isset($pdo)) {
            throw new PDOException('Dashboard database connection unavailable');
        }
        $recentStatement = $pdo->prepare(
            "SELECT c.crop_id, c.crop_name, z.zone_name, r.title, r.recorded_on as recorded_at
            from crop_records r
            join crops c on c.crop_id = r.crop_id
            left join zones z on z.zone_id = c.zone_id
            where c.member_id = :record_member
            and r.measurement_id is null

            union all

            select c.crop_id, c.crop_name, z.zone_name,
                coalesce(r.title, '환경 측정') as title,
                m.measured_at as recorded_at
            from measurements m
            join crops c on c.crop_id = m.crop_id
            left join zones z on z.zone_id = c.zone_id
            left join crop_records r
                on r.measurement_id = m.measurement_id and r.crop_id = c.crop_id
            where c.member_id = :measurement_member

            order by recorded_at desc
            limit 3"
        );

        $recentStatement -> execute([
            'record_member' => $userId,
            'measurement_member' => $userId,
        ]);

        $recentRecords = $recentStatement->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $recentRecordsError = '최근 기록을 불러오지 못했어요.';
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
                        <dt><a class="farm-summary-link" href="/Nuvia/pages/crops/crop_overview.php?favorites=1">관심 작물</a></dt>
                        <dd><?= $favoriteCount === null ? '—' : $favoriteCount . '개' ?></dd>
                    </div>
                    <div class="panel farm-summary-row">
                        <dt><a class="farm-summary-link" href="/Nuvia/pages/environment.php">구역</a></dt>
                        <dd><?= $loadError !== '' && $zones === [] ? '—' : count($zones) . '개' ?></dd>
                    </div>
                </dl>
            </section>

            <div class="dashboard-activity">
                <?php $showTrendZonePicker = true; require __DIR__ . '/../includes/environment_trend.php'; ?>

                <section class="dashboard-recent" aria-labelledby="dashboard-recent-title">
                    <h2 id="dashboard-recent-title">최근 기록</h2>
                    <div class="panel dashboard-recent-card">
                    <?php if ($recentRecordsError !== ''): ?>
                        <p role="alert"><?= $recentRecordsError ?></p>
                    <?php elseif ($recentRecords === []): ?>
                        <p class="muted">아직 등록된 기록이 없어요.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($recentRecords as $record): ?>
                                <li>
                                    <a href="/Nuvia/pages/crops/detail.php?id=<?= (int) $record['crop_id'] ?>#measurements">
                                        <span class="dashboard-record-label">
                                            <strong><?= htmlspecialchars($record['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                                            <span class="muted"><?= htmlspecialchars($record['crop_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                        <span class="dashboard-record-zone muted"><?= htmlspecialchars($record['zone_name'] ?? '미지정', ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php $recordDate = substr($record['recorded_at'], 0, 10); ?>
                                        <time datetime="<?= htmlspecialchars($recordDate, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(str_replace('-', '.', substr($recordDate, 2)), ENT_QUOTES, 'UTF-8') ?></time>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    </div>
                </section>
            </div>
        </main>
    </body>
</html>
