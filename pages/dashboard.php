<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    require __DIR__ . '/../app/environment.php';
    $cropMetrics = [
        'temperature' => ['작물 측정 온도', '°C'],
        'humidity' => ['작물 측정 상대습도', '%'],
        'soil_moisture' => ['토양 수분', '%'],
    ];
    $trendMetrics = $environmentFields + $cropMetrics;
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
            $range = [
                'user_id' => $userId,
                'zone_id' => $selectedZone,
                'period_start' => $periodStart->format('Y-m-d H:i:s'),
                'period_end' => $today->modify('+1 day')->format('Y-m-d H:i:s'),
            ];

            // TIMESTAMP dates must use the same timezone as the visible chart dates.
            $pdo->exec("SET time_zone = '+09:00'");
            $statement = $pdo->prepare(
                'SELECT DATE(recorded_at) AS measured_on,
                        AVG(air_temperature) AS air_temperature, AVG(air_humidity) AS air_humidity,
                        AVG(soil_temperature) AS soil_temperature, AVG(solar_irradiance) AS solar_irradiance,
                        AVG(wind_speed) AS wind_speed, AVG(co2) AS co2, AVG(cumulative_solar) AS cumulative_solar
                 FROM environment_readings
                 WHERE member_id = :user_id AND zone_id = :zone_id
                   AND recorded_at >= :period_start AND recorded_at < :period_end
                 GROUP BY DATE(recorded_at)'
            );
            $statement->execute($range);
            $days = array_column($statement->fetchAll(PDO::FETCH_ASSOC), null, 'measured_on');

            $statement = $pdo->prepare(
                'SELECT DATE(m.measured_at) AS measured_on,
                        AVG(m.temperature) AS temperature,
                        AVG(m.humidity) AS humidity,
                        AVG(m.soil_moisture) AS soil_moisture
                 FROM measurements m
                 JOIN crops c ON c.crop_id = m.crop_id
                 WHERE c.member_id = :user_id
                   AND c.zone_id = :zone_id
                   AND m.measured_at >= :period_start
                   AND m.measured_at < :period_end
                 GROUP BY DATE(m.measured_at)
                 ORDER BY measured_on ASC'
            );
            $statement->execute($range);
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $day) {
                $date = $day['measured_on'];
                $days[$date] = ($days[$date] ?? []) + $day;
            }
            ksort($days);
            $measurements = array_values($days);
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $loadError = '대시보드 정보를 불러오지 못했어요. 다시 시도해 주세요.';
    }
    $defaultMetric = isset($days) && array_filter($days, static fn (array $day): bool => isset($day['air_temperature']))
        ? 'air_temperature' : ($measurements !== [] ? 'temperature' : 'air_temperature');
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 대시보드</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
        <?php if ($measurements !== []): ?>
            <script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
            <script defer src="/Nuvia/assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/../assets/js/dashboard.js') ?>"></script>
        <?php endif; ?>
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

            <section class="panel environment-trend" aria-labelledby="environment-trend-title">
                <header class="trend-heading">
                    <div class="trend-title">
                        <h2 id="environment-trend-title">환경 변화</h2>
                        <p class="muted">최근 7일 · 일별 평균</p>
                    </div>
                    <div class="trend-toolbar">
                        <?php if ($zones !== []): ?>
                            <form class="trend-controls" method="get">
                                <label for="dashboard-zone" class="visually-hidden">구역</label>
                                <span class="trend-zone-select">
                                    <select id="dashboard-zone" name="zone_id">
                                        <?php foreach ($zones as $id => $zoneName): ?>
                                            <option value="<?= (int) $id ?>"
                                                <?= (int) $id === $selectedZone ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </span>
                                <button class="button-secondary" type="submit">보기</button>
                            </form>
                        <?php endif; ?>
                        <?php if ($selectedZone !== null && $loadError === ''): ?>
                            <div class="trend-controls" id="trend-metric-controls" <?= $measurements !== [] ? 'hidden' : '' ?>>
                                <label for="trend-metric" class="visually-hidden">측정 항목</label>
                                <span class="trend-zone-select">
                                    <select id="trend-metric" <?= $measurements === [] ? 'disabled' : '' ?>>
                                        <?php foreach (['구역 환경' => $environmentFields, '작물 측정' => $cropMetrics] as $group => $metrics): ?>
                                            <optgroup label="<?= $group ?>">
                                                <?php foreach ($metrics as $field => [$label, $unit]): ?>
                                                    <option value="<?= $field ?>" data-unit="<?= $unit ?>" <?= $field === $defaultMetric ? 'selected' : '' ?>><?= $label ?> (<?= $unit ?>)</option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </header>

                <?php if ($loadError !== ''): ?>
                    <p class="trend-empty" role="alert"><?= $loadError ?></p>
                <?php elseif ($zones === []): ?>
                    <p class="trend-empty">환경 관리에서 구역을 추가하면 구역별 환경 변화를 볼 수 있어요.</p>
                <?php elseif ($measurements === []): ?>
                    <p class="trend-empty">선택한 구역에 최근 7일간의 측정 기록이 없어요.</p>
                <?php else: ?>
                    <div class="trend-chart" id="trend-chart-container" hidden>
                        <canvas id="environment-chart" role="img" aria-label="최근 7일의 일별 평균 온도"
                            data-start="<?= $periodStart->format('Y-m-d') ?>"
                            data-end="<?= $today->format('Y-m-d') ?>"></canvas>
                    </div>
                    <p class="trend-empty" id="trend-metric-empty" role="status" hidden>이 항목의 최근 7일 기록이 없어요.</p>
                    <script id="environment-data" type="application/json"><?= json_encode($measurements, JSON_HEX_TAG) ?></script>
                    <details class="trend-data">
                        <summary>일별 평균값 보기</summary>
                        <div class="trend-table-scroll">
                            <table>
                                <thead>
                                    <tr>
                                        <th scope="col">날짜</th>
                                        <?php foreach ($trendMetrics as [$label, $unit]): ?>
                                            <th scope="col"><?= $label ?> (<?= $unit ?>)</th>
                                        <?php endforeach; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($measurements as $day): ?>
                                        <tr>
                                            <th scope="row"><?= htmlspecialchars($day['measured_on'], ENT_QUOTES, 'UTF-8') ?></th>
                                            <?php foreach ($trendMetrics as $field => $_): ?>
                                                <td><?= isset($day[$field]) ? round((float) $day[$field], 2) : '—' ?></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </details>
                <?php endif; ?>
            </section>
        </main>
    </body>
</html>
