<?php
/**
 * Floora – user profile.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user   = current_user();
$userId = (int) $user['id'];
$stats  = cycle_stats($userId);
$state  = cycle_state($userId);

$page = 'profile';
$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="user"></i> Your space</span>
        <h1 class="page-title">My Profile</h1>
        <p class="page-sub">Your account details and a snapshot of your Floora journey so far.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="settings.php"><i data-lucide="settings"></i> Settings</a>
    </div>
</div>

<section class="profile-hero">
    <span class="profile-avatar"><?= e(initials($user['name'])) ?></span>
    <div class="profile-info">
        <h2 class="profile-name"><?= e($user['name']) ?></h2>
        <span class="profile-email"><i data-lucide="mail"></i> <?= e($user['email']) ?></span>
        <div class="profile-tags">
            <span class="pill pill-soft"><i data-lucide="calendar-heart"></i> Member since <?= e(date_fmt(substr((string) $user['created_at'], 0, 10), 'F Y')) ?></span>
            <span class="pill pill-pink"><i data-lucide="shield-check"></i> Private account</span>
            <?php if ($state['has_data']): ?>
                <span class="pill pill-lav"><i data-lucide="flower-2"></i> <?= e($state['phase_label']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="profile-stats">
        <div class="profile-stat">
            <strong><?= (int) $stats['cycle_count'] ?></strong>
            <span>Periods</span>
        </div>
        <div class="profile-stat">
            <strong><?= count_logs($userId) ?></strong>
            <span>Check-ins</span>
        </div>
        <div class="profile-stat">
            <strong><?= tracking_streak($userId) ?></strong>
            <span>Day streak</span>
        </div>
    </div>
</section>

<div class="profile-grid">
    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Account details</h2>
                <p class="card-sub">Update your name or the email you sign in with.</p>
            </div>
            <span class="icon-tile tone-teal"><i data-lucide="id-card"></i></span>
        </div>

        <form class="form-grid" method="post" action="actions/profile_save.php">
            <?= csrf_field() ?>

            <label class="field" for="profileName">
                <span class="field-label">Your name</span>
                <span class="input-wrap">
                    <span class="input-icon"><i data-lucide="user"></i></span>
                    <input class="input" type="text" name="name" id="profileName"
                           value="<?= e($user['name']) ?>" maxlength="80" autocomplete="name" required>
                </span>
            </label>

            <label class="field" for="profileEmail">
                <span class="field-label">Email address</span>
                <span class="input-wrap">
                    <span class="input-icon"><i data-lucide="mail"></i></span>
                    <input class="input" type="email" name="email" id="profileEmail"
                           value="<?= e($user['email']) ?>" maxlength="190" autocomplete="email" required>
                </span>
                <span class="field-hint">You'll use this email next time you sign in.</span>
            </label>

            <div class="soft-banner">
                <i data-lucide="shield-check"></i>
                <span>Your name and email are only used inside Floora. They are never shared with third parties.</span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span class="spinner"></span>
                    <span class="btn-label">Save changes</span>
                    <i data-lucide="check"></i>
                </button>
            </div>
        </form>
    </section>

    <aside class="cal-side">
        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">Quick actions</h2>
                    <p class="card-sub">Everything else about your account.</p>
                </div>
            </div>

            <ul class="account-list">
                <li><a href="dashboard.php"><i data-lucide="layout-dashboard"></i> Go to dashboard</a></li>
                <li><a href="settings.php"><i data-lucide="settings"></i> Preferences &amp; password</a></li>
                <li><a href="reminders.php"><i data-lucide="bell-ring"></i> Manage reminders</a></li>
                <li><a href="actions/export.php"><i data-lucide="download"></i> Download my data</a></li>
                <li>
                    <form action="logout.php" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="danger-link"><i data-lucide="log-out"></i> Sign out</button>
                    </form>
                </li>
            </ul>
        </section>

        <section class="card">
            <div class="card-head">
                <div>
                    <h2 class="card-title">At a glance</h2>
                </div>
            </div>
            <ul class="summary-list">
                <li class="summary-row">
                    <span><i data-lucide="repeat"></i> Average cycle</span>
                    <strong><?= (int) $stats['avg_cycle'] ?>d</strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="hourglass"></i> Average period</span>
                    <strong><?= (int) $stats['avg_period'] ?>d</strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="waves"></i> Regularity</span>
                    <strong style="font-size:13px;"><?= e($stats['regularity']['label']) ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="calendar"></i> Logged since</span>
                    <strong style="font-size:13px;"><?= $stats['first_start'] ? e(date_fmt($stats['first_start'], 'M Y')) : '—' ?></strong>
                </li>
            </ul>
        </section>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
