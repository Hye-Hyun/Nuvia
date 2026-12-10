<?php
    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
    
    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if(!is_int($userId) || $userId < 1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $isEditing = array_key_exists('crop_id', $_POST);
    $csrfKey = $isEditing ? 'crop_update_csrf' : 'crop_register_csrf';
    $token = $_SESSION[$csrfKey] ?? null;
    $submittedToken = $_POST[$csrfKey] ?? null;

    if(!is_string($token) || !is_string($submittedToken)
        || !hash_equals($token, $submittedToken)){
        http_response_code(403);
        exit('요청을 처리할 수 없습니다. 다시 시도해주세요.');
    }

    $editId = null;
    if ($isEditing) {
        $editId = filter_input(INPUT_POST, 'crop_id', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 4294967295],
        ]);
        if (!is_int($editId)) {
            http_response_code(400);
            exit('작물 정보가 올바르지 않아요.');
        }
    }

    $saveError = static function (string $message) use ($editId): void {
        $destination = '/Nuvia/pages/crops/form.php';
        if ($editId === null) {
            $_SESSION['crop_register_error'] = $message;
        } else {
            $_SESSION['crop_update_error'][$editId] = $message;
            $destination .= '?id=' . $editId;
        }
        header('Location: ' . $destination, true, 303);
        exit;
    };

    $readCropField = static function (string $name) use ($saveError): string {
        $value = $_POST[$name] ?? '';
        if(!is_string($value)){
            $saveError('입력값을 다시 확인해주세요.');
        }
        return $value;
    };

    function isCropDate(string $value): bool{
        if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $value)) {
            return false;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d')===$value;
    }

    $cropName = $readCropField('crop_name');
    $variety = trim($readCropField('variety'));
    $transplantDate = $readCropField('transplant_date');
    $expectedHarvestDate = $readCropField('expected_harvest_date');
    $zoneId = filter_var($readCropField('zone_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
    );

    if($cropName === '' || mb_strlen($cropName, 'UTF-8') > 100){
        $saveError('작물 이름을 1~100자로 입력해주세요.');
    }

    if(mb_strlen($variety, 'UTF-8') > 100){
        $saveError('품종은 100자 이하로 입력해주세요.');
    }

    if(!isCropDate($transplantDate) || !isCropDate($expectedHarvestDate)){
        $saveError('날짜 형식을 확인해주세요.');
    }

    if($expectedHarvestDate < $transplantDate){
        $saveError('수확 예정일은 정식일과 같거나 그 이후여야 합니다.');
    }

    if($zoneId === false){
        $saveError('재배 구역을 선택해주세요.');
    }

    try{
     
        require __DIR__ . '/../../app/db.php';

        $zoneQuery = $pdo -> prepare(
            'SELECT 1 from zones
            where zone_id = :zone_id'
        );

        $zoneQuery -> execute(['zone_id' => $zoneId]);

        if($zoneQuery -> fetchColumn() === false){
            $saveError('재배 구역을 확인해주세요.');
        }

        $values = [
            'member_id' => $userId,
            'crop_name' => $cropName,
            'variety' => $variety === '' ? null : $variety,
            'transplant_date' => $transplantDate,
            'expected_harvest_date' => $expectedHarvestDate,
            'zone_id' => $zoneId,
        ];

        if ($editId !== null) {
            $statement = $pdo->prepare(
                'UPDATE crops
                 SET crop_name = :crop_name, variety = :variety, transplant_date = :transplant_date,
                     expected_harvest_date = :expected_harvest_date, zone_id = :zone_id
                 WHERE crop_id = :crop_id AND member_id = :member_id'
            );
            $statement->execute($values + ['crop_id' => $editId]);

            if ($statement->rowCount() === 0) {
                $ownedCrop = $pdo->prepare('SELECT 1 FROM crops WHERE crop_id = :crop_id AND member_id = :member_id');
                $ownedCrop->execute(['crop_id' => $editId, 'member_id' => $userId]);
                if ($ownedCrop->fetchColumn() === false) {
                    http_response_code(404);
                    exit('작물을 찾을 수 없습니다.');
                }
            }

            header('Location: /Nuvia/pages/crops/detail.php?id=' . $editId, true, 303);
            exit;
        }

        $statement = $pdo -> prepare(
            'INSERT INTO crops(
                member_id, crop_name, variety, transplant_date,
                expected_harvest_date, zone_id
            ) VALUES(
                :member_id, :crop_name, :variety, :transplant_date,
                :expected_harvest_date, :zone_id
            )'
        );

        $statement->execute($values);
        $cropId = (int) $pdo->lastInsertId();

    } catch (PDOException $exception){
        error_log($exception->getMessage());
        $saveError('작물을 저장하지 못했습니다. 다시 시도해주세요.');
    }

    $_SESSION['crop_registered'] = $cropId;
    header('Location: /Nuvia/pages/crops/complete.php', true, 303);
    exit;
