<?php
/**
 * Floora – settings.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user     = current_user();
$userId   = (int) $user['id'];
$settings = fetch_settings($userId);
$stats    = cycle_stats($userId);

$page = 'settings';
$pageTitle = 'Settings';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="settings"></i> Make Floora yours</span>
        <h1 class="page-title">Settings</h1>
        <p class="page-sub">Fine-tune your cycle preferences, reminders and account security. Changes apply to your account only.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost btn-sm" href="profile.php"><i data-lucide="user"></i> My profile</a>
    </div>
</div>

<form class="settings-layout" method="post" action="actions/settings_save.php">
    <?= csrf_field() ?>

    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Cycle preferences</h2>
                <p class="card-sub">Used only when you don't have enough history yet.</p>
            </div>
            <span class="icon-tile tone-teal"><i data-lucide="flower-2"></i></span>
        </div>

        <div class="settings-form">
            <div class="form-grid two">
                <label class="field" for="cycleLength">
                    <span class="field-label">Typical cycle length</span>
                    <input class="input" type="number" name="cycle_length" id="cycleLength"
                           min="20" max="45" value="<?= (int) $settings['cycle_length'] ?>" required>
                    <span class="field-hint">Days from the first day of one period to the next. 20–45.</span>
                </label>

                <label class="field" for="periodLength">
                    <span class="field-label">Typical period length</span>
                    <input class="input" type="number" name="period_length" id="periodLength"
                           min="2" max="10" value="<?= (int) $settings['period_length'] ?>" required>
                    <span class="field-hint">How many days your period usually lasts. 2–10.</span>
                </label>
            </div>

            <div class="soft-banner">
                <i data-lucide="info"></i>
                <span>Your logged periods always take priority. These defaults only shape predictions until you have real history.</span>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Reminder preferences</h2>
                <p class="card-sub">Choose when and how Floora nudges you.</p>
            </div>
            <span class="icon-tile tone-lav"><i data-lucide="bell-ring"></i></span>
        </div>

        <div class="settings-form">
            <label class="pref-row" for="remindersEnabled">
                <span>
                    <strong>Enable cycle reminders</strong>
                    <span>Show period and ovulation reminders in the app.</span>
                </span>
                <span class="switch">
                    <input type="checkbox" name="reminders_enabled" id="remindersEnabled" value="1"<?= (int) $settings['reminders_enabled'] === 1 ? ' checked' : '' ?>>
                    <span class="switch-track"></span>
                </span>
            </label>

            <div class="form-grid two">
                <label class="field" for="reminderDays">
                    <span class="field-label">Days before</span>
                    <input class="input" type="number" name="reminder_days_before" id="reminderDays"
                           min="0" max="14" value="<?= (int) $settings['reminder_days_before'] ?>" required>
                </label>

                <label class="field" for="reminderTime">
                    <span class="field-label">Preferred time</span>
                    <input class="input" type="time" name="reminder_time" id="reminderTime"
                           value="<?= e(substr((string) $settings['reminder_time'], 0, 5)) ?>" required>
                </label>
            </div>

            <p class="field-hint">Browser notifications are optional and only appear while Floora is open in a tab.</p>
        </div>
    </section>

    <div class="settings-card-wide settings-save-bar form-actions between" style="margin-top:0;">
        <span class="field-hint"><i data-lucide="shield-check" style="width:13px;height:13px;vertical-align:-2px;"></i> Only affects your account.</span>
        <button type="submit" class="btn btn-primary">
            <span class="spinner"></span>
            <span class="btn-label">Save preferences</span>
            <i data-lucide="check"></i>
        </button>
    </div>
</form>

<div class="settings-layout mt-3">
    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Change password</h2>
                <p class="card-sub">Use at least 8 characters with a letter and a number.</p>
            </div>
            <span class="icon-tile tone-cream"><i data-lucide="lock"></i></span>
        </div>

        <form class="settings-form" method="post" action="actions/password_change.php">
            <?= csrf_field() ?>

            <label class="field" for="currentPassword">
                <span class="field-label">Current password</span>
                <span class="input-wrap">
                    <span class="input-icon"><i data-lucide="key-round"></i></span>
                    <input class="input" type="password" name="current_password" id="currentPassword"
                           autocomplete="current-password" required>
                </span>
            </label>

            <div class="form-grid two">
                <label class="field" for="newPassword">
                    <span class="field-label">New password</span>
                    <input class="input" type="password" name="new_password" id="newPassword"
                           minlength="8" autocomplete="new-password" required data-password-meter="newMeter">
                    <span class="meter" id="newMeter" data-level="0" aria-hidden="true">
                        <span></span><span></span><span></span><span></span>
                    </span>
                </label>

                <label class="field" for="confirmNewPassword">
                    <span class="field-label">Confirm new password</span>
                    <input class="input" type="password" name="new_password_confirm" id="confirmNewPassword"
                           autocomplete="new-password" required>
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-soft">
                    <span class="spinner"></span>
                    <span class="btn-label">Update password</span>
                    <i data-lucide="arrow-right"></i>
                </button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <div>
                <h2 class="card-title">Privacy &amp; your data</h2>
                <p class="card-sub">Everything here belongs to you.</p>
            </div>
            <span class="icon-tile tone-success"><i data-lucide="shield-check"></i></span>
        </div>

        <div class="settings-form">
            <div class="soft-banner">
                <i data-lucide="lock"></i>
                <span>Your records are visible only to your account. Floora does not sell, share or sync your data with third parties.</span>
            </div>

            <ul class="summary-list">
                <li class="summary-row">
                    <span><i data-lucide="droplet"></i> Periods logged</span>
                    <strong><?= (int) $stats['cycle_count'] ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="notebook-pen"></i> Day check-ins</span>
                    <strong><?= count_logs($userId) ?></strong>
                </li>
                <li class="summary-row">
                    <span><i data-lucide="bell"></i> Reminders</span>
                    <strong><?= count(reminder_list($userId)) ?></strong>
                </li>
            </ul>

            <a class="btn btn-soft btn-block" href="actions/export.php">
                <i data-lucide="download"></i> Download my data (JSON)
            </a>
            <p class="field-hint">A complete copy of your periods, logs, moods, symptoms and reminders.</p>
        </div>
    </section>
</div>

<section class="card danger-zone mt-3">
    <div class="card-head">
        <div>
            <h2 class="card-title">Danger zone</h2>
            <p class="card-sub">These actions are permanent. Please read carefully.</p>
        </div>
        <span class="icon-tile tone-pink"><i data-lucide="alert-triangle"></i></span>
    </div>

    <div class="settings-layout">
        <form class="danger-form" method="post" action="actions/delete_data.php"
              data-confirm="Erase every period, log and reminder on this account? This cannot be undone.">
            <?= csrf_field() ?>
            <h4>Erase my cycle data</h4>
            <p class="field-hint">Deletes all periods, daily logs, moods, symptoms and reminders. Your account and preferences stay.</p>
            <label class="field" for="erasePassword">
                <span class="field-label">Your password</span>
                <input class="input" type="password" name="password" id="erasePassword" autocomplete="current-password" required>
            </label>
            <label class="field" for="eraseConfirm">
                <span class="field-label">Type DELETE to confirm</span>
                <input class="input" type="text" name="confirm" id="eraseConfirm" placeholder="DELETE" autocomplete="off" required>
            </label>
            <button type="submit" class="btn btn-danger">
                <i data-lucide="trash-2"></i> Erase all cycle data
            </button>
        </form>

        <form class="danger-form" method="post" action="actions/delete_account.php"
              data-confirm="Permanently delete your Floora account and every record? This cannot be undone.">
            <?= csrf_field() ?>
            <h4>Delete my account</h4>
            <p class="field-hint">Removes your account and all associated data permanently. You'll be signed out immediately.</p>
            <label class="field" for="deletePassword">
                <span class="field-label">Your password</span>
                <input class="input" type="password" name="password" id="deletePassword" autocomplete="current-password" required>
            </label>
            <label class="field" for="deleteConfirm">
                <span class="field-label">Type DELETE to confirm</span>
                <input class="input" type="text" name="confirm" id="deleteConfirm" placeholder="DELETE" autocomplete="off" required>
            </label>
            <button type="submit" class="btn btn-danger">
                <i data-lucide="user-x"></i> Delete my account
            </button>
        </form>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
