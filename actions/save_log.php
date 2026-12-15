<?php
/**
 * Floora – create / update a daily log (AJAX).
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
$date = (string) post('date');
$today = today();

if (!valid_date_str($date)) {
    json_response(['ok' => false, 'message' => 'Please choose a valid date.'], 422);
}
if ($date > $today) {
    json_response(['ok' => false, 'message' => 'You can log a day once it arrives.'], 422);
}

/* Mood */
$moodId = (int) post('mood_id', 0);
$mood = null;
if ($moodId > 0) {
    $stmt = db()->prepare('SELECT id, name, icon FROM moods WHERE id = ? LIMIT 1');
    $stmt->execute([$moodId]);
    $mood = $stmt->fetch() ?: null;
}
$moodId = $mood ? (int) $mood['id'] : null;

/* Energy (1–5) and pain (0–5) */
$energyRaw = post('energy', '');
$energy = $energyRaw === '' || $energyRaw === null ? null : (int) $energyRaw;
if ($energy !== null) {
    $energy = (int) clamp_num($energy, 1, 5);
}

$painRaw = post('pain', '');
$pain = $painRaw === '' || $painRaw === null ? null : (int) $painRaw;
if ($pain !== null) {
    $pain = (int) clamp_num($pain, 0, 5);
}

/* Notes */
$notes = trim((string) post('notes', ''));
if (mb_strlen($notes) > 2000) {
    $notes = mb_substr($notes, 0, 2000);
}

/* Symptoms */
$rawSymptoms = post('symptoms', []);
$symptomIds = is_array($rawSymptoms)
    ? array_values(array_unique(array_filter(array_map('intval', $rawSymptoms), static fn ($id) => $id > 0)))
    : [];

if ($symptomIds) {
    $placeholders = implode(',', array_fill(0, count($symptomIds), '?'));
    $stmt = db()->prepare("SELECT id FROM symptoms WHERE id IN ({$placeholders})");
    $stmt->execute($symptomIds);
    $symptomIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
}

$hasContent = $moodId !== null || $energy !== null || $pain !== null || $notes !== '' || $symptomIds;

if (!$hasContent) {
    $stmt = db()->prepare('DELETE FROM daily_logs WHERE user_id = ? AND log_date = ?');
    $stmt->execute([$userId, $date]);
    json_response([
        'ok' => true,
        'message' => 'Daily log cleared.',
        'date' => $date,
        'mood_icon' => '',
        'mood_id' => null,
        'symptom_ids' => [],
        'energy' => null,
        'pain' => null,
        'notes' => '',
    ]);
}

$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO daily_logs (user_id, log_date, mood_id, energy_level, pain_level, notes)
         VALUES (?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE mood_id = VALUES(mood_id),
                                 energy_level = VALUES(energy_level),
                                 pain_level = VALUES(pain_level),
                                 notes = VALUES(notes)'
    );
    $stmt->execute([$userId, $date, $moodId, $energy, $pain, $notes !== '' ? $notes : null]);

    $stmt = $pdo->prepare('SELECT id FROM daily_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
    $stmt->execute([$userId, $date]);
    $logId = (int) $stmt->fetchColumn();

    $pdo->prepare('DELETE FROM daily_log_symptoms WHERE log_id = ?')->execute([$logId]);

    if ($symptomIds) {
        $insert = $pdo->prepare('INSERT INTO daily_log_symptoms (log_id, symptom_id) VALUES (?, ?)');
        foreach ($symptomIds as $symptomId) {
            $insert->execute([$logId, $symptomId]);
        }
    }

    $pdo->commit();
} catch (PDOException $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_response(['ok' => false, 'message' => 'Could not save your log. Please try again.'], 500);
}

json_response([
    'ok' => true,
    'message' => 'Daily log saved. Thank you for checking in.',
    'date' => $date,
    'mood_id' => $moodId,
    'mood_icon' => $mood['icon'] ?? '',
    'mood_name' => $mood['name'] ?? null,
    'symptom_ids' => $symptomIds,
    'energy' => $energy,
    'pain' => $pain,
    'notes' => $notes,
]);
