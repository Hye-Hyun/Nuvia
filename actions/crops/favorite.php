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

    $token = $_SESSION['favorite_csrf'] ?? null;
    $submittedToken = $_POST['favorite_csrf'] ?? null;

    if(!is_string($token) || !is_string($submittedToken)
        || !hash_equals($token, $submittedToken)){
        http_response_code(403);
        exit('요청을 처리할 수 없습니다. 다시 시도해주세요.');
    }

    //crop_id 검증
    $cropId = filter_input(INPUT_POST, 'crop_id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);

    if (!is_int($cropId)){
        http_response_code(400);
        exit('작물을 확인해주세요.');
    }

    //is_favorite 검증
    $isFavorite = $_POST['is_favorite'] ?? null;

    if(!in_array($isFavorite, ['0', '1'], true)){
        http_response_code(400);
        exit('관심 작물 상태를 확인해주세요.');
    }

    try{
        require __DIR__ . '/../../app/db.php';

        $statement = $pdo->prepare(
            'UPDATE crops
            set is_favorite = :is_favorite
            where crop_id = :crop_id and member_id = :member_id'
        );

        $statement -> execute([
            'is_favorite' => (int) $isFavorite,
            'crop_id' => $cropId,
            'member_id' => $userId,
        ]);
    } catch (PDOException $exception){
        error_log($exception -> getMessage());
        http_response_code(500);
        exit('관심 작물 상태를 저장하지 못했습니다. 다시 시도해주세요.');
    }

    $destination = '/Nuvia/pages/crops/detail.php?id=' . $cropId;
    if (filter_input(INPUT_GET, 'return') === 'list') {
        $filters = [];
        $search = trim((string) filter_input(INPUT_GET, 'q'));
        $zone = filter_input(INPUT_GET, 'zone', FILTER_VALIDATE_INT);
        if ($search !== '') {
            $filters['q'] = $search;
        }
        if (is_int($zone)) {
            $filters['zone'] = $zone;
        }
        if (filter_input(INPUT_GET, 'favorites') === '1') {
            $filters['favorites'] = '1';
        }
        $destination = '/Nuvia/pages/crops/crop_overview.php';
        if ($filters !== []) {
            $destination .= '?' . http_build_query($filters);
        }
    }
    header('Location: ' . $destination, true, 303);
    exit;
