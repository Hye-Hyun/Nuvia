<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    
    if(!is_int($userId) || $userId<1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    try{
        require __DIR__ . '/../app/db.php';

        $statement = $pdo -> prepare('select username from users where ID=:id');

        $statement -> execute([
            'id' => $userId
        ]);

        $user = $statement -> fetch(PDO::FETCH_ASSOC);

    } catch (PDOException $exception){
        error_log($exception -> getMessage());
        http_response_code(500);
        exit('회원 정보를 불러오지 못했습니다. 다시 시도해주세요.');
    }

    if($user === false){
        unset($_SESSION['user_id']);
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $_SESSION['logout_csrf'] ??= bin2hex(random_bytes(32));
    $username = $user['username'];
    $initial = mb_strtoupper(mb_substr($username, 0, 1, 'UTF-8'), 'UTF-8');
?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php require __DIR__ . '/../includes/head.php'; ?>
        <title>Nuvia - 마이페이지</title>
    </head>
    <body class="mypage-page">
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <h1>마이 페이지</h1>
            <div class="mypage-content">
                <div class="mypage-profile-card">
                    <section class="mypage-profile" aria-labelledby="mypage-username">
                        <span class="mypage-initial" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 id="mypage-username"><?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="mypage-account-label muted">농장 관리 계정</p>
                    </section>
                    <form id="mypage-logout-form" class="mypage-logout" method="post" action="/Nuvia/actions/accounts/logout.php">
                        <input type="hidden" name="logout_csrf" value="<?= htmlspecialchars($_SESSION['logout_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit">로그아웃</button>
                    </form>
                </div>
                <nav class="mypage-links" aria-label="마이 페이지 메뉴">
                    <a class="panel account-link" href="./account_update.php">
                        <div class="mypage-link-heading">
                            <img src="/Nuvia/assets/figma/mypage-settings.svg" alt="">
                            <h2>회원 정보 수정</h2>
                            <img class="mypage-chevron" src="/Nuvia/assets/figma/mypage-chevron.svg" alt="">
                        </div>
                        <p>아이디 및 비밀번호 변경</p>
                    </a>
                    <a class="panel account-link" href="./help.php">
                        <div class="mypage-link-heading">
                            <img src="/Nuvia/assets/figma/mypage-help.svg" alt="">
                            <h2>도움말</h2>
                            <img class="mypage-chevron" src="/Nuvia/assets/figma/mypage-chevron.svg" alt="">
                        </div>
                        <p>누비아 사용 가이드</p>
                    </a>
                </nav>
                <div class="mypage-logout mypage-mobile-logout">
                    <button type="submit" form="mypage-logout-form">로그아웃</button>
                </div>
            </div>
        </main>
    </body>
</html>
