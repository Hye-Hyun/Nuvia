<?php
    session_start();

    $_SESSION['login_csrf'] ??= bin2hex(random_bytes(32));

    $error = $_SESSION['login_error'] ?? '';
    unset($_SESSION['login_error']);
?>

<!DOCTYPE html>
<html lang = "ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php require __DIR__ . '/../../includes/head.php'; ?>
        <title>Nuvia - 로그인</title>
    </head>
    <body class="auth-page auth-login">
        <span class="brand auth-corner" role="img" aria-label="Nuvia">Nuv<span class="brand-letter">ı<img src="/Nuvia/assets/figma/login-ellipse1.svg" alt=""></span>a</span>
        <main class="auth-layout">
            <header class="auth-brand">
                <div class="brand" role="img" aria-label="Nuvia">Nuv<span class="brand-letter">ı<img src="/Nuvia/assets/figma/login-ellipse2.svg" alt=""></span>a</div>
                <p>understanding nature via data</p>
            </header>
            <section class="panel auth-card" aria-labelledby="auth-title">
                <header class="auth-heading">
                    <h1 id="auth-title">로그인</h1>
                    <p>데이터로 시작하는 스마트한 농장 관리</p>
                </header>

                <form method="POST" action="/Nuvia/actions/auth/login.php">

                    <input type="hidden" name="login_csrf" value="<?=htmlspecialchars($_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <?php if($error !== ''):?>
                        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
                    <?php endif; ?>

                    <label>
                        <span class="visually-hidden">ID</span>
                        <input name="username" maxlength="50" required autocomplete="username" placeholder="ID">
                    </label>

                    <label>
                        <span class="visually-hidden">비밀번호</span>
                        <input type="password" name="password" required autocomplete="current-password" placeholder="비밀번호">
                    </label>

                    <button type="submit">로그인</button>

                    <a class="register-link" href="./register.php">회원가입</a>
                </form>
            </section>
            <footer>©2026 Nuvia</footer>
        </main>
    </body>
</html>