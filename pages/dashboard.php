<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }
?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <header class="page-heading">
                <h1>대시보드</h1>
                <time datetime="<?= date('Y-m-d') ?>"><?= date('Y.m.d') ?></time>
            </header>
            <section class="panel">
                <h2>농장 현황</h2>
                <a class="button button-secondary" href="/Nuvia/pages/crops/crop_overview.php">작물 관리</a>
            </section>
        </main>
    </body>
</html>
