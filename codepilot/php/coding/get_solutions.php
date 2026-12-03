<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    session_write_close();
    echo json_encode(["success" => false, "locked" => true, "message" => "Войдите в аккаунт и решите задачу, чтобы открыть решения других пользователей."], JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = intval($_SESSION['user']['id']);
session_write_close();

$taskId = intval($_GET['task_id'] ?? 0);
if ($taskId <= 0) {
    echo json_encode(["success" => false, "message" => "Некорректная задача"], JSON_UNESCAPED_UNICODE);
    exit;
}

// Проверяем на сервере, решил ли текущий пользователь эту задачу
$chk = mysqli_prepare($conn, "SELECT 1 FROM coding_submissions WHERE user_id = ? AND task_id = ? AND status = 'Accepted' LIMIT 1");
mysqli_stmt_bind_param($chk, "ii", $userId, $taskId);
mysqli_stmt_execute($chk);
if (mysqli_num_rows(mysqli_stmt_get_result($chk)) === 0) {
    echo json_encode(["success" => false, "locked" => true, "message" => "Решения других пользователей откроются после того, как вы сами успешно решите эту задачу (Accepted)."], JSON_UNESCAPED_UNICODE);
    exit;
}

// Берём по одному последнему Accepted-решению на каждого (user_id, language_code)
$sql = "SELECT cs.id, cs.user_id, cs.language_code, cs.code, cs.execution_ms, cs.created_at,
               u.login, u.nickname, u.image_id, u.level
        FROM coding_submissions cs
        JOIN users u ON cs.user_id = u.id
        WHERE cs.id IN (
            SELECT MAX(id)
            FROM coding_submissions
            WHERE task_id = ? AND status = 'Accepted'
            GROUP BY user_id, language_code
        )
        ORDER BY (cs.user_id = ?) ASC, cs.execution_ms ASC, cs.id DESC
        LIMIT 30";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $taskId, $userId);
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$solutions = [];
foreach ($rows as $r) {
    $solutions[] = [
        'id' => (int)$r['id'],
        'is_mine' => ((int)$r['user_id'] === $userId),
        'login' => $r['login'],
        'display_name' => !empty($r['nickname']) ? $r['nickname'] : $r['login'],
        'image_id' => (int)$r['image_id'],
        'level' => $r['level'] ?: 'Стажер',
        'language_code' => $r['language_code'],
        'code' => $r['code'],
        'execution_ms' => (int)$r['execution_ms'],
        'created_at' => date('d.m.Y H:i', strtotime($r['created_at']))
    ];
}

echo json_encode(["success" => true, "solutions" => $solutions], JSON_UNESCAPED_UNICODE);