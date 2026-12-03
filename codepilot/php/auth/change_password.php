<?php
require_once "header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Доступ запрещен"], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$userId = intval($_SESSION['user']['id']);
$oldPass = $data['oldPass'] ?? '';
$newPass = $data['newPass'] ?? '';

if (empty($oldPass) || empty($newPass)) {
    echo json_encode(["success" => false, "message" => "Заполните все поля"], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($newPass) < 6) {
    echo json_encode(["success" => false, "message" => "Новый пароль должен быть не менее 6 символов"], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$user || !password_verify($oldPass, $user['password'])) {
    echo json_encode(["success" => false, "message" => "Текущий пароль введен неверно"], JSON_UNESCAPED_UNICODE);
    exit;
}

$newHash = password_hash($newPass, PASSWORD_DEFAULT);

$update = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
mysqli_stmt_bind_param($update, "si", $newHash, $userId);

if (mysqli_stmt_execute($update)) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["success" => false, "message" => "Ошибка при сохранении в базу данных"], JSON_UNESCAPED_UNICODE);
}