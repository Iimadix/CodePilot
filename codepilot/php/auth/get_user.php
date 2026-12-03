<?php
require_once "header_helper.php";
require_once "../config/connect.php";
require_once "profile_stats_helper.php";

$sessionUserId = intval($_SESSION['user']['id'] ?? 0);
session_write_close();

$login = $_GET['login'] ?? '';

$query = "SELECT id, login, nickname, email, image_id, country, city, bio, level, tech_stack,
          (SELECT COUNT(*) FROM interviews WHERE user_id = users.id AND status = 'completed') as interview_count,
          (SELECT AVG(score) FROM interviews WHERE user_id = users.id AND status = 'completed') as avg_score,
          (SELECT MAX(score) FROM interviews WHERE user_id = users.id AND status = 'completed') as max_score,
          (SELECT SUM(correct_answers) FROM interviews WHERE user_id = users.id AND status = 'completed') as total_correct,
          (SELECT l.title FROM interviews i JOIN languages l ON i.language_id = l.id WHERE i.user_id = users.id GROUP BY i.language_id ORDER BY COUNT(*) DESC LIMIT 1) as fav_lang
          FROM users WHERE login = ?";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "s", $login);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if ($user) {
    $extraStats = getUserFullProfileStats($conn, intval($user['id']));
    $user = array_merge($user, $extraStats);
    echo json_encode([
        "success" => true,
        "user" => $user,
        "is_mine" => ($sessionUserId > 0 && $sessionUserId == $user['id'])
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(["success" => false]);
}