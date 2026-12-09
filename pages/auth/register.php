<?php
    session_start();

    $_SESSION['register_csrf'] ??= bin2hex(random_bytes(32));
    //register_csrf 값이 없으면 무작위로 32바이트 토큰 생성, 재접속 등의 경우 이전에 생성한 토큰 유지

    $error = $_SESSION['register_error'] ?? '';
    unset($_SESSION['register_error']);
    //에러 발생 시 에러 메시지 저장 후 세션 메시지 삭제
?>

<!DOCTYPE html>
<html lang = "ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?php require __DIR__ . '/../../includes/head.php'; ?>
        <title>Nuvia - 회원가입</title>
    </head>
    <body class="auth-page auth-register">
        <span class="brand auth-corner" role="img" aria-label="Nuvia">Nuv<span class="brand-letter">ı<img src="/Nuvia/assets/figma/register-ellipse1.svg" alt=""></span>a</span>
        <main class="auth-layout">
            <header class="auth-brand">
                <div class="brand" role="img" aria-label="Nuvia">Nuv<span class="brand-letter">ı<img src="/Nuvia/assets/figma/register-ellipse2.svg" alt=""></span>a</div>
                <p>understanding nature via data</p>
            </header>
            <section class="panel auth-card" aria-labelledby="auth-title">
                <header class="auth-heading">
                    <h1 id="auth-title">회원가입</h1>
                    <p>데이터로 시작하는 스마트한 농장 관리</p>
                </header>

                <!-- 에러 메시지 없을 때 동작 -->
                <?php if($error!==''):?>
                    <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <form method="post" action="/Nuvia/actions/auth/register.php">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['register_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <label>
                        <span class="visually-hidden">ID</span>
                        <input name="username" autocomplete="username" maxlength="50" required placeholder="ID">
                    </label>

                    <label>
                        <span class="visually-hidden">비밀번호</span>
                        <input type="password" name="password" autocomplete="new-password" required placeholder="비밀번호">
                    </label>

                    <label>
                        <span class="visually-hidden">비밀번호 확인</span>
                        <input type="password" name="password_confirm" autocomplete="new-password" required placeholder="비밀번호 확인">
                    </label>

                    <button type="submit">회원가입</button>

                    <a class="login-link" href="./login.php">로그인</a>
                </form>

            </section>
            <footer>©2026 Nuvia</footer>
        </main>
    </body>
</html>