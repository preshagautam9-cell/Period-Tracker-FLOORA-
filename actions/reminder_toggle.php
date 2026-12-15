<?php
/**
 * Floora – toggle a reminder on/off (AJAX).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_login();

if (!is_post()) {
    json_response(['ok' => false, 'message' => 'Invalid request.'], 405);
}

require_csrf();

$user = current_user();
$userId = (int) $user['id'];
$id = (int) post('id', 0);
$enabled = post('is_enabled', '0') === '1' ? 1 : 0;

if ($id <= 0) {
    json_response(['ok' => false, 'message' => 'Invalid reminder.'], 422);
}

$stmt = db()->prepare('UPDATE reminders SET is_enabled = ? WHERE id = ? AND user_id = ?');
$stmt->execute([$enabled, $id, $userId]);

if ($stmt->rowCount() === 0) {
    $check = db()->prepare('SELECT is_enabled FROM reminders WHERE id = ? AND user_id = ? LIMIT 1');
    $check->execute([$id, $userId]);
    if (!$check->fetch()) {
        json_response(['ok' => false, 'message' => 'That reminder could not be found.'], 404);
    }
}

json_response([
    'ok' => true,
    'enabled' => (bool) $enabled,
    'message' => $enabled ? 'Reminder turned on.' : 'Reminder turned off.',
]);
