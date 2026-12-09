<?php

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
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

    $token = $_SESSION['crop_delete_csrf'] ?? null;
    $submittedToken = $_POST['crop_delete_csrf'] ?? null;

    if(!is_string($token) || !is_string($submittedToken)
        || !hash_equals($token, $submittedToken)){
        http_response_code(403);
        exit('요청을 확인할 수 없습니다. 다시 시도해 주세요.');
    }

    $cropId = filter_input(INPUT_POST, 'crop_id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);

    if(!is_int($cropId)){
        http_response_code(400);
        exit('작물 정보가 올바르지 않습니다.');
    }

    try{
        require __DIR__ . '/../../app/db.php';

        $statement = $pdo->prepare(
            'DELETE FROM crops WHERE crop_id = :crop_id AND member_id = :member_id'
        );

        $statement->execute([
            'crop_id' => $cropId,
            'member_id' => $userId,
        ]);
    }catch(PDOException $exception){
        error_log($exception->getMessage());
        http_response_code(500);
        exit('작물을 삭제하지 못했습니다. 다시 시도해주세요.');
    }

    if($statement->rowCount()===0){
        http_response_code(404);
        exit('작물을 찾을 수 없습니다.');
    }

    header('Location: /Nuvia/pages/crops/crop_overview.php', true, 303);
    exit;
