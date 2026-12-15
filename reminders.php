<?php
/**
 * Floora – reminders.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$user     = current_user();
$userId   = (int) $user['id'];
$settings = fetch_settings($userId);
$state    = cycle_state($userId);
$reminders = reminder_list($userId);

$due = [];
$cards = [];
$typeMeta = [
    'period'    => ['label' => 'Period',    'icon' => 'droplet', 'tone' => 'tone-pink'],
    'ovulation' => ['label' => 'Ovulation', 'icon' => 'sun',     'tone' => 'tone-lav'],
    'custom'    => ['label' => 'Custom',    'icon' => 'bell',    'tone' => 'tone-teal'],
];

foreach ($reminders as $reminder) {
    $meta = $typeMeta[$reminder['type']] ?? $typeMeta['custom'];
    $trigger = null;

    if ($reminder['type'] === 'period' && $state['has_data'] && $state['next_period']) {
        $trigger = add_days($state['next_period'], -(int) $reminder['days_before']);
    } elseif ($reminder['type'] === 'ovulation' && $state['has_data'] && $state['ovulation_date']) {
        $trigger = add_days($state['ovulation_date'], -(int) $reminder['days_before']);
    } elseif ($reminder['type'] === 'custom' && !empty($reminder['remind_on'])) {
        $trigger = $reminder['remind_on'];
    }

    $reminder['meta'] = $meta;
    $reminder['trigger'] = $trigger;
    $cards[] = $reminder;

    if ((int) $reminder['is_enabled'] === 1 && (int) $settings['reminders_enabled'] === 1 && $trigger === today()) {
        $due[] = [
            'id' => (int) $reminder['id'],
            'title' => $reminder['title'],
            'message' => $reminder['message'] ?: 'A gentle nudge from Floora.',
        ];
    }
}

$page = 'reminders';
$pageTitle = 'Reminders';
require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow"><i data-lucide="bell-ring"></i> Gentle nudges, on your terms</span>
        <h1 class="page-title">Reminders</h1>
        <p class="page-sub">Set quiet reminders for upcoming periods, your fertile window or anything else you want to remember.</p>
    </div>
    <div class="head-actions">
        <button type="button" class="btn btn-primary" data-new-reminder>
            <i data-lucide="plus"></i> New reminder
        </button>
    </div>
</div>

<section class="notify-banner">
    <div class="notify-banner-left">
        <span class="icon-tile tone-teal"><i data-lucide="bell"></i></span>
        <div>
            <strong>Browser notifications</strong>
            <p>Floora can nudge you while the app is open. Nothing is sent anywhere — notifications come from your own browser.</p>
        </div>
    </div>
    <div class="head-actions">
        <span class="pill pill-neutral" data-notify-status>Checking…</span>
        <button type="button" class="btn btn-soft btn-sm" data-notify-test><i data-lucide="send"></i> <span class="btn-label">Send test</span></button>
        <button type="button" class="btn btn-primary btn-sm" data-notify-enable><i data-lucide="bell"></i> <span class="btn-label">Enable notifications</span></button>
    </div>
</section>

<div class="reminder-grid">
    <?php foreach ($cards as $reminder): ?>
        <?php
        $meta = $reminder['meta'];
        $enabled = (int) $reminder['is_enabled'] === 1;
        $payload = [
            'id' => (int) $reminder['id'],
            'title' => $reminder['title'],
            'type' => $reminder['type'],
            'remind_on' => $reminder['remind_on'],
            'days_before' => (int) $reminder['days_before'],
            'time_of_day' => $reminder['time_of_day'],
            'message' => $reminder['message'],
            'is_enabled' => (int) $reminder['is_enabled'],
        ];
        ?>
        <article class="card reminder-card<?= $enabled ? '' : ' is-off' ?>" data-reminder-card>
            <div class="reminder-top">
                <span class="icon-tile <?= e($meta['tone']) ?>"><i data-lucide="<?= e($meta['icon']) ?>"></i></span>
                <div style="flex:1;min-width:0;">
                    <h2 class="reminder-title"><?= e($reminder['title']) ?></h2>
                    <p class="reminder-sub"><?= e($meta['label']) ?> reminder · <?= e(fmt_time($reminder['time_of_day'])) ?></p>
                </div>
                <form method="post" action="actions/reminder_toggle.php" data-ajax-toggle>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $reminder['id'] ?>">
                    <label class="switch" title="<?= $enabled ? 'Turn off' : 'Turn on' ?>">
                        <input type="checkbox" name="is_enabled" value="1"<?= $enabled ? ' checked' : '' ?> aria-label="Toggle reminder">
                        <span class="switch-track"></span>
                    </label>
                </form>
            </div>

            <div class="reminder-body">
                <span class="reminder-line">
                    <i data-lucide="clock"></i>
                    <?= $enabled ? 'Active' : 'Paused' ?> · <?= e(fmt_time($reminder['time_of_day'])) ?>
                </span>
                <?php if ($reminder['type'] === 'period'): ?>
                    <span class="reminder-line">
                        <i data-lucide="calendar"></i>
                        <?= (int) $reminder['days_before'] === 0 ? 'On the expected day' : (int) $reminder['days_before'] . ' days before' ?> · <?= e(date_fmt($reminder['trigger'], 'M j')) ?>
                    </span>
                <?php elseif ($reminder['type'] === 'ovulation'): ?>
                    <span class="reminder-line">
                        <i data-lucide="calendar"></i>
                        <?= (int) $reminder['days_before'] === 0 ? 'On the estimated day' : (int) $reminder['days_before'] . ' days before' ?> · <?= e(date_fmt($reminder['trigger'], 'M j')) ?>
                    </span>
                <?php else: ?>
                    <span class="reminder-line">
                        <i data-lucide="calendar"></i>
                        <?= e(date_fmt($reminder['remind_on'], 'D, M j, Y')) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($reminder['message'])): ?>
                    <span class="reminder-line"><i data-lucide="message-circle"></i> <?= e(excerpt($reminder['message'], 90)) ?></span>
                <?php endif; ?>
            </div>

            <div class="reminder-foot">
                <span class="pill <?= $enabled ? 'pill-success' : 'pill-neutral' ?>">
                    <i data-lucide="<?= $enabled ? 'bell' : 'bell-off' ?>"></i> <?= $enabled ? 'On' : 'Off' ?>
                </span>
                <div class="reminder-actions">
                    <button type="button" class="icon-btn" data-edit-reminder="<?= e(json_for_js($payload)) ?>" aria-label="Edit reminder">
                        <i data-lucide="pencil"></i>
                    </button>
                    <form method="post" action="actions/reminder_delete.php"
                          data-confirm="Delete “<?= e($reminder['title']) ?>”? This reminder will stop appearing.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $reminder['id'] ?>">
                        <button type="submit" class="icon-btn danger" aria-label="Delete reminder">
                            <i data-lucide="trash-2"></i>
                        </button>
                    </form>
                </div>
            </div>
        </article>
    <?php endforeach; ?>

    <button type="button" class="add-reminder" data-new-reminder>
        <span class="add-icon"><i data-lucide="plus"></i></span>
        <strong>Add another reminder</strong>
        <span>Periods, ovulation or a custom nudge</span>
    </button>
</div>

<div class="soft-banner warn mt-3">
    <i data-lucide="info"></i>
    <span>Reminders are helpful prompts based on estimates. They are not a substitute for contraception or medical advice.</span>
</div>

<div id="reminderData"
     data-due="<?= e(json_for_js($due)) ?>"
     data-enabled="<?= (int) ($settings['reminders_enabled'] ?? 0) ?>"
     hidden></div>

<!-- Reminder editor -->
<div class="modal" id="reminderModal" hidden>
    <div class="modal-backdrop" data-close-modal></div>
    <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="reminderModalTitle">
        <button type="button" class="modal-x" data-close-modal aria-label="Close"><i data-lucide="x"></i></button>
        <span class="modal-emoji">🔔</span>
        <h3 id="reminderModalTitle">New reminder</h3>
        <p class="modal-sub">Choose what to be reminded about and when.</p>

        <form class="modal-form" id="reminderForm" method="post" action="actions/reminder_save.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="reminderId" value="">

            <div class="form-grid">
                <label class="field" for="reminderTitle">
                    <span class="field-label">Title</span>
                    <input class="input" type="text" name="title" id="reminderTitle" maxlength="120"
                           placeholder="Period starting soon" required>
                </label>

                <div class="form-grid two">
                    <label class="field" for="reminderType">
                        <span class="field-label">Remind me about</span>
                        <select class="select" name="type" id="reminderType">
                            <option value="period">My period</option>
                            <option value="ovulation">Ovulation window</option>
                            <option value="custom">A custom date</option>
                        </select>
                    </label>

                    <label class="field" for="reminderTime">
                        <span class="field-label">Time</span>
                        <input class="input" type="time" name="time_of_day" id="reminderTime" value="09:00" required>
                    </label>
                </div>

                <label class="field" for="reminderDays">
                    <span class="field-label">Days before</span>
                    <input class="input" type="number" name="days_before" id="reminderDays" min="0" max="14" value="2">
                    <span class="field-hint">For period and ovulation reminders. Use 0 for the day itself.</span>
                </label>

                <div class="field" data-reminder-date hidden>
                    <label class="field-label" for="reminderDate">Custom date</label>
                    <input class="input" type="date" name="remind_on" id="reminderDate">
                </div>

                <label class="field" for="reminderMessage">
                    <span class="field-label">Message <span class="text-muted">(optional)</span></span>
                    <textarea class="textarea" name="message" id="reminderMessage" rows="2" maxlength="255"
                              placeholder="A little note to yourself…"></textarea>
                </label>

                <label class="pref-row" for="reminderEnabled">
                    <span>
                        <strong>Reminder is active</strong>
                        <span>Turn this off to keep it saved but paused.</span>
                    </span>
                    <span class="switch">
                        <input type="checkbox" name="is_enabled" id="reminderEnabled" value="1" checked>
                        <span class="switch-track"></span>
                    </span>
                </label>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-ghost" data-close-modal>Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <span class="spinner"></span>
                    <span class="btn-label">Save reminder</span>
                    <i data-lucide="check"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<?php
$pageScripts = ['assets/js/reminders.js'];
require __DIR__ . '/includes/footer.php';
?>
