<?php
require_once "header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Авторизация обязательна"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$interviewId = intval($data['interview_id'] ?? 0);
$order = intval($data['order'] ?? 0);
$answerIds = $data['answer_ids'] ?? [];
$userId = intval($_SESSION['user']['id']);

if (!is_array($answerIds) || empty($answerIds)) {
    echo json_encode(["success" => false, "message" => "Выберите ответ"]);
    exit;
}

$checkOwner = mysqli_prepare($conn, "SELECT status FROM interviews WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($checkOwner, "ii", $interviewId, $userId);
mysqli_stmt_execute($checkOwner);
$interviewRow = mysqli_fetch_assoc(mysqli_stmt_get_result($checkOwner));

if (!$interviewRow) {
    echo json_encode(["success" => false, "message" => "Доступ запрещен"]);
    exit;
}

if ($interviewRow['status'] === 'completed') {
    echo json_encode(["success" => false, "message" => "Собеседование уже завершено"]);
    exit;
}

$qQuery = "SELECT question_id FROM interview_questions WHERE interview_id = ? AND question_order = ?";
$stmtQ = mysqli_prepare($conn, $qQuery);
mysqli_stmt_bind_param($stmtQ, "ii", $interviewId, $order);
mysqli_stmt_execute($stmtQ);
$qResult = mysqli_stmt_get_result($stmtQ);
$qRow = mysqli_fetch_assoc($qResult);

if (!$qRow) {
    echo json_encode(["success" => false, "message" => "Вопрос не найден"]);
    exit;
}

$questionId = intval($qRow['question_id']);

$del = mysqli_prepare($conn, "DELETE FROM interview_answers WHERE interview_id = ? AND question_id = ?");
mysqli_stmt_bind_param($del, "ii", $interviewId, $questionId);
mysqli_stmt_execute($del);

$uniqueAnswerIds = array_unique(array_map('intval', $answerIds));

foreach ($uniqueAnswerIds as $ansId) {
    $check = mysqli_prepare($conn, "SELECT is_correct FROM question_answers WHERE id = ? AND question_id = ?");
    mysqli_stmt_bind_param($check, "ii", $ansId, $questionId);
    mysqli_stmt_execute($check);
    $ansRow = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

    if ($ansRow) {
        $isCorrect = intval($ansRow['is_correct']);
        $ins = mysqli_prepare($conn, "INSERT INTO interview_answers (interview_id, question_id, answer_id, is_correct) VALUES (?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "iiii", $interviewId, $questionId, $ansId, $isCorrect);
        mysqli_stmt_execute($ins);
    }
}

$upd = mysqli_prepare($conn, "UPDATE interviews SET current_question_index = ? WHERE id = ?");
mysqli_stmt_bind_param($upd, "ii", $order, $interviewId);
mysqli_stmt_execute($upd);

echo json_encode(["success" => true]);