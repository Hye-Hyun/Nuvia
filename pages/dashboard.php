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
        <main>
            <?php require __DIR__ . '/../includes/navigation.php'; ?>
            <h1>대시보드</h1>
        </main>
    </body>
</html>
