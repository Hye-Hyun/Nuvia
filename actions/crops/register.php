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

    $token = $_SESSION['crop_register_csrf'] ?? null;
    $submittedToken= $_POST['crop_register_csrf'] ?? null;

    if(!is_string($token) || !is_string($submittedToken)
        || !hash_equals($token, $submittedToken)){
        http_response_code(403);
        exit('요청을 처리할 수 없습니다. 다시 시도해주세요.');
    }

    function cropRegisterError(string $message): void{
        $_SESSION['crop_register_error'] = $message;
        header('Location: /Nuvia/pages/crops/form.php', true, 303);
        exit;
    }

    function readCropField(string $name): string{
        $value = $_POST[$name] ?? '';
        if(!is_string($value)){
            cropRegisterError('입력값을 다시 확인해주세요.');
        }
        return $value;
    }

    function isCropDate(string $value): bool{
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d')===$value;
    }

    $cropName = readCropField('crop_name');
    $variety = trim(readCropField('variety'));
    $transplantDate = readCropField('transplant_date');
    $expectedHarvestDate = readCropField('expected_harvest_date');
    $zoneId = filter_var(readCropField('zone_id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4294967295]]
    );

    if($cropName === '' || mb_strlen($cropName, 'UTF-8') > 100){
        cropRegisterError('작물 이름을 1~100자로 입력해주세요.');
    }

    if(mb_strlen($variety, 'UTF-8') > 100){
        cropRegisterError('품종은 100자 이하로 입력해주세요.');
    }

    if(!isCropDate($transplantDate) || !isCropDate($expectedHarvestDate)){
        cropRegisterError('날짜 형식을 확인해주세요.');
    }

    if($expectedHarvestDate < $transplantDate){
        cropRegisterError('수확 예정일은 정식일과 같거나 그 이후여야 합니다.');
    }

    if($zoneId === false){
        cropRegisterError('재배 구역을 선택해주세요.');
    }

    try{
     
        require __DIR__ . '/../../app/db.php';

        $zoneQuery = $pdo -> prepare(
            'SELECT 1 from zones
            where zone_id = :zone_id'
        );

        $zoneQuery -> execute(['zone_id' => $zoneId]);

        if($zoneQuery -> fetchColumn() === false){
            cropRegisterError('재배 구역을 확인해주세요.');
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

        $statement -> execute([
            'member_id' => $userId,
            'crop_name' => $cropName,
            'variety' => $variety === '' ? null : $variety,
            'transplant_date' => $transplantDate,
            'expected_harvest_date' => $expectedHarvestDate,
            'zone_id' => $zoneId
        ]);
        $cropId = (int) $pdo->lastInsertId();

    } catch (PDOException $exception){
        error_log($exception->getMessage());
        cropRegisterError('작물을 저장하지 못했습니다. 다시 시도해주세요.');
    }

    $_SESSION['crop_registered'] = $cropId;
    header('Location: /Nuvia/pages/crops/complete.php', true, 303);
    exit;
