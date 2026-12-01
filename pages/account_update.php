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
        <title>Nuvia - 회원 정보 수정</title>
    </head>
    <body>
        <h1>회원 정보 수정</h1>

        <?php if($error !== ''):?>
            <p role="aler"><?=htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
        <?php endif;?>

        <form method="POST" action="/Nuvia/actions/accounts/update.php">
            <input type="hidden" name="account_update_csrf" value="<?=htmlspecialchars($_SESSION['account_update_csrf'], ENT_QUOTES, 'UTF-8')?>">

            <label>
                ID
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

            <button type="submit">변경하기</button>
        </form>
    </body>
</html>