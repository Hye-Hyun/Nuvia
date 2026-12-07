<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $cropId = $_SESSION['crop_registered'] ?? null;
    if (!is_int($cropId) || $cropId < 1) {
        header('Location: /Nuvia/pages/crops/crop_overview.php', true, 303);
        exit;
    }
    unset($_SESSION['crop_registered']);
?>
<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 작물 등록 완료</title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
    </head>
    <body>
        <main>
            <?php require __DIR__ . '/../../includes/navigation.php'; ?>
            <h1>작물 등록이 완료됐어요</h1>
            <a href="/Nuvia/pages/crops/crop_overview.php">목록으로</a>
            <a class="button" href="/Nuvia/pages/crops/detail.php?id=<?= $cropId ?>">등록한 작물 보기</a>
        </main>
    </body>
</html>
