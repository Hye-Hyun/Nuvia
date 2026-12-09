<?php
    $environmentFields = [
        'air_temperature' => ['내부 온도', '°C', -999.99, 999.99],
        'air_humidity' => ['내부 상대습도', '%', 0, 100],
        'soil_temperature' => ['토양 온도', '°C', -999.99, 999.99],
        'solar_irradiance' => ['외부 일사량', 'W/m²', 0, 9999999999.99],
        'wind_speed' => ['외부 풍속', 'm/s', 0, 9999999999.99],
        'co2' => ['잔존 CO₂', 'ppm', 0, 9999999999.99],
        'cumulative_solar' => ['누적 일사량', 'Wh/m²', 0, 9999999999.99],
    ];

    function latestEnvironmentReading(PDO $pdo, int $userId, int $zoneId): array|false {
        $statement = $pdo->prepare(
            'SELECT air_temperature, air_humidity, soil_temperature, solar_irradiance,
                    wind_speed, co2, cumulative_solar
             FROM environment_readings
             WHERE member_id = :member_id AND zone_id = :zone_id
             ORDER BY recorded_at DESC, reading_id DESC LIMIT 1'
        );
        $statement->execute(['member_id' => $userId, 'zone_id' => $zoneId]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    function environmentThresholds(PDO $pdo, int $userId, int $zoneId): array {
        $statement = $pdo->prepare(
            'SELECT metric, minimum, maximum FROM environment_thresholds
             WHERE member_id = :member_id AND zone_id = :zone_id'
        );
        $statement->execute(['member_id' => $userId, 'zone_id' => $zoneId]);
        return array_column($statement->fetchAll(PDO::FETCH_ASSOC), null, 'metric');
    }

    function environmentZones(PDO $pdo, int $userId): array {
        $statement = $pdo->prepare(
            'SELECT z.zone_id, z.zone_name
             FROM zones z
             WHERE EXISTS (SELECT 1 FROM crops c WHERE c.zone_id = z.zone_id AND c.member_id = :crop_member)
                OR EXISTS (SELECT 1 FROM environment_readings r WHERE r.zone_id = z.zone_id AND r.member_id = :reading_member)
             ORDER BY z.zone_name, z.zone_id'
        );
        $statement->execute(['crop_member' => $userId, 'reading_member' => $userId]);
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    function environmentDailyAverages(PDO $pdo, int $userId, int $zoneId, DateTimeImmutable $periodStart, DateTimeImmutable $today): array {
        $range = [
            'user_id' => $userId,
            'zone_id' => $zoneId,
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
        return array_values($days);
    }
