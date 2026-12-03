<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(["success" => false, "guest" => true]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = intval($_SESSION['user']['id']);
$reviewId = intval($data['review_id'] ?? 0);
$mistakes = max(0, intval($data['mistakes_count'] ?? 0));
$accuracy = max(0, min(100, intval($data['accuracy'] ?? 100)));

if ($reviewId <= 0) {
    echo json_encode(["success" => false, "message" => "Некорректный ID"]);
    exit;
}

$chk = mysqli_prepare($conn, "SELECT id FROM review_tasks WHERE id = ? AND is_active = 1");
mysqli_stmt_bind_param($chk, "i", $reviewId);
mysqli_stmt_execute($chk);
if (mysqli_num_rows(mysqli_stmt_get_result($chk)) === 0) {
    echo json_encode(["success" => false, "message" => "Кейс не найден"]);
    exit;
}

$sql = "INSERT INTO review_progress (user_id, review_id, mistakes_count, accuracy)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            mistakes_count = LEAST(mistakes_count, VALUES(mistakes_count)),
            accuracy = GREATEST(accuracy, VALUES(accuracy)),
            completed_at = CURRENT_TIMESTAMP";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iiii", $userId, $reviewId, $mistakes, $accuracy);

if (mysqli_stmt_execute($stmt)) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Ошибка сохранения"]);
}