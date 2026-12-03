<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!extension_loaded('pdo_sqlite')) {
    echo json_encode(["success" => false, "message" => "Расширение pdo_sqlite не включено в PHP"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$taskId = intval($data['task_id'] ?? 0);
$userQuery = trim($data['query'] ?? '');
$mode = ($data['mode'] ?? 'run') === 'submit' ? 'submit' : 'run';

if ($taskId <= 0 || $userQuery === '') {
    echo json_encode(["success" => false, "message" => "Введите SQL-запрос"]);
    exit;
}

$stmt = mysqli_prepare($conn, "SELECT sql_schema, sql_seed FROM coding_tasks WHERE id = ? AND task_type = 'sql' AND is_active = 1");
mysqli_stmt_bind_param($stmt, "i", $taskId);
mysqli_stmt_execute($stmt);
$task = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$task) {
    echo json_encode(["success" => false, "message" => "SQL-задача не найдена"]);
    exit;
}

$stmtTc = mysqli_prepare($conn, "SELECT expected_output_json FROM coding_test_cases WHERE task_id = ? ORDER BY test_order ASC LIMIT 1");
mysqli_stmt_bind_param($stmtTc, "i", $taskId);
mysqli_stmt_execute($stmtTc);
$tc = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtTc));
$expectedRows = json_decode($tc['expected_output_json'] ?? '[]', true) ?: [];

function normalizeSqlRows(array $rows): array {
    $norm = [];
    foreach ($rows as $row) {
        $clean = [];
        foreach ($row as $k => $v) {
            $clean[mb_strtolower((string)$k)] = $v;
        }
        ksort($clean);
        $norm[] = $clean;
    }
    return $norm;
}

function sqlRowsMatch(array $actualRows, array $expectedRows): bool {
    if (count($actualRows) !== count($expectedRows)) return false;
    $aNorm = normalizeSqlRows($actualRows);
    $eNorm = normalizeSqlRows($expectedRows);

    for ($i = 0; $i < count($eNorm); $i++) {
        $aRow = $aNorm[$i];
        $eRow = $eNorm[$i];
        if (array_keys($aRow) !== array_keys($eRow)) return false;

        foreach ($eRow as $k => $eVal) {
            $aVal = $aRow[$k];
            if ($eVal === null && $aVal === null) continue;
            if ($eVal === null || $aVal === null) return false;
            if (is_numeric($eVal) && is_numeric($aVal)) {
                if (abs((float)$eVal - (float)$aVal) > 1e-5) return false;
            } else {
                if ((string)$aVal !== (string)$eVal) return false;
            }
        }
    }
    return true;
}

$t0 = microtime(true);
$status = 'Runtime Error';
$passed = false;
$userRows = [];
$columns = [];
$errorText = null;

try {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($task['sql_schema']);
    $pdo->exec($task['sql_seed']);

    $resStmt = $pdo->query($userQuery);
    if ($resStmt === false) {
        throw new Exception("Запрос не вернул результат");
    }

    $userRows = $resStmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($userRows)) {
        $columns = array_keys($userRows[0]);
    } else {
        $colCount = $resStmt->columnCount();
        for ($c = 0; $c < $colCount; $c++) {
            $meta = $resStmt->getColumnMeta($c);
            if ($meta && isset($meta['name'])) {
                $columns[] = $meta['name'];
            }
        }
    }

    $passed = sqlRowsMatch($userRows, $expectedRows);
    $status = $passed ? 'Accepted' : 'Wrong Answer';
} catch (Throwable $e) {
    $errorText = $e->getMessage();
    $status = 'Runtime Error';
}

$execMs = max(1, intval(round((microtime(true) - $t0) * 1000)));
$saved = false;
$submission = null;
$notice = null;

if ($mode === 'submit' && isset($_SESSION['user']['id'])) {
    $userId = intval($_SESSION['user']['id']);
    $lang = 'sql';

    $lastStmt = mysqli_prepare($conn, "SELECT code, language_code, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS sec_ago FROM coding_submissions WHERE user_id = ? AND task_id = ? ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($lastStmt, "ii", $userId, $taskId);
    mysqli_stmt_execute($lastStmt);
    $lastSub = mysqli_fetch_assoc(mysqli_stmt_get_result($lastStmt));

    if ($lastSub && intval($lastSub['sec_ago']) < 3) {
        $notice = "Слишком часто! Подождите 3 секунды перед новой отправкой.";
    } elseif ($lastSub && $lastSub['language_code'] === $lang && trim($lastSub['code']) === trim($userQuery)) {
        $notice = "Точно такой же запрос уже сохранён в последней отправке.";
    } else {
        $passedCount = $passed ? 1 : 0;
        $totalTests = 1;
        $ins = mysqli_prepare($conn, "INSERT INTO coding_submissions (user_id, task_id, language_code, code, status, passed_tests, total_tests, execution_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($ins, "iisssiii", $userId, $taskId, $lang, $userQuery, $status, $passedCount, $totalTests, $execMs);
        if (mysqli_stmt_execute($ins)) {
            $saved = true;
            $submission = [
                'id' => mysqli_insert_id($conn),
                'language_code' => $lang,
                'status' => $status,
                'passed_tests' => $passedCount,
                'total_tests' => $totalTests,
                'execution_ms' => $execMs,
                'code' => $userQuery,
                'created_at' => date('d.m.Y H:i')
            ];
        }
    }
}

echo json_encode([
    "success" => true,
    "status" => $status,
    "passed" => $passed,
    "columns" => $columns,
    "rows" => array_slice($userRows, 0, 50),
    "expected_rows" => $expectedRows,
    "error" => $errorText,
    "execution_ms" => $execMs,
    "saved" => $saved,
    "submission" => $submission,
    "notice" => $notice
], JSON_UNESCAPED_UNICODE);