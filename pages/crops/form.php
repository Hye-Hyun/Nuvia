<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if(!is_int($userId) || $userId < 1){
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $isEditing = array_key_exists('id', $_GET);
    $cropId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4294967295],
    ]);
    $title = $isEditing ? '작물 수정' : '작물 등록';
    $returnUrl = $isEditing && is_int($cropId)
        ? '/Nuvia/pages/crops/detail.php?id=' . $cropId
        : '/Nuvia/pages/crops/crop_overview.php';
    $csrfKey = $isEditing ? 'crop_update_csrf' : 'crop_register_csrf';
    $_SESSION[$csrfKey] ??= bin2hex(random_bytes(32));

    $error = '';
    $crop = [];
    $zones = [];
    try {
        require __DIR__ . '/../../app/db.php';

        if ($isEditing) {
            $crop = false;
            if (is_int($cropId)) {
                $statement = $pdo->prepare(
                    'SELECT crop_name, variety, transplant_date, expected_harvest_date, zone_id
                     FROM crops WHERE crop_id = :crop_id AND member_id = :member_id'
                );
                $statement->execute(['crop_id' => $cropId, 'member_id' => $userId]);
                $crop = $statement->fetch(PDO::FETCH_ASSOC);
            }

            if ($crop === false) {
                http_response_code(404);
                $error = '작물을 찾을 수 없어요.';
                $returnUrl = '/Nuvia/pages/crops/crop_overview.php';
            } else {
                $error = $_SESSION['crop_update_error'][$cropId] ?? '';
                unset($_SESSION['crop_update_error'][$cropId]);
            }
        } else {
            $error = $_SESSION['crop_register_error'] ?? '';
            unset($_SESSION['crop_register_error']);
        }

        if ($crop !== false) {
            $zones = $pdo->query('SELECT zone_id, zone_name FROM zones ORDER BY zone_name, zone_id')
                ->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        http_response_code(500);
        $crop = false;
        $error = '작물 입력 화면을 불러오지 못했어요. 다시 시도해 주세요.';
    }

?>

<!DOCTYPE html>
<html lang="ko">
    <head>
        <meta charset = "UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Nuvia - <?= $title ?></title>
        <?php require __DIR__ . '/../../includes/head.php'; ?>
    </head>

    <body>
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace">
            <a class="back-link" href="<?= $returnUrl ?>">← <?= $isEditing && str_contains($returnUrl, 'detail.php') ? '상세로' : '목록으로' ?> 돌아가기</a>
            <h1><?= $title ?></h1>

            <?php if($error !== ''):?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8')?></p>
            <?php endif; ?>

            <?php if ($crop !== false): ?>
            <form class="panel editor" method="POST" action="/Nuvia/actions/crops/register.php">
                <input type="hidden" name="<?= $csrfKey ?>"
                    value="<?= htmlspecialchars($_SESSION[$csrfKey], ENT_QUOTES, 'UTF-8') ?>">
                <?php if ($isEditing): ?>
                    <input type="hidden" name="crop_id" value="<?= $cropId ?>">
                <?php endif; ?>

                <h2 class="editor-heading">작물 정보</h2>
                <div class="editor-fields">
                <label>
                    작물 이름
                    <input type="text" id="crop_name" name="crop_name"
                    value="<?= htmlspecialchars($crop['crop_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="100" required>
                </label>

                <label>
                    품종 (선택)
                    <input type="text" id="variety" name="variety"
                        value="<?= htmlspecialchars($crop['variety'] ?? '', ENT_QUOTES, 'UTF-8') ?>" maxlength="100">
                </label>

                <label>
                    정식일
                    <input type="date" id="transplant_date" name="transplant_date"
                        value="<?= htmlspecialchars($crop['transplant_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </label>

                <label>
                    수확 예정일
                    <input type="date" id="expected_harvest_date" name="expected_harvest_date"
                        value="<?= htmlspecialchars($crop['expected_harvest_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                </label>

                <label>
                    구역
                    <select id="zone_id" name="zone_id" required>
                    <option value="">구역을 선택해 주세요</option>
                    <?php foreach ($zones as $zone): ?>
                        <option value="<?= (int) $zone['zone_id'] ?>" <?= (int) $zone['zone_id'] === (int) ($crop['zone_id'] ?? 0) ? 'selected' : '' ?>><?= htmlspecialchars($zone['zone_name'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
                </label>
                </div>
                <?php if ($zones === [] && $error === ''): ?>
                    <p>선택할 구역이 없어요.</p>
                <?php endif; ?>

                <div class="form-actions">
                    <a class="button button-secondary" href="<?= $returnUrl ?>">취소</a>
                    <button type="submit" <?= $zones === [] ? 'disabled' : '' ?>><?= $isEditing ? '저장하기' : '등록하기' ?></button>
                </div>
            </form>
            <?php endif; ?>
        </main>
    </body>
</html>
