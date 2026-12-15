<?php
/**
 * Floora – sign in.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
guest_only();

$errors = [];
$email = '';

if (is_post()) {
    require_csrf();

    $email = strtolower(trim((string) post('email')));
    $password = (string) post('password');

    if (login_throttled()) {
        $errors[] = 'Too many sign-in attempts. Please wait a few minutes and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please enter a valid email address and password.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if ($row && password_verify($password, $row['password_hash'])) {
            auth_login($row);

            if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
                $fresh = password_hash($password, PASSWORD_DEFAULT);
                $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
                $update->execute([$fresh, (int) $row['id']]);
            }

            flash('success', 'Welcome back, ' . first_name($row['name']) . '. Your cycle is right where you left it.');

            $intended = (string) ($_SESSION['intended'] ?? '');
            unset($_SESSION['intended']);
            $allowed = ['dashboard.php', 'calendar.php', 'tracking.php', 'symptoms.php', 'history.php', 'insights.php', 'reminders.php', 'settings.php', 'profile.php'];
            redirect(in_array($intended, $allowed, true) ? $intended : 'dashboard.php');
        }

        login_failed();
        $errors[] = 'Email or password is incorrect.';
    }
}

$authTitle = 'Sign in';
require __DIR__ . '/includes/auth_header.php';
?>
            <h1 class="auth-title">Welcome back</h1>
            <p class="auth-sub">Sign in to pick up where you left off. Your data is private and waiting for you.</p>

            <?php foreach ($errors as $error): ?>
            <div class="auth-error" role="alert">
                <i data-lucide="alert-circle"></i>
                <span><?= e($error) ?></span>
            </div>
            <?php endforeach; ?>

            <?php if (isset($_GET['deleted'])): ?>
            <div class="auth-notice" role="status">
                <i data-lucide="check-circle"></i>
                <span>Your Floora account and all of its records were permanently deleted. Take care of yourself.</span>
            </div>
            <?php endif; ?>

            <form method="post" action="login.php" class="auth-form" novalidate>
                <?= csrf_field() ?>

                <label class="field" for="loginEmail">
                    <span class="field-label">Email address</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="mail"></i></span>
                        <input class="input" type="email" name="email" id="loginEmail"
                               value="<?= e($email) ?>" placeholder="you@example.com"
                               autocomplete="email" required>
                    </span>
                </label>

                <label class="field" for="loginPassword">
                    <span class="field-label">Password</span>
                    <span class="input-wrap">
                        <span class="input-icon"><i data-lucide="lock"></i></span>
                        <input class="input" type="password" name="password" id="loginPassword"
                               placeholder="Your password" autocomplete="current-password" required>
                        <button type="button" class="auth-pw-toggle" data-password-toggle="loginPassword" aria-label="Show password">
                            <i data-lucide="eye"></i>
                        </button>
                    </span>
                </label>

                <div class="auth-extras">
                    <span><i data-lucide="shield-check" style="width:13px;height:13px;vertical-align:-2px;"></i> Private session</span>
                </div>

                <button type="submit" class="btn btn-primary btn-lg auth-submit">
                    <span class="spinner"></span>
                    <span class="btn-label">Sign in</span>
                    <i data-lucide="arrow-right"></i>
                </button>
            </form>

            <div class="auth-demo">
                <i data-lucide="sparkles"></i>
                <div>
                    <strong>Explore with the demo account.</strong><br>
                    <span>demo@floora.app · Floora123!</span>
                </div>
                <button type="button" data-demo-fill>Use demo</button>
            </div>

            <p class="auth-switch">New to Floora? <a href="register.php">Create your account</a></p>
            <p class="auth-legal">
                Floora is a personal tracking tool. Cycle predictions are estimates, not medical advice or diagnosis.
            </p>
<?php require __DIR__ . '/includes/auth_footer.php'; ?>
