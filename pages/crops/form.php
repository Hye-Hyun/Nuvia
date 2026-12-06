<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if(!is_int($userId) || $userId < 1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $_SESSION['crop_register_csrf'] ??= bin2hex(random_bytes(32));

    $error = $_SESSION['crop_register_error'] ?? '';
    unset($_SESSION['crop_register_error']);

?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset = "UTF-8">
        <title>Nuvia - 작물 등록</title>
    </head>

    <body>
        <h1>작물 등록</h1>

        <?php if($error !== ''):?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
        <?php endif; ?>

        <form method="POST" action="/Nuvia/actions/crops/register.php">
            <input type="hidden" name="crop_register_csrf"
                value="<?=htmlspecialchars($_SESSION['crop_register_csrf'], ENT_QUOTES, 'UTF-8') ?>">

            <label for="crop_name">작물 이름</label>
            <input type="text" id="crop_name" name="crop_name"
                maxlength="100" required>

            <button type="submit">등록하기</button>
            <a href="/Nuvia/pages/crops/crop_overview.php">작물 관리로 돌아가기</a>
        </form>
        </body>
</html>
