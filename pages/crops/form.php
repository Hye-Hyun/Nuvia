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

    $zones = [];
    try {
        require __DIR__ . '/../../app/db.php';
        $zones = $pdo->query('SELECT zone_id, zone_name FROM zones ORDER BY zone_name, zone_id')
            ->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = '구역 목록을 불러오지 못했어요. 다시 시도해 주세요.';
    }

?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - 작물 등록</title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
    </head>

    <body>
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace">
            <a class="back-link" href="/Nuvia/pages/crops/crop_overview.php">← 목록으로 돌아가기</a>
            <h1>작물 등록</h1>

            <?php if($error !== ''):?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
            <?php endif; ?>

            <form class="panel editor" method="POST" action="/Nuvia/actions/crops/register.php">
                <input type="hidden" name="crop_register_csrf"
                    value="<?=htmlspecialchars($_SESSION['crop_register_csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <h2 class="editor-heading">작물 정보</h2>
                <div class="editor-fields">
                <label>
                    작물 이름
                    <input type="text" id="crop_name" name="crop_name"
                    maxlength="100" required>
                </label>

                <label>
                    품종 (선택)
                    <input type="text" id="variety" name="variety" maxlength="100">
                </label>

                <label>
                    정식일
                    <input type="date" id="transplant_date" name="transplant_date" required>
                </label>

                <label>
                    수확 예정일
                    <input type="date" id="expected_harvest_date" name="expected_harvest_date" required>
                </label>

                <label>
                    구역
                    <span class="editor-select">
                        <select id="zone_id" name="zone_id" required>
                            <option value="">구역을 선택해 주세요</option>
                            <?php foreach ($zones as $zone): ?>
                                <option value="<?= (int) $zone['zone_id'] ?>"><?= htmlspecialchars($zone['zone_name'], ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </span>
                </label>
                </div>
                <?php if ($zones === [] && $error === ''): ?>
                    <p>선택할 구역이 없어요.</p>
                <?php endif; ?>

                <div class="form-actions">
                    <a class="button button-secondary" href="/Nuvia/pages/crops/crop_overview.php">취소</a>
                    <button type="submit" <?= $zones === [] ? 'disabled' : '' ?>>등록하기</button>
                </div>
            </form>
        </main>
    </body>
</html>
