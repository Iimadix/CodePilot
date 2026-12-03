<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "php/config/connect.php";

$userId = $_SESSION['user']['id'] ?? null;

if (!$userId) { 
    header("Location: auth.php"); 
    exit; 
}
$userId = intval($userId);

$routeId = intval($_GET['r'] ?? 0);
$langId = intval($_GET['l'] ?? 0);
$levelId = intval($_GET['lv'] ?? 0);

$limitQuery = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM interviews WHERE user_id = ?");
mysqli_stmt_bind_param($limitQuery, "i", $userId);
mysqli_stmt_execute($limitQuery);
$limitResult = mysqli_stmt_get_result($limitQuery);
$countData = mysqli_fetch_assoc($limitResult);

if ($countData['total'] >= 10) {
    header("Location: interview.php?error=limit");
    exit;
}

// 1. Сначала гарантированно выбираем 1 случайный вопрос с мультивыбором
$multiQuery = "SELECT id, question FROM questions 
               WHERE route_id = ? AND language_id = ? AND experience_level_id = ? AND is_active = 1 AND multiple_answers = 1
               ORDER BY RAND() LIMIT 1";
$stmtMulti = mysqli_prepare($conn, $multiQuery);
mysqli_stmt_bind_param($stmtMulti, "iii", $routeId, $langId, $levelId);
mysqli_stmt_execute($stmtMulti);
$multiQuestions = mysqli_fetch_all(mysqli_stmt_get_result($stmtMulti), MYSQLI_ASSOC);

$questions = $multiQuestions;
$excludeId = !empty($multiQuestions) ? intval($multiQuestions[0]['id']) : 0;
$needMore = 10 - count($questions);

// 2. Добираем остальные случайные вопросы (до 10 всего)
$restQuery = "SELECT id, question FROM questions 
              WHERE route_id = ? AND language_id = ? AND experience_level_id = ? AND is_active = 1 AND id != ?
              ORDER BY RAND() LIMIT ?";
$stmtRest = mysqli_prepare($conn, $restQuery);
mysqli_stmt_bind_param($stmtRest, "iiiii", $routeId, $langId, $levelId, $excludeId, $needMore);
mysqli_stmt_execute($stmtRest);
$restQuestions = mysqli_fetch_all(mysqli_stmt_get_result($stmtRest), MYSQLI_ASSOC);

$questions = array_merge($questions, $restQuestions);

if (count($questions) < 1) {
    header("Location: interview.php?error=empty");
    exit;
}

shuffle($questions);

$totalQuestions = count($questions);
$createInterview = mysqli_prepare($conn, "INSERT INTO interviews (user_id, route_id, language_id, experience_level_id, total_questions) VALUES (?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($createInterview, "iiiii", $userId, $routeId, $langId, $levelId, $totalQuestions);
mysqli_stmt_execute($createInterview);
$interviewId = mysqli_insert_id($conn);

$order = 1;
foreach ($questions as $q) {
    $stmtAnswers = mysqli_prepare($conn, "SELECT id, answer, is_correct FROM question_answers WHERE question_id = ?");
    mysqli_stmt_bind_param($stmtAnswers, "i", $q['id']);
    mysqli_stmt_execute($stmtAnswers);
    $ansRes = mysqli_stmt_get_result($stmtAnswers);
    $answers = mysqli_fetch_all($ansRes, MYSQLI_ASSOC);

    $snapshot = json_encode([
        'question_text' => $q['question'],
        'answers' => $answers 
    ], JSON_UNESCAPED_UNICODE);

    $insQ = mysqli_prepare($conn, "INSERT INTO interview_questions (interview_id, question_id, question_order, question_snapshot) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($insQ, "iiis", $interviewId, $q['id'], $order, $snapshot);
    mysqli_stmt_execute($insQ);
    
    $order++;
}

header("Location: take_interview.php?id=" . $interviewId);
exit;