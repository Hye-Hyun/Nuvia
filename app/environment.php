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
             ORDER BY reading_id DESC LIMIT 1'
        );
        $statement->execute(['member_id' => $userId, 'zone_id' => $zoneId]);
        return $statement->fetch(PDO::FETCH_ASSOC);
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
