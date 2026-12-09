<?php
    session_start();
    $error = $_SESSION['account_update_error'] ?? '';
    unset($_SESSION['account_update_error']);

    $userId = $_SESSION['user_id'] ?? null;

    if(!is_int($userId) || $userId<1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $_SESSION['account_update_csrf'] ??= bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php require __DIR__ . '/../includes/head.php'; ?>
        <title>Nuvia - 회원 정보 수정</title>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <a class="back-link" href="./mypage.php">← 마이 페이지</a>
            <h1>회원 정보 수정</h1>

            <?php if($error !== ''):?>
                <p role="alert"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
            <?php endif;?>

            <form class="panel editor" method="POST" action="/Nuvia/actions/accounts/update.php">
                <input type="hidden" name="account_update_csrf" value="<?=htmlspecialchars($_SESSION['account_update_csrf'], ENT_QUOTES, 'UTF-8')?>">

                <h2>아이디 및 비밀번호 변경</h2>
                <div class="account-fields">
                <label>
                    아이디
                    <input name="new_username" placeholder="변경할 ID를 입력해주세요." maxlength="50">
                </label>

                <label>
                    현재 비밀번호
                    <input type="password" name="current_password" placeholder="현재 비밀번호를 입력해주세요." required>
                </label>

                <label>
                    새로운 비밀번호
                    <input type="password" name="new_password" placeholder="변경할 비밀번호를 입력해주세요.">
                </label>

                </div>
                <div class="form-actions">
                    <a class="button button-secondary" href="./mypage.php">취소</a>
                    <button type="submit">변경사항 저장</button>
                </div>
            </form>
        </main>
    </body>
</html>