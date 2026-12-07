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
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 환경 관리</title>
        <?php require __DIR__ . '/../includes/head.php'; ?>
    </head>
    <body>
        <?php require __DIR__ . '/../includes/navigation.php'; ?>
        <main class="workspace">
            <h1>환경 관리</h1>
            <div class="panel notice">연결된 센서가 없어요.</div>
            <section class="environment">
                <h2>농장 환경</h2>
                <dl class="environment-grid">
                    <?php foreach (['내부 온도', '내부 상대습도', '토양 온도', '외부 일사량', '외부 풍속', '잔존 CO₂', '누적 일사량'] as $metric): ?>
                        <div class="panel">
                            <dt><?= $metric ?></dt>
                            <dd aria-label="측정값 없음">—</dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        </main>
    </body>
</html>
