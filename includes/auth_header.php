<?php
/**
 * Floora – split-screen authentication layout (art + card opening).
 */
declare(strict_types=1);

$authTitle = $authTitle ?? 'Sign in';
$flash = get_flash();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Floora — a calm, private period cycle tracker.">
    <meta name="theme-color" content="#219F9A">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($authTitle) ?> · Floora</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
</head>
<body class="auth-body">
    <div class="auth-shell">
        <section class="auth-art">
            <div class="auth-art-top">
                <a class="auth-brand brand" href="login.php" aria-label="Floora home">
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
                <span class="auth-art-badge">Private &amp; free</span>
            </div>

            <div class="auth-art-mid">
                <h2 class="auth-headline">Your cycle,<br><em>in bloom.</em></h2>
                <p class="auth-copy">
                    A calm, private space to understand your body — track periods, moods and symptoms,
                    and see what's coming next with gentle, data-backed predictions.
                </p>

                <div class="auth-preview">
                    <div class="auth-preview-card">
                        <span class="preview-label">Your rhythm</span>
                        <strong>28 days</strong>
                        <span>Very regular cycle</span>
                        <div class="preview-line"><i></i></div>
                    </div>
                    <div class="auth-preview-card">
                        <span class="preview-label">Today</span>
                        <strong>Luteal phase</strong>
                        <span>Slow down &amp; unwind</span>
                        <div class="preview-line"><i style="width: 86%"></i></div>
                    </div>
                </div>
            </div>

            <div class="auth-art-bottom">
                <span><i data-lucide="shield-check"></i> Private by design</span>
                <span>Floora · cycle companion</span>
            </div>

            <div class="auth-bloom" aria-hidden="true">
                <svg viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="1.4">
                    <circle cx="100" cy="100" r="78"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38" transform="rotate(60 100 100)"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38" transform="rotate(120 100 100)"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38" transform="rotate(180 100 100)"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38" transform="rotate(240 100 100)"/>
                    <ellipse cx="100" cy="44" rx="20" ry="38" transform="rotate(300 100 100)"/>
                    <circle cx="100" cy="100" r="22"/>
                </svg>
            </div>
        </section>

        <div class="auth-form-side">
            <div class="auth-card">
                <div class="auth-card-mobile-brand">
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
                    <span class="brand-name">floora<span class="brand-dot">.</span></span>
                </div>

                <?php if ($flash): ?>
                <div id="flash-data"
                     data-type="<?= e($flash['type']) ?>"
                     data-message="<?= e($flash['message']) ?>"
                     hidden></div>
                <?php endif; ?>
