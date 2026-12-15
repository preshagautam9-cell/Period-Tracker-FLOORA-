<?php
declare(strict_types=1);

$navGroups = [
    [
        'label' => 'Main',
        'items' => [
            ['slug' => 'dashboard', 'label' => 'Dashboard',        'href' => 'dashboard.php', 'icon' => 'layout-dashboard'],
            ['slug' => 'calendar',  'label' => 'My Calendar',      'href' => 'calendar.php',  'icon' => 'calendar-days'],
            ['slug' => 'tracking',  'label' => 'Cycle Tracking',   'href' => 'tracking.php',  'icon' => 'flower-2'],
            ['slug' => 'symptoms',  'label' => 'Symptoms & Mood',  'href' => 'symptoms.php',  'icon' => 'heart-pulse'],
        ],
    ],
    [
        'label' => 'Insights',
        'items' => [
            ['slug' => 'history',  'label' => 'Cycle History',      'href' => 'history.php',  'icon' => 'history'],
            ['slug' => 'insights', 'label' => 'Insights & Analytics','href' => 'insights.php', 'icon' => 'bar-chart-3'],
        ],
    ],
    [
        'label' => 'Manage',
        'items' => [
            ['slug' => 'reminders', 'label' => 'Reminders', 'href' => 'reminders.php', 'icon' => 'bell-ring'],
            ['slug' => 'settings',  'label' => 'Settings',  'href' => 'settings.php',  'icon' => 'settings'],
        ],
    ],
];
?>
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-head">
        <a class="brand" href="dashboard.php" aria-label="Floora home">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 48 48" fill="none">
                    <g fill="currentColor">
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".95"/>
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".9" transform="rotate(60 24 24)"/>
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".85" transform="rotate(120 24 24)"/>
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".95" transform="rotate(180 24 24)"/>
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".9" transform="rotate(240 24 24)"/>
                        <ellipse cx="24" cy="12" rx="6.1" ry="8" opacity=".85" transform="rotate(300 24 24)"/>
                    </g>
                    <circle cx="24" cy="24" r="4.6" fill="#F7C6D0"/>
                </svg>
            </span>
            <span class="brand-text">
                <span class="brand-name">floora<span class="brand-dot">.</span></span>
                <span class="brand-tag">your cycle companion</span>
            </span>
        </a>
        <button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Close navigation">
            <i data-lucide="x"></i>
        </button>
    </div>

    <nav class="side-nav">
        <?php foreach ($navGroups as $group): ?>
            <p class="nav-label"><?= e($group['label']) ?></p>
            <div class="nav-group">
                <?php foreach ($group['items'] as $item): ?>
                    <?php $active = $page === $item['slug']; ?>
                    <a href="<?= e($item['href']) ?>"
                       class="nav-link<?= $active ? ' is-active' : '' ?>"
                       <?= $active ? 'aria-current="page"' : '' ?>>
                        <span class="nav-icon"><i data-lucide="<?= e($item['icon']) ?>"></i></span>
                        <span class="nav-text"><?= e($item['label']) ?></span>
                        <?php if ($active): ?><span class="nav-active-dot" aria-hidden="true"></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="privacy-card">
            <span class="privacy-icon"><i data-lucide="shield-check"></i></span>
            <div>
                <strong>Private by design</strong>
                <span>Your data stays with you.</span>
            </div>
        </div>

        <form action="logout.php" method="post" class="logout-form">
            <?= csrf_field() ?>
            <button type="submit" class="nav-link nav-logout">
                <span class="nav-icon"><i data-lucide="log-out"></i></span>
                <span class="nav-text">Logout</span>
            </button>
        </form>
    </div>
</aside>
