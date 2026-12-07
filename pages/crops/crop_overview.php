<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $crops = [];
    $error = '';

    try {
        require __DIR__ . '/../../app/db.php';

        $statement = $pdo->prepare(
            'SELECT crop_id, crop_name, created_at
             FROM crops
             WHERE member_id = :member_id
             ORDER BY created_at DESC, crop_id DESC'
        );
        $statement->execute(['member_id' => $userId]);
        $crops = $statement->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $error = '작물 목록을 불러오지 못했습니다. 다시 시도해 주세요.';
    }
?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 작물 관리</title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
    </head>
    <body>
        <main>
            <?php require __DIR__ . '/../../includes/navigation.php'; ?>
            <h1>작물 관리</h1>

            <a class="button" href="/Nuvia/pages/crops/form.php">작물 등록</a>

            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($crops === []): ?>
                <p>아직 등록한 작물이 없습니다.</p>
            <?php else: ?>
                <ul>
                    <?php foreach ($crops as $crop): ?>
                        <li>
                            <a href="/Nuvia/pages/crops/detail.php?id=<?= (int) $crop['crop_id'] ?>">
                                <?= htmlspecialchars($crop['crop_name'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <span>등록일 <?= htmlspecialchars($crop['created_at'], ENT_QUOTES, 'UTF-8') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </main>
    </body>
</html>
