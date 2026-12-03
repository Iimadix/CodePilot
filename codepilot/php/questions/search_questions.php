<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

$userId = intval($_SESSION['user']['id'] ?? 0);
session_write_close();

$q = trim($_GET['q'] ?? '');
$bookmarksOnly = ($_GET['bookmarks'] ?? '') === '1';

if ($bookmarksOnly) {
    if ($userId <= 0) {
        echo json_encode(["success" => false, "guest" => true, "message" => "Войдите в аккаунт, чтобы просматривать закладки"], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $sql = "SELECT q.id, q.question, q.explanation, q.difficulty, l.title AS lang_title, l.code AS lang_code,
                   t.title AS topic_title, 1 AS is_saved
            FROM saved_questions sq
            JOIN questions q ON sq.question_id = q.id
            JOIN languages l ON q.language_id = l.id
            LEFT JOIN topics t ON q.topic_id = t.id
            WHERE sq.user_id = ? AND q.is_active = 1
            ORDER BY sq.created_at DESC
            LIMIT 50";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
} else {
    if (mb_strlen($q) < 2) {
        echo json_encode(["success" => true, "items" => []]);
        exit;
    }
    $like = '%' . $q . '%';
    $sql = "SELECT q.id, q.question, q.explanation, q.difficulty, l.title AS lang_title, l.code AS lang_code,
                   t.title AS topic_title,
                   CASE WHEN sq.id IS NOT NULL THEN 1 ELSE 0 END AS is_saved
            FROM questions q
            JOIN languages l ON q.language_id = l.id
            LEFT JOIN topics t ON q.topic_id = t.id
            LEFT JOIN saved_questions sq ON sq.question_id = q.id AND sq.user_id = ?
            WHERE q.is_active = 1 AND (q.question LIKE ? OR q.explanation LIKE ?)
            ORDER BY q.id ASC
            LIMIT 25";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "iss", $userId, $like, $like);
}

mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$items = [];
foreach ($rows as $r) {
    $tName = $r['topic_title'] ?: 'Разное';
    $items[] = [
        'id' => (int)$r['id'],
        'question' => $r['question'],
        'explanation' => $r['explanation'],
        'difficulty' => (int)$r['difficulty'],
        'lang_title' => $r['lang_title'],
        'lang_code' => $r['lang_code'],
        'topic_title' => $tName,
        'topic_hash' => md5($tName),
        'is_saved' => (int)$r['is_saved'] === 1
    ];
}

echo json_encode(["success" => true, "items" => $items], JSON_UNESCAPED_UNICODE);