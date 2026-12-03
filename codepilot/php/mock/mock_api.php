<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";
require_once "mock_helper.php";

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Авторизация обязательна"], JSON_UNESCAPED_UNICODE);
    exit;
}

ensureMockTable($conn);

$userId = intval($_SESSION['user']['id']);
session_write_close();

$data = json_decode(file_get_contents("php://input"), true) ?: [];
$action = $data['action'] ?? '';
$mockId = intval($data['mock_id'] ?? 0);

if ($mockId <= 0) {
    echo json_encode(["success" => false, "message" => "Некорректный ID собеседования"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT * FROM mock_interviews WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, "ii", $mockId, $userId);
mysqli_stmt_execute($stmt);
$mock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$mock) {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Собеседование не найдено"], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'delete_mock') {
    $del = mysqli_prepare($conn, "DELETE FROM mock_interviews WHERE id = ? AND user_id = ?");
    mysqli_stmt_bind_param($del, "ii", $mockId, $userId);
    mysqli_stmt_execute($del);
    echo json_encode(["success" => true]);
    exit;
}

if ($action === 'submit_theory') {
    $userAnswers = $data['answers'] ?? [];
    $durationSec = max(intval($mock['duration_sec']), intval($data['duration_sec'] ?? 0));
    $questions = json_decode($mock['theory_questions_json'], true) ?: [];

    $correctCount = 0;
    $cleanAnswers = [];
    foreach ($questions as $q) {
        $qid = (string)$q['id'];
        $picked = array_values(array_unique(array_map('intval', $userAnswers[$qid] ?? [])));
        sort($picked);
        $cleanAnswers[$qid] = $picked;

        $corr = array_map('intval', $q['correct_ids'] ?? []);
        sort($corr);
        if (!empty($corr) && $picked === $corr) {
            $correctCount++;
        }
    }

    $ansJson = json_encode($cleanAnswers, JSON_UNESCAPED_UNICODE);
    $nextStage = !empty($mock['coding_task_id']) ? 2 : (!empty($mock['review_task_id']) ? 3 : 4);

    if ($nextStage === 4) {
        $mock['theory_correct'] = $correctCount;
        $score = calculateMockTotalScore($mock);
        $upd = mysqli_prepare($conn, "UPDATE mock_interviews SET theory_answers_json = ?, theory_correct = ?, current_stage = 4, total_score = ?, status = 'completed', duration_sec = ?, completed_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($upd, "siiii", $ansJson, $correctCount, $score, $durationSec, $mockId);
        mysqli_stmt_execute($upd);
    } else {
        $upd = mysqli_prepare($conn, "UPDATE mock_interviews SET theory_answers_json = ?, theory_correct = ?, current_stage = ?, duration_sec = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd, "siiii", $ansJson, $correctCount, $nextStage, $durationSec, $mockId);
        mysqli_stmt_execute($upd);
    }

    echo json_encode(["success" => true, "next_stage" => $nextStage]);
    exit;
}

if ($action === 'submit_coding') {
    $lang = trim($data['language_code'] ?? ($mock['coding_lang'] ?? 'python'));
    $code = (string)($data['code'] ?? '');
    $cStatus = trim($data['status'] ?? 'Wrong Answer');
    $passed = max(0, intval($data['passed_tests'] ?? 0));
    $total = max(0, intval($data['total_tests'] ?? 0));
    $durationSec = max(intval($mock['duration_sec']), intval($data['duration_sec'] ?? 0));

    $allowedStatuses = ['Accepted', 'Wrong Answer', 'Runtime Error', 'Time Limit', 'Skipped'];
    if (!in_array($cStatus, $allowedStatuses, true)) $cStatus = 'Wrong Answer';

    $maxAttempts = 5;
    $currentAttempts = intval($mock['coding_attempts'] ?? 0);
    $isSkipped = ($cStatus === 'Skipped');
    $isAccepted = ($cStatus === 'Accepted');

    if (!$isSkipped) {
        $currentAttempts++;
    }

    $shouldAdvance = ($isAccepted || $isSkipped || $currentAttempts >= $maxAttempts);
    $nextStage = $shouldAdvance ? (!empty($mock['review_task_id']) ? 3 : 4) : 2;

    if ($nextStage === 4) {
        $mock['coding_status'] = $cStatus;
        $mock['coding_passed'] = $passed;
        $mock['coding_total'] = $total;
        $score = calculateMockTotalScore($mock);
        $upd = mysqli_prepare($conn, "UPDATE mock_interviews SET coding_lang = ?, coding_code = ?, coding_status = ?, coding_passed = ?, coding_total = ?, coding_attempts = ?, current_stage = 4, total_score = ?, status = 'completed', duration_sec = ?, completed_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($upd, "sssiiiiii", $lang, $code, $cStatus, $passed, $total, $currentAttempts, $score, $durationSec, $mockId);
        mysqli_stmt_execute($upd);
    } else {
        $upd = mysqli_prepare($conn, "UPDATE mock_interviews SET coding_lang = ?, coding_code = ?, coding_status = ?, coding_passed = ?, coding_total = ?, coding_attempts = ?, current_stage = ?, duration_sec = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd, "sssiiiiii", $lang, $code, $cStatus, $passed, $total, $currentAttempts, $nextStage, $durationSec, $mockId);
        mysqli_stmt_execute($upd);
    }

    echo json_encode([
        "success" => true,
        "advance" => $shouldAdvance,
        "next_stage" => $nextStage,
        "attempts_used" => $currentAttempts,
        "attempts_left" => max(0, $maxAttempts - $currentAttempts)
    ]);
    exit;
}

if ($action === 'submit_review') {
    $skipped = !empty($data['skipped']);
    $accuracy = $skipped ? null : max(0, min(100, intval($data['accuracy'] ?? 100)));
    $mistakes = max(0, intval($data['mistakes_count'] ?? 0));
    $durationSec = max(intval($mock['duration_sec']), intval($data['duration_sec'] ?? 0));

    $mock['review_accuracy'] = $accuracy;
    $score = calculateMockTotalScore($mock);

    $upd = mysqli_prepare($conn, "UPDATE mock_interviews SET review_accuracy = ?, review_mistakes = ?, current_stage = 4, total_score = ?, status = 'completed', duration_sec = ?, completed_at = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($upd, "iiiii", $accuracy, $mistakes, $score, $durationSec, $mockId);
    mysqli_stmt_execute($upd);

    echo json_encode(["success" => true, "total_score" => $score]);
    exit;
}

echo json_encode(["success" => false, "message" => "Неизвестное действие"], JSON_UNESCAPED_UNICODE);