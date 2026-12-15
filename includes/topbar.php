<?php
declare(strict_types=1);

$topState = cycle_state((int) $user['id']);
$userInitials = initials($user['name']);

if ($topState['has_data']) {
    if ($topState['days_until'] > 0) {
        $periodHeadline = 'Period in ' . plural((int) $topState['days_until'], 'day');
    } elseif ($topState['days_until'] === 0) {
        $periodHeadline = 'Period expected today';
    } else {
        $periodHeadline = 'Period is ' . plural((int) $topState['late_days'], 'day') . ' late';
    }
}
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="icon-btn only-mobile" data-sidebar-toggle aria-label="Open navigation" aria-controls="sidebar">
            <i data-lucide="menu"></i>
        </button>

        <nav class="crumb" aria-label="Breadcrumb">
            <a href="dashboard.php" class="crumb-home">Floora</a>
            <i data-lucide="chevron-right"></i>
            <span class="crumb-current"><?= e($pageTitle) ?></span>
        </nav>
    </div>

    <div class="topbar-actions">
        <div class="date-chip">
            <i data-lucide="calendar-days"></i>
            <span><?= date('D, M j') ?></span>
        </div>

        <div class="dropdown">
            <button type="button" class="icon-btn notify-btn" data-dropdown-toggle="notifMenu" aria-label="Notifications" aria-expanded="false">
                <i data-lucide="bell"></i>
                <span class="notify-dot"></span>
            </button>
            <div class="dropdown-menu dropdown-notif" id="notifMenu" hidden>
                <div class="dd-head">
                    <strong>Notifications</strong>
                    <span class="pill pill-soft">Cycle</span>
                </div>

                <?php if ($topState['has_data']): ?>
                <div class="notif-item">
                    <span class="notif-icon notif-pink"><i data-lucide="droplet"></i></span>
                    <div>
                        <strong><?= e($periodHeadline) ?></strong>
                        <p><?= e(date_fmt($topState['next_period'], 'D, M j')) ?> · estimate, not medical advice</p>
                    </div>
                </div>
                <div class="notif-item">
                    <span class="notif-icon notif-lav"><i data-lucide="sun"></i></span>
                    <div>
                        <strong>Estimated ovulation</strong>
                        <p><?= e(date_fmt($topState['ovulation_date'], 'D, M j')) ?> · fertile window <?= e(date_fmt($topState['fertile_start'], 'M j')) ?>–<?= e(date_fmt($topState['fertile_end'], 'M j')) ?></p>
                    </div>
                </div>
                <?php else: ?>
                <div class="notif-empty">
                    <span><i data-lucide="sparkles"></i></span>
                    <p>Log your first period and Floora will start predicting your cycle.</p>
                </div>
                <?php endif; ?>

                <a class="dd-foot" href="reminders.php">Manage reminders <i data-lucide="arrow-right"></i></a>
            </div>
        </div>

        <div class="dropdown">
            <button type="button" class="avatar-btn" data-dropdown-toggle="userMenu" aria-label="Account menu" aria-expanded="false">
                <span class="avatar"><?= e($userInitials) ?></span>
                <span class="avatar-info">
                    <strong><?= e(first_name($user['name'])) ?></strong>
                    <span>View profile</span>
                </span>
                <i data-lucide="chevron-down"></i>
            </button>

            <div class="dropdown-menu dd-user" id="userMenu" hidden>
                <div class="dd-user-head">
                    <span class="avatar avatar-lg"><?= e($userInitials) ?></span>
                    <div>
                        <strong><?= e($user['name']) ?></strong>
                        <small><?= e($user['email']) ?></small>
                    </div>
                </div>
                <div class="dd-sep"></div>
                <a href="profile.php"><i data-lucide="user"></i> My profile</a>
                <a href="settings.php"><i data-lucide="settings"></i> Settings</a>
                <div class="dd-sep"></div>
                <form action="logout.php" method="post">
                    <?= csrf_field() ?>
                    <button type="submit" class="dd-danger"><i data-lucide="log-out"></i> Log out</button>
                </form>
            </div>
        </div>
    </div>
</header>
