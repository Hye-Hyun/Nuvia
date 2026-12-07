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
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace completion-layout">
            <section class="panel completion-card">
                <picture class="completion-icon">
                    <source media="(max-width: 700px)" srcset="/Nuvia/assets/figma/complete-mobile-frame.svg">
                    <img src="/Nuvia/assets/figma/complete-desktop-frame.svg" alt="">
                </picture>
                <h1>작물 등록이 완료되었어요</h1>
                <p>‘작물 관리’ 탭에서 등록한 작물을 관리할 수 있어요.</p>
                <div class="form-actions">
                    <a class="button button-secondary" href="/Nuvia/pages/crops/crop_overview.php">목록으로</a>
                    <a class="button" href="/Nuvia/pages/crops/detail.php?id=<?= $cropId ?>">등록한 작물 보기</a>
                </div>
            </section>
        </main>
    </body>
</html>
