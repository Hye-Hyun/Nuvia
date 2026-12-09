<?php

    if($_SERVER['REQUEST_METHOD'] !== 'POST'){
        header('Allow: POST');
        http_response_code(405);
        exit;
    }

    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if(!is_int($userId) || $userId<1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    //csrf 검증
    $token = $_POST['account_update_csrf'] ?? null;
    $expectedToken = $_SESSION['account_update_csrf'] ?? null;

    if(!is_string($token) || !is_string($expectedToken)
        || !hash_equals($expectedToken, $token)){
        http_response_code(403);
        exit("요청을 처리할 수 없습니다. 다시 시도해주세요.");
    }

    //error method
    function accountUpdateError(string $message): void{
        $_SESSION['account_update_error'] = $message;
        header('Location: /Nuvia/pages/account_update.php', true, 303);
        exit;
    }

    $newUsername = $_POST['new_username'] ?? '';
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';

    //입력값 검증
    if (!is_string($newUsername) || !is_string($currentPassword)
        || !is_string($newPassword))
    {
        accountUpdateError('입력값을 확인해주세요.');
    }

    
    $newUsername = trim($newUsername);

    if($currentPassword === '' || strlen($currentPassword) > 72
        || strpos($currentPassword, "\0") !== false )
    {
        accountUpdateError('현재 비밀번호를 확인해주세요.');
    }

    if($newUsername === '' && $newPassword === ''){
        accountUpdateError('변경할 아이디 혹은 비밀번호를 확인해주세요.');
    }

    //변경 아이디, 비밀번호 검증(회원가입과 동일 규칙)
    if($newUsername !== ''
        && !preg_match('/\A[A-Za-z0-9_]{3,50}\z/', $newUsername)){
        accountUpdateError('아이디는 3~50자로 영문, 숫자, _만 입력해주세요.');
    }

    if ($newPassword !== ''
        && !preg_match('/\A[A-Za-z0-9!@#_-]{12,72}\z/', $newPassword)) {
        accountUpdateError(
            '비밀번호는 12~72자로 영문, 숫자, 특수기호(!, @, #, -, _)만 사용해주세요.'
        );
    }

    try {
        require __DIR__ . '/../../app/db.php';

        $pdo -> beginTransaction();

        $statement = $pdo->prepare(
            'SELECT username, password_hash
            from users
            where ID = :id
            FOR UPDATE'
        );

        $statement -> execute(['id' => $userId]);

        $user = $statement -> fetch(PDO::FETCH_ASSOC);

        if($user === false) {
            $pdo -> rollBack();
            unset($_SESSION['user_id']);

            header('Location: /Nuvia/pages/auth/login.php', true, 303);
            exit;
        }

        if(!password_verify($currentPassword, $user['password_hash'])){
            $pdo -> rollBack();
            accountUpdateError('현재 비밀번호가 일치하지 않습니다.');
        }

        $username = $newUsername !== '' ? $newUsername : $user['username'];
        $passwordHash = $user['password_hash'];

        if($newPassword !== ''){
            $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $statement = $pdo->prepare(
            'UPDATE users
            SET username = :username, password_hash = :password_hash
            WHERE ID = :id'
        );

        $statement -> execute([
            'username' => $username,
            'password_hash' => $passwordHash,
            'id' => $userId
        ]);

        $pdo -> commit();
    } catch (PDOException $exception){
        if(isset($pdo) && $pdo -> inTransaction()){
            $pdo -> rollBack();
        }

        if((int) ($exception -> errorInfo[1] ?? 0) === 1062){
            accountUpdateError('이미 사용 중인 아이디입니다.');
        }

        error_log($exception -> getMessage());
        accountUpdateError('잠시 후 다시 시도해주세요.');
    }

    unset($_SESSION['account_update_csrf'], $_SESSION['account_update_error']);

    header('Location: /Nuvia/pages/mypage.php', true, 303);
    exit;
