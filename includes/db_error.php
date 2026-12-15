<?php
/** Friendly setup screen shown when the database cannot be reached. */
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Floora · Database setup</title>
<style>
    :root { color-scheme: light; }
    * { box-sizing: border-box; }
    body {
        margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px;
        font-family: "Segoe UI", system-ui, -apple-system, sans-serif;
        background: radial-gradient(circle at 15% 15%, #d9f4f1, transparent 55%),
                    radial-gradient(circle at 85% 85%, #fbe3e9, transparent 55%), #eaf9f7;
        color: #26334d;
    }
    .setup-card {
        width: min(640px, 100%); background: #fff; border-radius: 28px; padding: 40px;
        box-shadow: 0 30px 70px -30px rgba(18, 74, 72, .45);
    }
    .mark {
        width: 56px; height: 56px; border-radius: 18px; display: grid; place-items: center;
        background: linear-gradient(145deg, #219f9a, #177873); color: #fff; font-size: 26px;
        margin-bottom: 20px;
    }
    h1 { font-size: 26px; margin: 0 0 8px; letter-spacing: -.02em; }
    p { color: #5f6d86; line-height: 1.65; margin: 0 0 18px; }
    ol { padding-left: 22px; line-height: 1.9; color: #3c4a63; margin: 0 0 22px; }
    code {
        background: #eef6f5; border-radius: 7px; padding: 2px 7px; font-size: .92em;
        color: #177873;
    }
    .note {
        background: #fff6f8; border: 1px solid #ffdbe4; border-radius: 14px;
        padding: 14px 16px; font-size: 14px; color: #8a4a5c; margin-bottom: 22px;
    }
    a.btn {
        display: inline-flex; align-items: center; gap: 8px; text-decoration: none;
        background: #219f9a; color: #fff; font-weight: 600; padding: 12px 22px;
        border-radius: 999px; transition: transform .2s ease, background .2s ease;
    }
    a.btn:hover { background: #177873; transform: translateY(-1px); }
</style>
</head>
<body>
<main class="setup-card">
    <div class="mark">🌸</div>
    <h1>Let's connect your database</h1>
    <p>Floora couldn't reach the <code>floora_db</code> database. This usually means MySQL isn't running yet or the SQL file hasn't been imported.</p>
    <ol>
        <li>Open <strong>XAMPP Control Panel</strong> and start <strong>Apache</strong> and <strong>MySQL</strong>.</li>
        <li>Open <a href="http://localhost/phpmyadmin" target="_blank" rel="noopener">phpMyAdmin</a>.</li>
        <li>Go to <strong>Import</strong> and choose <code>database/floora_db.sql</code> from the project folder.</li>
        <li>Click <strong>Import</strong>, then refresh this page.</li>
    </ol>
    <div class="note">
        Using a MySQL password? Open <code>config/config.php</code> and update <code>DB_PASS</code>.
    </div>
    <a class="btn" href="">↻ Try again</a>
</main>
</body>
</html>
