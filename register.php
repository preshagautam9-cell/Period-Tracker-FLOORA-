<?php
/**
 * Floora – create an account.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
guest_only();

$errors = [];
$name = '';
$email = '';

if (is_post()) {
    require_csrf();

    $name = trim((string) post('name'));
    $email = strtolower(trim((string) post('email')));
    $password = (string) post('password');
    $confirm = (string) post('password_confirm');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
        $errors[] = 'Please enter your name (2–80 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (mb_strlen($password) < 8) {
        $errors[] = 'Your password needs at least 8 characters.';
    } elseif (mb_strlen($password) > 72) {
        $errors[] = 'Please choose a password shorter than 72 characters.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Use at least one letter and one number in your password.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords do not match.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            $errors[] = 'That email is already registered. Try signing in instead.';
        }
    }

    if (!$errors) {
        try {
            $pdo = db();
            $pdo->beginTransaction();

            $insert = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $userId = (int) $pdo->lastInsertId();

            $settings = $pdo->prepare(
                'INSERT INTO cycle_settings (user_id, cycle_length, period_length, reminders_enabled, reminder_days_before, reminder_time)
                 VALUES (?, 28, 5, 1, 2, ?)'
            );
            $settings->execute([$userId, '09:00:00']);

            $reminders = $pdo->prepare(
                'INSERT INTO reminders (user_id, title, type, days_before, time_of_day, message, is_enabled)
                 VALUES (?, ?, ?, ?, ?, ?, 1)'
            );
            $reminders->execute([
                $userId,
                'Period starting soon',
                'period',
                2,
                '09:00:00',
                'Your period is expected in 2 days. Time to stock up on essentials.',
            ]);
            $reminders->execute([
                $userId,
                'Ovulation window',
                'ovulation',
                0,
                '10:00:00',
                'Your estimated fertile window is opening.',
            ]);

            $pdo->commit();

            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            auth_login($stmt->fetch());

            flash('success', 'Welcome to Floora, ' . first_name($name) . '. Log your first period to unlock predictions.');
            redirect('dashboard.php');
        } catch (PDOException $exception) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                $errors[] = 'That email is already registered. Try signing in instead.';
            } else {
                $errors[] = 'Something went wrong while creating your account. Please try again.';
            }
        }
    }
}

$authTitle = 'Create account';
require __DIR__ . '/includes/auth_header.php';
?>
            <h1 class="auth-title">Create your account</h1>
            <p class="auth-sub">A calm, private home for your cycle. It takes less than a minute.</p>

            <?php foreach ($errors as $error): ?>
            <div class="auth-error" role="alert">
                <i data-lucide="alert-circle"></i>
                <span><?= e($error) ?></span>
            </div>
            <?php endforeach; ?>

            <form method="post" action="register.php" class="auth-form" novalidate>
                <?= csrf_field() ?>

                <label class="field" for="regName">
                    <span class="field-label">Your name</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="user"></i></span>
                        <input class="input" type="text" name="name" id="regName"
                               value="<?= e($name) ?>" placeholder="Maya Chen"
                               autocomplete="name" maxlength="80" required>
                    </span>
                </label>

                <label class="field" for="regEmail">
                    <span class="field-label">Email address</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="mail"></i></span>
                        <input class="input" type="email" name="email" id="regEmail"
                               value="<?= e($email) ?>" placeholder="you@example.com"
                               autocomplete="email" maxlength="190" required>
                    </span>
                </label>

                <label class="field" for="regPassword">
                    <span class="field-label">Password</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="lock"></i></span>
                        <input class="input" type="password" name="password" id="regPassword"
                               placeholder="At least 8 characters"
                               autocomplete="new-password" minlength="8" required
                               data-password-meter="pwMeter">
                        <button type="button" class="auth-pw-toggle" data-password-toggle="regPassword" aria-label="Show password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                    <span class="meter" id="pwMeter" data-level="0" aria-hidden="true">
                        <span></span><span></span><span></span><span></span>
                    </span>
                    <span class="field-hint">Use at least 8 characters with one letter and one number.</span>
                </label>

                <label class="field" for="regConfirm">
                    <span class="field-label">Confirm password</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="lock"></i></span>
                        <input class="input" type="password" name="password_confirm" id="regConfirm"
                               placeholder="Type it once more" autocomplete="new-password" required>
                        <button type="button" class="auth-pw-toggle" data-password-toggle="regConfirm" aria-label="Show password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                </label>

                <button type="submit" class="btn btn-primary btn-lg auth-submit">
                    <span class="spinner"></span>
                    <span class="btn-label">Create my account</span>
                    <i data-lucide="arrow-right"></i>
                </button>

                <p class="auth-mini-note">
                    <i data-lucide="shield-check"></i>
                    Your records stay private. You can export or delete everything at any time.
                </p>
            </form>

            <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
            <p class="auth-legal">
                Floora offers estimated cycle predictions for personal awareness only — not medical advice, diagnosis or contraception.
            </p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
