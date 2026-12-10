<?php
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit;
    }

    session_start();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }
    session_write_close();

    $search = filter_input(INPUT_GET, 'q') ?? '';
    if (!is_string($search) || mb_strlen(trim($search), 'UTF-8') > 100) {
        http_response_code(400);
        exit('작물 이름을 100자 이하로 입력해 주세요.');
    }
    $search = trim($search);

    $parameters = ['crop_member' => $userId, 'reading_member' => $userId];
    $nameFilter = '';
    if ($search !== '') {
        $nameFilter = " AND c.crop_name LIKE :crop_name ESCAPE '!'";
        $parameters['crop_name'] = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    try {
        require __DIR__ . '/../../app/db.php';
        $pdo->exec("SET time_zone = '+09:00'");
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $statement = $pdo->prepare(
            "WITH selected_crops AS (
                SELECT c.crop_id, c.crop_name, c.variety, c.transplant_date,
                       c.expected_harvest_date, c.zone_id, z.zone_name
                FROM crops c LEFT JOIN zones z ON z.zone_id = c.zone_id
                WHERE c.member_id = :crop_member{$nameFilter}
             ),
             selected_zones AS (
                SELECT DISTINCT zone_id, zone_name FROM selected_crops
             )
             SELECT 1 AS row_type, c.crop_name, c.zone_name, c.variety, c.transplant_date,
                    c.expected_harvest_date, NULL AS title, NULL AS description, NULL AS recorded_at,
                    NULL AS temperature, NULL AS humidity, NULL AS soil_moisture,
                    NULL AS soil_temperature, NULL AS solar_irradiance, NULL AS wind_speed,
                    NULL AS co2, NULL AS cumulative_solar
             FROM selected_crops c
             UNION ALL
             SELECT 2, c.crop_name, c.zone_name, NULL, NULL, NULL, r.title, r.description,
                    r.recorded_on, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL
             FROM crop_records r JOIN selected_crops c ON c.crop_id = r.crop_id
             WHERE r.measurement_id IS NULL
             UNION ALL
             SELECT 3, c.crop_name, c.zone_name, NULL, NULL, NULL,
                    COALESCE(r.title, '환경 측정'), r.description, m.measured_at,
                    m.temperature, m.humidity, m.soil_moisture, NULL, NULL, NULL, NULL, NULL
             FROM measurements m JOIN selected_crops c ON c.crop_id = m.crop_id
             LEFT JOIN crop_records r ON r.measurement_id = m.measurement_id AND r.crop_id = c.crop_id
             UNION ALL
             SELECT 4, NULL, z.zone_name, NULL, NULL, NULL, NULL, NULL, r.recorded_at,
                    r.air_temperature, r.air_humidity, NULL, r.soil_temperature,
                    r.solar_irradiance, r.wind_speed, r.co2, r.cumulative_solar
             FROM environment_readings r JOIN selected_zones z ON z.zone_id = r.zone_id
             WHERE r.member_id = :reading_member
             ORDER BY row_type, recorded_at DESC, crop_name, zone_name"
        );
        $statement->execute($parameters);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        exit('작물과 환경 기록을 내보내지 못했습니다. 다시 시도해 주세요.');
    }

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="crop-environment-records.csv"');
    header('Cache-Control: private, no-store');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, [
        '데이터 유형', '작물명', '구역', '품종', '정식일', '수확 예정일', '기록명', '설명', '기록일시 (한국 시간)',
        '온도 (°C)', '상대습도 (%)', '토양 수분 (%)', '토양 온도 (°C)', '외부 일사량 (W/m²)',
        '외부 풍속 (m/s)', '잔존 CO₂ (ppm)', '누적 일사량 (Wh/m²)',
    ], ',', '"', '', "\r\n");
    $types = [1 => '작물 정보', 2 => '재배 기록', 3 => '작물 환경 측정', 4 => '구역 환경 기록'];
    while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
        $row['row_type'] = $types[$row['row_type']];
        // Prevent spreadsheet engines from treating user-entered text as formulas.
        foreach (['crop_name', 'zone_name', 'variety', 'title', 'description'] as $field) {
            if ($row[$field] !== null && preg_match('/\A(?:[\t\r\n]|[\s\p{Cf}]*[=+@\-＝＋＠－])/u', $row[$field])) {
                $row[$field] = "'" . $row[$field];
            }
        }
        fputcsv($output, array_values($row), ',', '"', '', "\r\n");
    }
    fclose($output);
