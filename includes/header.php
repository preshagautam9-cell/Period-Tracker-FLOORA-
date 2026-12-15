<?php
/**
 * Floora – shared page head + app shell opening.
 *
 * Pages set: $page, $pageTitle, optionally $useCharts, $bodyClass.
 */
declare(strict_types=1);

$user         = $user ?? current_user();
$page         = $page ?? '';
$pageTitle    = $pageTitle ?? 'Dashboard';
$useCharts    = $useCharts ?? false;
$bodyClass    = $bodyClass ?? '';
$flash        = get_flash();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Floora — a calm, private period cycle tracker.">
    <meta name="theme-color" content="#219F9A">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle) ?> · Floora</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/pages.css">
    <link rel="stylesheet" href="assets/css/pages2.css">
    <link rel="stylesheet" href="assets/css/auth.css">
    <link rel="stylesheet" href="assets/css/responsive.css">
    <?php if ($useCharts): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <?php endif; ?>
</head>
<body class="app-body <?= e($bodyClass) ?>">
    <div class="ambient" aria-hidden="true">
        <span class="ambient-blob ambient-one"></span>
        <span class="ambient-blob ambient-two"></span>
        <span class="ambient-grain"></span>
    </div>

    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/topbar.php'; ?>

            <main class="page page-enter" id="page">
                <?php if ($flash): ?>
                <div id="flash-data"
                     data-type="<?= e($flash['type']) ?>"
                     data-message="<?= e($flash['message']) ?>"
                     hidden></div>
                <?php endif; ?>
