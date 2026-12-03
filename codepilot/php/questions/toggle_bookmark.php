<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    session_write_close();
    echo json_encode(["success" => false, "guest" => true, "message" => "Войдите в аккаунт, чтобы сохранять вопросы в закладки"], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = intval($_SESSION['user']['id']);
session_write_close();

$data = json_decode(file_get_contents("php://input"), true);
$questionId = intval($data['question_id'] ?? 0);

if ($questionId <= 0) {
    echo json_encode(["success" => false, "message" => "Некорректный ID вопроса"], JSON_UNESCAPED_UNICODE);
    exit;
}

$chkQ = mysqli_prepare($conn, "SELECT id FROM questions WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($chkQ, "i", $questionId);
mysqli_stmt_execute($chkQ);
if (mysqli_num_rows(mysqli_stmt_get_result($chkQ)) === 0) {
    echo json_encode(["success" => false, "message" => "Вопрос не найден"], JSON_UNESCAPED_UNICODE);
    exit;
}

$chk = mysqli_prepare($conn, "SELECT id FROM saved_questions WHERE user_id = ? AND question_id = ?");
mysqli_stmt_bind_param($chk, "ii", $userId, $questionId);
mysqli_stmt_execute($chk);
$exists = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));

if ($exists) {
    $del = mysqli_prepare($conn, "DELETE FROM saved_questions WHERE user_id = ? AND question_id = ?");
    mysqli_stmt_bind_param($del, "ii", $userId, $questionId);
    mysqli_stmt_execute($del);
    $saved = false;
} else {
    $ins = mysqli_prepare($conn, "INSERT INTO saved_questions (user_id, question_id) VALUES (?, ?)");
    mysqli_stmt_bind_param($ins, "ii", $userId, $questionId);
    mysqli_stmt_execute($ins);
    $saved = true;
}

$cntStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM saved_questions WHERE user_id = ?");
mysqli_stmt_bind_param($cntStmt, "i", $userId);
mysqli_stmt_execute($cntStmt);
$totalBookmarks = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($cntStmt))['cnt'] ?? 0);

echo json_encode(["success" => true, "saved" => $saved, "total" => $totalBookmarks], JSON_UNESCAPED_UNICODE);