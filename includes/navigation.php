<?php
    $currentPage = basename($_SERVER['SCRIPT_NAME']);
    $activeMenu = match ($currentPage) {
        'dashboard.php' => 'dashboard',
        'mypage.php', 'account_update.php', 'help.php' => 'mypage',
        'environment.php', 'environment_sensor.php' => 'data',
        default => 'plant',
    };
    $navigation = [
        'dashboard' => ['대시보드', '/Nuvia/pages/dashboard.php', 'nav-dashboard'],
        'plant' => ['작물 관리', '/Nuvia/pages/crops/crop_overview.php', 'nav'],
        'data' => ['환경 관리', '/Nuvia/pages/environment.php', 'nav-environment'],
        'mypage' => ['마이 페이지', '/Nuvia/pages/mypage.php', 'nav-account'],
    ];
    $_SESSION['logout_csrf'] ??= bin2hex(random_bytes(32));
?>
<aside class="app-sidebar">
    <a class="brand" aria-label="Nuvia 대시보드" href="/Nuvia/pages/dashboard.php">Nuv<span class="brand-letter">ı<img src="/Nuvia/assets/figma/brand-ellipse1.svg" alt=""></span>a</a>
    <nav class="app-nav" aria-label="주 메뉴">
        <?php foreach ($navigation as $icon => [$label, $url, $activeAssets]): ?>
            <?php
                $isActive = $icon === $activeMenu;
                $assets = $isActive ? $activeAssets : 'nav';
                $mobileAssets = $currentPage === 'mypage.php' && $icon === 'plant' ? 'mypage' : $assets;
            ?>
            <a class="nav-item" href="<?= $url ?>" <?= $isActive ? 'aria-current="page"' : '' ?>>
                <picture>
                    <source media="(max-width: 700px)" srcset="/Nuvia/assets/figma/<?= $mobileAssets ?>-mobile-<?= $icon ?>.svg">
                    <img src="/Nuvia/assets/figma/<?= $assets ?>-desktop-<?= $icon ?>.svg" alt="">
                </picture>
                <span class="nav-label"><?= $label ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="sidebar-logout" method="post" action="/Nuvia/actions/accounts/logout.php">
        <input type="hidden" name="logout_csrf" value="<?= htmlspecialchars($_SESSION['logout_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">로그아웃</button>
    </form>
</aside>
