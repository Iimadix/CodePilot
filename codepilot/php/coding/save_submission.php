<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(["success" => false, "guest" => true, "message" => "Войдите в аккаунт, чтобы сохранить решение"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = intval($_SESSION['user']['id']);
$taskId = intval($data['task_id'] ?? 0);
$lang = trim($data['language_code'] ?? '');
$code = (string)($data['code'] ?? '');
$status = trim($data['status'] ?? '');
$passedTests = intval($data['passed_tests'] ?? 0);
$totalTests = intval($data['total_tests'] ?? 0);
$execMs = max(0, intval($data['execution_ms'] ?? 0));

$allowedLangs = ['python', 'js', 'sql', 'web'];
$allowedStatuses = ['Accepted', 'Wrong Answer', 'Runtime Error', 'Time Limit'];

if ($taskId <= 0 || !in_array($lang, $allowedLangs, true) || !in_array($status, $allowedStatuses, true)) {
    echo json_encode(["success" => false, "message" => "Некорректные данные посылки"], JSON_UNESCAPED_UNICODE);
    exit;
}

$chk = mysqli_prepare($conn, "SELECT id FROM coding_tasks WHERE id = ?");
mysqli_stmt_bind_param($chk, "i", $taskId);
mysqli_stmt_execute($chk);
if (mysqli_num_rows(mysqli_stmt_get_result($chk)) === 0) {
    echo json_encode(["success" => false, "message" => "Задача не найдена"], JSON_UNESCAPED_UNICODE);
    exit;
}

$lastStmt = mysqli_prepare($conn, "SELECT code, language_code, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS sec_ago FROM coding_submissions WHERE user_id = ? AND task_id = ? ORDER BY id DESC LIMIT 1");
mysqli_stmt_bind_param($lastStmt, "ii", $userId, $taskId);
mysqli_stmt_execute($lastStmt);
$lastSub = mysqli_fetch_assoc(mysqli_stmt_get_result($lastStmt));

if ($lastSub) {
    if (intval($lastSub['sec_ago']) < 3) {
        echo json_encode(["success" => false, "notice" => "Слишком часто! Подождите 3 секунды перед новой отправкой."], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($lastSub['language_code'] === $lang && trim($lastSub['code']) === trim($code)) {
        echo json_encode(["success" => false, "notice" => "Точно такой же код уже сохранён в последней отправке."], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

$ins = mysqli_prepare($conn, "INSERT INTO coding_submissions (user_id, task_id, language_code, code, status, passed_tests, total_tests, execution_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
mysqli_stmt_bind_param($ins, "iisssiii", $userId, $taskId, $lang, $code, $status, $passedTests, $totalTests, $execMs);

if (mysqli_stmt_execute($ins)) {
    echo json_encode([
        "success" => true,
        "submission" => [
            "id" => mysqli_insert_id($conn),
            "language_code" => $lang,
            "status" => $status,
            "passed_tests" => $passedTests,
            "total_tests" => $totalTests,
            "execution_ms" => $execMs,
            "code" => $code,
            "created_at" => date('d.m.Y H:i')
        ]
    ], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode(["success" => false, "message" => "Ошибка сохранения в БД"], JSON_UNESCAPED_UNICODE);
}