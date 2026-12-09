<?php
    session_start();

    $userId = $_SESSION['user_id'] ?? null;

    if (!is_int($userId) || $userId < 1) {
        header('Location: /Nuvia/pages/auth/login.php', true, 303);
        exit;
    }

    $crops = [];
    $search = trim((string) filter_input(INPUT_GET, 'q'));
    $zoneFilter = filter_input(INPUT_GET, 'zone', FILTER_VALIDATE_INT);
    $favoritesOnly = filter_input(INPUT_GET, 'favorites') === '1';
    $_SESSION['favorite_csrf'] ??= bin2hex(random_bytes(32));
    $filters = [];
    if ($search !== '') {
        $filters['q'] = $search;
    }
    if (is_int($zoneFilter)) {
        $filters['zone'] = $zoneFilter;
    }
    $allQuery = http_build_query($filters);
    $favoritesQuery = http_build_query($filters + ['favorites' => '1']);
    $favoriteAction = '/Nuvia/actions/crops/favorite.php?' . http_build_query(
        ['return' => 'list'] + $filters + ($favoritesOnly ? ['favorites' => '1'] : [])
    );
    $cropZones = [];
    $error = '';

    try {
        require __DIR__ . '/../../app/db.php';

        $statement = $pdo->prepare(
            'SELECT crops.crop_id, crops.crop_name, crops.transplant_date, crops.expected_harvest_date,
                    crops.zone_id, crops.is_favorite, zones.zone_name
             FROM crops
             LEFT JOIN zones ON zones.zone_id = crops.zone_id
             WHERE crops.member_id = :member_id
             ORDER BY crops.created_at DESC, crops.crop_id DESC'
        );
        $statement->execute(['member_id' => $userId]);
        $crops = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($crops as $crop) {
            if ($crop['zone_name'] !== null) {
                $cropZones[$crop['zone_id']] = $crop['zone_name'];
            }
        }
        natcasesort($cropZones);
        $crops = array_filter($crops, static fn (array $crop): bool =>
            ($search === '' || stripos($crop['crop_name'], $search) !== false)
            && (!is_int($zoneFilter) || (int) $crop['zone_id'] === $zoneFilter)
            && (!$favoritesOnly || (int) $crop['is_favorite'] === 1)
        );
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
        <?php require __DIR__ . '/../../includes/navigation.php'; ?>
        <main class="workspace">
            <header class="page-heading">
                <h1>작물 관리</h1>
                <a class="button" href="/Nuvia/pages/crops/form.php">+ 작물 추가</a>
            </header>

            <?php if ($error === ''): ?>
                <form class="crop-filters" method="get">
                    <?php if ($favoritesOnly): ?>
                        <input type="hidden" name="favorites" value="1">
                    <?php endif; ?>
                    <label class="crop-search-field">
                        <span class="visually-hidden">작물 이름 검색</span>
                        <input type="search" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="이름으로 작물 검색">
                    </label>
                    <label>
                        <span class="visually-hidden">구역</span>
                        <select name="zone">
                            <option value="">모든 구역</option>
                            <?php foreach ($cropZones as $zoneId => $zoneName): ?>
                                <option value="<?= (int) $zoneId ?>" <?= $zoneFilter === (int) $zoneId ? 'selected' : '' ?>><?= htmlspecialchars($zoneName, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button type="submit" class="button-secondary">검색</button>
                    <button type="submit" class="button-secondary crop-export-button"
                        formaction="/Nuvia/actions/crops/export.php">CSV 내보내기</button>
                </form>
                <nav class="crop-list-views" aria-label="작물 목록 필터">
                    <a href="/Nuvia/pages/crops/crop_overview.php<?= $allQuery !== '' ? '?' . htmlspecialchars($allQuery, ENT_QUOTES, 'UTF-8') : '' ?>" <?= !$favoritesOnly ? 'aria-current="page"' : '' ?>>모든 작물</a>
                    <a href="/Nuvia/pages/crops/crop_overview.php?<?= htmlspecialchars($favoritesQuery, ENT_QUOTES, 'UTF-8') ?>" <?= $favoritesOnly ? 'aria-current="page"' : '' ?>>관심 작물</a>
                </nav>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($crops === []): ?>
                <p><?= $search !== '' || is_int($zoneFilter) ? '조건에 맞는 작물이 없어요.' : ($favoritesOnly ? '아직 등록한 관심 작물이 없어요.' : '아직 등록한 작물이 없습니다.') ?></p>
            <?php else: ?>
                <div class="panel crop-list">
                    <div class="crop-row crop-list-heading" aria-hidden="true">
                        <span>작물 이름</span><span>구역</span><span>정식일</span><span>수확 예정일</span><span></span>
                    </div>
                    <ul role="list">
                        <?php foreach ($crops as $crop): ?>
                            <?php
                                $isFavorite = (int) $crop['is_favorite'] === 1;
                                $favoriteLabel = $crop['crop_name'] . ' 관심 작물';
                            ?>
                            <li class="crop-list-item">
                                <a class="crop-row crop-link" href="/Nuvia/pages/crops/detail.php?id=<?= (int) $crop['crop_id'] ?>">
                                    <strong><?= htmlspecialchars($crop['crop_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="crop-zone"><?= htmlspecialchars($crop['zone_name'] ?? '미지정', ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><span class="crop-date-label">정식일 </span><?= htmlspecialchars(str_replace('-', '.', $crop['transplant_date']), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><span class="crop-date-label">수확 예정일 </span><?= htmlspecialchars(str_replace('-', '.', $crop['expected_harvest_date']), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="crop-detail-label" aria-hidden="true">상세 보기 →</span>
                                </a>
                                <form class="crop-list-favorite" method="post" action="<?= htmlspecialchars($favoriteAction, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="crop_id" value="<?= (int) $crop['crop_id'] ?>">
                                    <input type="hidden" name="is_favorite" value="<?= $isFavorite ? 0 : 1 ?>">
                                    <input type="hidden" name="favorite_csrf" value="<?= htmlspecialchars($_SESSION['favorite_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="button-secondary" type="submit"
                                        aria-label="<?= htmlspecialchars($favoriteLabel, ENT_QUOTES, 'UTF-8') ?>"
                                        aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
                                        <span aria-hidden="true"><?= $isFavorite ? '♥' : '♡' ?></span>
                                    </button>
                                </form>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p class="muted">등록된 작물 <?= count($crops) ?>개</p>
            <?php endif; ?>
        </main>
    </body>
</html>
