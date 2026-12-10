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

    $isCropRecord = array_key_exists('record_type', $_POST);
    $fields = ['record_type', 'title', 'description', 'recorded_on', 'temperature', 'humidity', 'soil_moisture', 'measurement_time'];
    $values = [];
    foreach ($fields as $field) {
        $value = $_POST[$field] ?? null;
        $values[$field] = is_string($value) ? mb_substr(trim($value), 0, 1001, 'UTF-8') : '';
    }
    $retryRecord = static function (string $message) use ($cropId, $values): void {
        $_SESSION['crop_record_retry'][$cropId] = ['message' => $message, 'values' => $values];
        header('Location: /Nuvia/pages/crops/record.php?id=' . $cropId, true, 303);
        exit;
    };

    $recordType = $values['record_type'];
    $isMeasurement = !$isCropRecord || $recordType === 'measurement';
    $recordedOn = $values['recorded_on'];
    if ($isCropRecord) {
        $recordDate = preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}\z/', $recordedOn)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $recordedOn)
            : false;
        if (!in_array($recordType, ['measurement', 'other'], true)
            || $values['title'] === '' || mb_strlen($values['title'], 'UTF-8') > 100
            || mb_strlen($values['description'], 'UTF-8') > 1000
            || $recordDate === false || $recordDate->format('Y-m-d') !== $recordedOn) {
            $retryRecord('기록 유형, 기록명, 설명 길이와 기록일을 확인해 주세요.');
        }
    }

    $temperature = readMeasurement('temperature', -999.99, 999.99);
    $humidity = readMeasurement('humidity', 0, 100);
    $soilMoisture = readMeasurement('soil_moisture', 0, 100);
    $measuredAt = $isCropRecord ? $recordedOn . 'T' . $values['measurement_time'] : ($_POST['measured_at'] ?? null);
    $date = is_string($measuredAt) && preg_match('/\A[1-9]\d{3}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $measuredAt)
        ? DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $measuredAt)
        : false;

    if ($isMeasurement && ($temperature === null || $humidity === null || $soilMoisture === null
        || $date === false || $date->format('Y-m-d\TH:i') !== $measuredAt)) {
        $message = '측정값과 측정일시를 확인해 주세요. 습도와 토양 수분은 0~100%로 입력해 주세요.';
        if ($isCropRecord) {
            $retryRecord($message);
        }
        redirectToCrop($cropId, $message);
    }

    try {
        require __DIR__ . '/../../app/db.php';
        if ($isCropRecord) {
            $pdo->beginTransaction();
        }
        $measurementId = null;
        $owner = ['crop_id' => $cropId, 'member_id' => $userId];
        if ($isMeasurement) {
            $statement = $pdo->prepare(
                'INSERT INTO measurements (crop_id, temperature, humidity, soil_moisture, measured_at)
                 SELECT crop_id, :temperature, :humidity, :soil_moisture, :measured_at
                 FROM crops WHERE crop_id = :crop_id AND member_id = :member_id'
            );
            $statement->execute($owner + [
                'temperature' => $temperature,
                'humidity' => $humidity,
                'soil_moisture' => $soilMoisture,
                'measured_at' => $date->format('Y-m-d H:i:s'),
            ]);
            if ($statement->rowCount() === 1) {
                $measurementId = $pdo->lastInsertId();
            }
        }
        if ($isCropRecord && (!$isMeasurement || $measurementId !== null)) {
            $statement = $pdo->prepare(
                'INSERT INTO crop_records (crop_id, measurement_id, title, description, recorded_on)
                 SELECT crop_id, :measurement_id, :title, :description, :recorded_on
                 FROM crops WHERE crop_id = :crop_id AND member_id = :member_id'
            );
            $statement->execute($owner + [
                'measurement_id' => $measurementId,
                'title' => $values['title'],
                'description' => $values['description'] === '' ? null : $values['description'],
                'recorded_on' => $recordedOn,
            ]);
        }
        if ($statement->rowCount() !== 1) {
            if ($isCropRecord) {
                $pdo->rollBack();
            }
            http_response_code(404);
            exit('작물을 찾을 수 없습니다.');
        }
        if ($isCropRecord) {
            $pdo->commit();
        }
    } catch (PDOException $exception) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($exception->getMessage());
        if ($isCropRecord) {
            $retryRecord('기록을 저장하지 못했습니다. 다시 시도해 주세요.');
        }
        redirectToCrop($cropId, '측정 기록을 저장하지 못했습니다. 다시 시도해 주세요.');
    }

    redirectToCrop($cropId, $isCropRecord ? '기록을 저장했습니다.' : '측정 기록을 저장했습니다.');
