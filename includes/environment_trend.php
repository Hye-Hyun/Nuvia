<?php
    $cropMetrics = [
        'temperature' => ['작물 측정 온도', '°C'],
        'humidity' => ['작물 측정 상대습도', '%'],
        'soil_moisture' => ['토양 수분', '%'],
    ];
    $defaultMetric = array_column($measurements, 'air_temperature') !== []
        ? 'air_temperature' : ($measurements !== [] ? 'temperature' : 'air_temperature');
?>
<section class="panel environment-trend" aria-labelledby="environment-trend-title">
    <header class="trend-heading">
        <div class="trend-title">
            <h2 id="environment-trend-title">환경 변화</h2>
            <p class="muted">최근 7일 · 일별 평균</p>
        </div>
        <div class="trend-toolbar">
            <?php if ($showTrendZonePicker && $zones !== []): ?>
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
        <p class="trend-empty" role="alert"><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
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
        <p class="trend-empty" id="trend-chart-error" role="alert" hidden>그래프를 불러오지 못했어요.</p>
    <?php endif; ?>
</section>
