<?php
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }

    session_start();
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $token = $_SESSION['measurement_csrf'] ?? null;
    $submitted = $_POST['measurement_csrf'] ?? null;
    if (!is_string($token) || !is_string($submitted) || !hash_equals($token, $submitted)) {
        http_response_code(403);
        exit('요청을 처리할 수 없어요.');
    }

    $cropId = filter_input(INPUT_POST, 'crop_id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    if (!is_int($cropId)) {
        http_response_code(400);
        exit('작물을 확인해 주세요.');
    }

    function redirectToCrop(int $cropId, string $message): void {
        $_SESSION['measurement_flash'][$cropId] = $message;
        header('Location: /Nuvia/pages/crops/detail.php?id=' . $cropId . '#measurements', true, 303);
        exit;
    }

    function readMeasurement(string $field, float $min, float $max): ?string {
        $value = $_POST[$field] ?? null;
        if (!is_string($value) || !preg_match('/\A-?\d{1,3}(?:\.\d{1,2})?\z/', $value)) {
            return null;
        }
        $number = (float) $value;
        return $number >= $min && $number <= $max ? $value : null;
    }

    $temperature = readMeasurement('temperature', -999.99, 999.99);
    $humidity = readMeasurement('humidity', 0, 100);
    $soilMoisture = readMeasurement('soil_moisture', 0, 100);
    $measuredAt = $_POST['measured_at'] ?? null;
    $date = is_string($measuredAt) && preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $measuredAt)
        ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $measuredAt)
        : false;

    if ($temperature === null || $humidity === null || $soilMoisture === null
        || $date === false || $date->format('Y-m-d\TH:i') !== $measuredAt) {
        redirectToCrop($cropId, '측정값과 측정일시를 확인해 주세요. 습도와 토양 수분은 0~100%로 입력해 주세요.');
    }

    try {
        require __DIR__ . '/../../app/db.php';
        $statement = $pdo->prepare(
            'INSERT INTO measurements (crop_id, temperature, humidity, soil_moisture, measured_at)
             SELECT crop_id, :temperature, :humidity, :soil_moisture, :measured_at
             FROM crops WHERE crop_id = :crop_id AND member_id = :member_id'
        );
        $statement->execute([
            'crop_id' => $cropId,
            'member_id' => $userId,
            'temperature' => $temperature,
            'humidity' => $humidity,
            'soil_moisture' => $soilMoisture,
            'measured_at' => $date->format('Y-m-d H:i:s'),
        ]);
        if ($statement->rowCount() !== 1) {
            http_response_code(404);
            exit('작물을 찾을 수 없어요.');
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        redirectToCrop($cropId, '측정 기록을 저장하지 못했어요. 다시 시도해 주세요.');
    }

    redirectToCrop($cropId, '측정 기록을 저장했어요.');
