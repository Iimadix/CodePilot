<?php
require_once "../auth/header_helper.php";
require_once "../config/connect.php";

if (!isset($_SESSION['user']['id'])) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Авторизация обязательна"], JSON_UNESCAPED_UNICODE);
    exit;
}

$adminId = intval($_SESSION['user']['id']);
session_write_close();

$stmtRole = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmtRole, "i", $adminId);
mysqli_stmt_execute($stmtRole);
$roleRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRole));

if (!$roleRow || $roleRow['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "message" => "Нет прав администратора"], JSON_UNESCAPED_UNICODE);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true) ?: [];
$action = $data['action'] ?? ($_GET['action'] ?? '');

function jsonOut($arr) {
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

// ==========================================
// ДЕТАЛИ ДЛЯ МОДАЛОК РЕДАКТИРОВАНИЯ (GET)
// ==========================================
if ($action === 'get_question_detail') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT id, question, explanation, language_id, topic_id, experience_level_id, difficulty FROM questions WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $q = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$q) jsonOut(["success" => false, "message" => "Вопрос не найден"]);

    $stmtA = mysqli_prepare($conn, "SELECT id, answer, is_correct FROM question_answers WHERE question_id = ? ORDER BY id ASC");
    mysqli_stmt_bind_param($stmtA, "i", $id);
    mysqli_stmt_execute($stmtA);
    $q['answers'] = mysqli_fetch_all(mysqli_stmt_get_result($stmtA), MYSQLI_ASSOC);
    jsonOut(["success" => true, "item" => $q]);
}

if ($action === 'get_coding_detail') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT * FROM coding_tasks WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $task = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$task) jsonOut(["success" => false, "message" => "Задача не найдена"]);

    $stmtT = mysqli_prepare($conn, "SELECT language_code, function_name, starter_code FROM coding_task_templates WHERE task_id = ? AND language_code IN ('python','js','sql','web')");
    mysqli_stmt_bind_param($stmtT, "i", $id);
    mysqli_stmt_execute($stmtT);
    $tpls = [];
    foreach (mysqli_fetch_all(mysqli_stmt_get_result($stmtT), MYSQLI_ASSOC) as $row) {
        $tpls[$row['language_code']] = $row;
    }

    $stmtTc = mysqli_prepare($conn, "SELECT input_json, expected_output_json, is_sample, test_order FROM coding_test_cases WHERE task_id = ? ORDER BY test_order ASC");
    mysqli_stmt_bind_param($stmtTc, "i", $id);
    mysqli_stmt_execute($stmtTc);
    $tcs = mysqli_fetch_all(mysqli_stmt_get_result($stmtTc), MYSQLI_ASSOC);

    $task['templates'] = $tpls;
    $task['test_cases'] = $tcs;
    jsonOut(["success" => true, "item" => $task]);
}

if ($action === 'get_review_detail') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "SELECT * FROM review_tasks WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $rv = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$rv) jsonOut(["success" => false, "message" => "Кейс не найден"]);
    $rv['issues'] = json_decode($rv['issues_json'], true) ?: [];
    jsonOut(["success" => true, "item" => $rv]);
}

// ==========================================
// ВОПРОСЫ (ADD / EDIT / TOGGLE / DELETE)
// ==========================================
if ($action === 'add_question' || $action === 'edit_question') {
    $id = intval($data['id'] ?? 0);
    $langId = intval($data['language_id'] ?? 0);
    $topicId = intval($data['topic_id'] ?? 0);
    $expId = intval($data['experience_level_id'] ?? 2);
    $diff = intval($data['difficulty'] ?? 2);
    $question = trim($data['question'] ?? '');
    $explanation = trim($data['explanation'] ?? '');
    $answers = $data['answers'] ?? [];

    if ($langId <= 0 || $question === '' || $explanation === '') {
        jsonOut(["success" => false, "message" => "Заполните язык, текст вопроса и разбор"]);
    }

    $cleanAnswers = [];
    if ($action === 'add_question') {
        $correctIdx = array_map('intval', $data['correct_indexes'] ?? []);
        foreach ($answers as $idx => $txt) {
            $t = trim($txt);
            if ($t !== '') {
                $cleanAnswers[] = ['id' => 0, 'text' => $t, 'is_correct' => in_array((int)$idx, $correctIdx, true) ? 1 : 0];
            }
        }
    } else {
        foreach ($answers as $row) {
            $t = trim($row['text'] ?? '');
            if ($t !== '') {
                $cleanAnswers[] = [
                    'id' => intval($row['id'] ?? 0),
                    'text' => $t,
                    'is_correct' => !empty($row['is_correct']) ? 1 : 0
                ];
            }
        }
    }

    $correctCount = count(array_filter($cleanAnswers, fn($a) => $a['is_correct'] === 1));
    if (count($cleanAnswers) < 2 || $correctCount < 1) {
        jsonOut(["success" => false, "message" => "Нужно минимум 2 варианта ответа и хотя бы 1 правильный"]);
    }

    $stmtL = mysqli_prepare($conn, "SELECT route_id FROM languages WHERE id = ?");
    mysqli_stmt_bind_param($stmtL, "i", $langId);
    mysqli_stmt_execute($stmtL);
    $langRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));
    if (!$langRow) jsonOut(["success" => false, "message" => "Язык не найден"]);

    $routeId = intval($langRow['route_id']);
    $topicVal = $topicId > 0 ? $topicId : null;
    $multiple = $correctCount > 1 ? 1 : 0;

    mysqli_begin_transaction($conn);
    try {
        if ($action === 'add_question') {
            $insQ = mysqli_prepare($conn, "INSERT INTO questions (question, explanation, route_id, language_id, topic_id, experience_level_id, difficulty, multiple_answers, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            mysqli_stmt_bind_param($insQ, "ssiiiiii", $question, $explanation, $routeId, $langId, $topicVal, $expId, $diff, $multiple);
            mysqli_stmt_execute($insQ);
            $qId = mysqli_insert_id($conn);

            $insA = mysqli_prepare($conn, "INSERT INTO question_answers (question_id, answer, is_correct) VALUES (?, ?, ?)");
            foreach ($cleanAnswers as $a) {
                mysqli_stmt_bind_param($insA, "isi", $qId, $a['text'], $a['is_correct']);
                mysqli_stmt_execute($insA);
            }
            mysqli_commit($conn);
            jsonOut(["success" => true, "id" => $qId]);
        } else {
            if ($id <= 0) throw new Exception("Некорректный ID вопроса");
            $updQ = mysqli_prepare($conn, "UPDATE questions SET question = ?, explanation = ?, route_id = ?, language_id = ?, topic_id = ?, experience_level_id = ?, difficulty = ?, multiple_answers = ? WHERE id = ?");
            mysqli_stmt_bind_param($updQ, "ssiiiiiii", $question, $explanation, $routeId, $langId, $topicVal, $expId, $diff, $multiple, $id);
            mysqli_stmt_execute($updQ);

            $keepIds = [];
            $updA = mysqli_prepare($conn, "UPDATE question_answers SET answer = ?, is_correct = ? WHERE id = ? AND question_id = ?");
            $insA = mysqli_prepare($conn, "INSERT INTO question_answers (question_id, answer, is_correct) VALUES (?, ?, ?)");
            foreach ($cleanAnswers as $a) {
                if ($a['id'] > 0) {
                    mysqli_stmt_bind_param($updA, "siii", $a['text'], $a['is_correct'], $a['id'], $id);
                    mysqli_stmt_execute($updA);
                    $keepIds[] = $a['id'];
                } else {
                    mysqli_stmt_bind_param($insA, "isi", $id, $a['text'], $a['is_correct']);
                    mysqli_stmt_execute($insA);
                    $keepIds[] = mysqli_insert_id($conn);
                }
            }
            if (!empty($keepIds)) {
                $idList = implode(',', array_map('intval', $keepIds));
                mysqli_query($conn, "DELETE FROM question_answers WHERE question_id = $id AND id NOT IN ($idList)");
            }
            mysqli_commit($conn);
            jsonOut(["success" => true]);
        }
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        jsonOut(["success" => false, "message" => "Ошибка БД: " . $e->getMessage()]);
    }
}

if ($action === 'toggle_question') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE questions SET is_active = 1 - is_active WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

if ($action === 'delete_question') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM questions WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

// ==========================================
// КОДИНГ (ADD / EDIT / TOGGLE / DELETE)
// ==========================================
if ($action === 'add_coding_task') {
    $title = trim($data['title'] ?? '');
    $taskType = $data['task_type'] === 'sql' ? 'sql' : 'algorithm';
    $diff = in_array($data['difficulty'] ?? '', ['Easy', 'Medium', 'Hard'], true) ? $data['difficulty'] : 'Easy';
    $category = trim($data['category'] ?? 'Общее');
    $desc = trim($data['description'] ?? '');
    $constraints = trim($data['constraints_text'] ?? '');
    $hint = trim($data['hint'] ?? '');
    $hintsJson = $hint !== '' ? json_encode([$hint], JSON_UNESCAPED_UNICODE) : null;

    if ($title === '' || $desc === '') {
        jsonOut(["success" => false, "message" => "Укажите название и описание задачи"]);
    }

    $slug = 'custom-' . time() . '-' . rand(100, 999);

    mysqli_begin_transaction($conn);
    try {
        if ($taskType === 'algorithm') {
            $fnPy = trim($data['fn_python'] ?? 'solve');
            $fnJs = trim($data['fn_js'] ?? 'solve');
            $starterPy = trim($data['starter_python'] ?? "def {$fnPy}(x):\n    pass\n");
            $starterJs = trim($data['starter_js'] ?? "function {$fnJs}(x) {\n    \n}\n");
            $testIn = trim($data['test_input'] ?? '[]');
            $testOut = trim($data['test_output'] ?? 'null');

            if (json_decode($testIn, true) === null && $testIn !== 'null') {
                throw new Exception("Входные данные теста должны быть валидным JSON-массивом");
            }
            json_decode($testOut);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Ожидаемый вывод теста должен быть валидным JSON");
            }

            $examplesJson = json_encode([['input' => $testIn, 'output' => $testOut]], JSON_UNESCAPED_UNICODE);
            $ins = mysqli_prepare($conn, "INSERT INTO coding_tasks (title, slug, task_type, difficulty, category, description, examples_json, hints_json, constraints_text) VALUES (?, ?, 'algorithm', ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, "ssssssss", $title, $slug, $diff, $category, $desc, $examplesJson, $hintsJson, $constraints);
            mysqli_stmt_execute($ins);
            $taskId = mysqli_insert_id($conn);

            $insTpl = mysqli_prepare($conn, "INSERT INTO coding_task_templates (task_id, language_code, function_name, starter_code) VALUES (?, ?, ?, ?)");
            $lp = 'python';
            mysqli_stmt_bind_param($insTpl, "isss", $taskId, $lp, $fnPy, $starterPy);
            mysqli_stmt_execute($insTpl);
            $lj = 'js';
            mysqli_stmt_bind_param($insTpl, "isss", $taskId, $lj, $fnJs, $starterJs);
            mysqli_stmt_execute($insTpl);

            $insTc = mysqli_prepare($conn, "INSERT INTO coding_test_cases (task_id, input_json, expected_output_json, is_sample, test_order) VALUES (?, ?, ?, 1, 1)");
            mysqli_stmt_bind_param($insTc, "iss", $taskId, $testIn, $testOut);
            mysqli_stmt_execute($insTc);
        } else {
            $sqlSchema = trim($data['sql_schema'] ?? '');
            $sqlSeed = trim($data['sql_seed'] ?? '');
            $starterSql = trim($data['starter_sql'] ?? 'SELECT ');
            $expectedJson = trim($data['sql_expected'] ?? '[]');

            if ($sqlSchema === '' || $sqlSeed === '') {
                throw new Exception("Укажите схему и тестовые данные SQLite");
            }
            json_decode($expectedJson);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception("Ожидаемый результат SQL должен быть валидным JSON-массивом строк");
            }

            $ins = mysqli_prepare($conn, "INSERT INTO coding_tasks (title, slug, task_type, difficulty, category, description, hints_json, constraints_text, sql_schema, sql_seed) VALUES (?, ?, 'sql', ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, "sssssssss", $title, $slug, $diff, $category, $desc, $hintsJson, $constraints, $sqlSchema, $sqlSeed);
            mysqli_stmt_execute($ins);
            $taskId = mysqli_insert_id($conn);

            $insTpl = mysqli_prepare($conn, "INSERT INTO coding_task_templates (task_id, language_code, function_name, starter_code) VALUES (?, 'sql', NULL, ?)");
            mysqli_stmt_bind_param($insTpl, "is", $taskId, $starterSql);
            mysqli_stmt_execute($insTpl);

            $emptyIn = '""';
            $insTc = mysqli_prepare($conn, "INSERT INTO coding_test_cases (task_id, input_json, expected_output_json, is_sample, test_order) VALUES (?, ?, ?, 1, 1)");
            mysqli_stmt_bind_param($insTc, "iss", $taskId, $emptyIn, $expectedJson);
            mysqli_stmt_execute($insTc);
        }

        mysqli_commit($conn);
        jsonOut(["success" => true, "id" => $taskId]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        jsonOut(["success" => false, "message" => $e->getMessage()]);
    }
}

if ($action === 'edit_coding_task') {
    $id = intval($data['id'] ?? 0);
    $title = trim($data['title'] ?? '');
    $diff = in_array($data['difficulty'] ?? '', ['Easy', 'Medium', 'Hard'], true) ? $data['difficulty'] : 'Easy';
    $category = trim($data['category'] ?? '');
    $desc = trim($data['description'] ?? '');
    $constraints = trim($data['constraints_text'] ?? '');
    $hintsRaw = trim($data['hints_json'] ?? '');
    $examplesRaw = trim($data['examples_json'] ?? '');
    $sqlSchema = $data['sql_schema'] ?? null;
    $sqlSeed = $data['sql_seed'] ?? null;

    if ($id <= 0 || $title === '' || $desc === '') {
        jsonOut(["success" => false, "message" => "Заполните название и условие задачи"]);
    }

    if ($hintsRaw !== '') {
        $hDecoded = json_decode($hintsRaw, true);
        if (json_last_error() !== JSON_ERROR_NONE) jsonOut(["success" => false, "message" => "Подсказки должны быть валидным JSON-массивом строк"]);
        $hintsJson = json_encode($hDecoded, JSON_UNESCAPED_UNICODE);
    } else {
        $hintsJson = null;
    }

    if ($examplesRaw !== '') {
        $eDecoded = json_decode($examplesRaw, true);
        if (json_last_error() !== JSON_ERROR_NONE) jsonOut(["success" => false, "message" => "Примеры должны быть валидным JSON"]);
        $examplesJson = json_encode($eDecoded, JSON_UNESCAPED_UNICODE);
    } else {
        $examplesJson = null;
    }

    $testCasesArr = null;
    if (isset($data['test_cases_json']) && trim($data['test_cases_json']) !== '') {
        $testCasesArr = json_decode($data['test_cases_json'], true);
        if (!is_array($testCasesArr) || empty($testCasesArr)) {
            jsonOut(["success" => false, "message" => "Тест-кейсы должны быть непустым JSON-массивом"]);
        }
    }

    mysqli_begin_transaction($conn);
    try {
        $upd = mysqli_prepare($conn, "UPDATE coding_tasks SET title = ?, difficulty = ?, category = ?, description = ?, constraints_text = ?, hints_json = ?, examples_json = ?, sql_schema = ?, sql_seed = ? WHERE id = ?");
        mysqli_stmt_bind_param($upd, "sssssssssi", $title, $diff, $category, $desc, $constraints, $hintsJson, $examplesJson, $sqlSchema, $sqlSeed, $id);
        mysqli_stmt_execute($upd);

        $tpls = $data['templates'] ?? [];
        $upTpl = mysqli_prepare($conn, "INSERT INTO coding_task_templates (task_id, language_code, function_name, starter_code) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE function_name = VALUES(function_name), starter_code = VALUES(starter_code)");
        foreach ($tpls as $lc => $tInfo) {
            if (!in_array($lc, ['python', 'js', 'sql', 'web'], true)) continue;
            $fn = isset($tInfo['function_name']) && trim($tInfo['function_name']) !== '' ? trim($tInfo['function_name']) : null;
            $sc = $tInfo['starter_code'] ?? '';
            mysqli_stmt_bind_param($upTpl, "isss", $id, $lc, $fn, $sc);
            mysqli_stmt_execute($upTpl);
        }

        if ($testCasesArr !== null) {
            mysqli_query($conn, "DELETE FROM coding_test_cases WHERE task_id = $id");
            $insTc = mysqli_prepare($conn, "INSERT INTO coding_test_cases (task_id, input_json, expected_output_json, is_sample, test_order) VALUES (?, ?, ?, ?, ?)");
            foreach ($testCasesArr as $idx => $tc) {
                $inJ = $tc['input_json'] ?? '""';
                $exJ = $tc['expected_output_json'] ?? '""';
                $isS = !empty($tc['is_sample']) ? 1 : 0;
                $ord = intval($tc['test_order'] ?? ($idx + 1));
                mysqli_stmt_bind_param($insTc, "issii", $id, $inJ, $exJ, $isS, $ord);
                mysqli_stmt_execute($insTc);
            }
        }

        mysqli_commit($conn);
        jsonOut(["success" => true]);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        jsonOut(["success" => false, "message" => $e->getMessage()]);
    }
}

if ($action === 'toggle_coding') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE coding_tasks SET is_active = 1 - is_active WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

if ($action === 'delete_coding') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM coding_tasks WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

// ==========================================
// CODE REVIEW (ADD / EDIT / TOGGLE / DELETE)
// ==========================================
if ($action === 'add_review' || $action === 'edit_review') {
    $id = intval($data['id'] ?? 0);
    $title = trim($data['title'] ?? '');
    $langCode = in_array($data['language_code'] ?? '', ['cpp', 'csharp', 'python', 'js', 'sql'], true) ? $data['language_code'] : 'python';
    $diff = in_array($data['difficulty'] ?? '', ['Easy', 'Medium', 'Hard'], true) ? $data['difficulty'] : 'Easy';
    $category = trim($data['category'] ?? '');
    $desc = trim($data['description'] ?? '');
    $buggy = str_replace("\r\n", "\n", $data['buggy_code'] ?? '');
    $fixed = str_replace("\r\n", "\n", $data['fixed_code'] ?? '');
    $explanation = trim($data['explanation'] ?? '');
    $issuesIn = $data['issues'] ?? [];

    if ($title === '' || $category === '' || $desc === '' || trim($buggy) === '' || trim($fixed) === '' || $explanation === '') {
        jsonOut(["success" => false, "message" => "Заполните все текстовые поля и код для Code Review"]);
    }

    $cleanIssues = [];
    $seq = 1;
    foreach ($issuesIn as $iss) {
        $linesRaw = is_array($iss['lines'] ?? null) ? $iss['lines'] : explode(',', (string)($iss['lines'] ?? ''));
        $lines = array_values(array_unique(array_filter(array_map('intval', $linesRaw), fn($n) => $n > 0)));
        $itTitle = trim($iss['title'] ?? '');
        $itQ = trim($iss['question'] ?? '');
        $itOpts = array_values(array_map('trim', $iss['options'] ?? []));
        $itCorr = intval($iss['correct_index'] ?? 0);
        $itHint = trim($iss['hint'] ?? '');

        if (empty($lines) || $itTitle === '' || $itQ === '' || count($itOpts) < 2) {
            jsonOut(["success" => false, "message" => "У каждой проблемы укажите номера строк, заголовок, вопрос и варианты ответов"]);
        }
        $cleanIssues[] = [
            'id' => $seq++,
            'lines' => $lines,
            'title' => $itTitle,
            'question' => $itQ,
            'options' => $itOpts,
            'correct_index' => max(0, min(count($itOpts) - 1, $itCorr)),
            'hint' => $itHint
        ];
    }

    if (empty($cleanIssues)) {
        jsonOut(["success" => false, "message" => "Добавьте хотя бы одну проблему в код"]);
    }

    $issuesJson = json_encode($cleanIssues, JSON_UNESCAPED_UNICODE);

    if ($action === 'add_review') {
        $stmt = mysqli_prepare($conn, "INSERT INTO review_tasks (title, language_code, difficulty, category, description, buggy_code, fixed_code, issues_json, explanation, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        mysqli_stmt_bind_param($stmt, "sssssssss", $title, $langCode, $diff, $category, $desc, $buggy, $fixed, $issuesJson, $explanation);
        mysqli_stmt_execute($stmt);
        jsonOut(["success" => true, "id" => mysqli_insert_id($conn)]);
    } else {
        if ($id <= 0) jsonOut(["success" => false, "message" => "Некорректный ID"]);
        $stmt = mysqli_prepare($conn, "UPDATE review_tasks SET title = ?, language_code = ?, difficulty = ?, category = ?, description = ?, buggy_code = ?, fixed_code = ?, issues_json = ?, explanation = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "sssssssssi", $title, $langCode, $diff, $category, $desc, $buggy, $fixed, $issuesJson, $explanation, $id);
        mysqli_stmt_execute($stmt);
        jsonOut(["success" => true]);
    }
}

if ($action === 'toggle_review') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "UPDATE review_tasks SET is_active = 1 - is_active WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

if ($action === 'delete_review') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM review_tasks WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

// ==========================================
// ТЕМЫ (TOPICS)
// ==========================================
if ($action === 'add_topic') {
    $langId = intval($data['language_id'] ?? 0);
    $title = trim($data['title'] ?? '');
    if ($langId <= 0 || $title === '') {
        jsonOut(["success" => false, "message" => "Выберите язык и введите название темы"]);
    }
    $stmt = mysqli_prepare($conn, "INSERT INTO topics (language_id, title) VALUES (?, ?)");
    mysqli_stmt_bind_param($stmt, "is", $langId, $title);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true, "id" => mysqli_insert_id($conn)]);
}

if ($action === 'edit_topic') {
    $id = intval($data['id'] ?? 0);
    $langId = intval($data['language_id'] ?? 0);
    $title = trim($data['title'] ?? '');
    if ($id <= 0 || $langId <= 0 || $title === '') {
        jsonOut(["success" => false, "message" => "Некорректные данные темы"]);
    }
    $stmt = mysqli_prepare($conn, "UPDATE topics SET language_id = ?, title = ? WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "isi", $langId, $title, $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

if ($action === 'delete_topic') {
    $id = intval($data['id'] ?? 0);
    $stmt = mysqli_prepare($conn, "DELETE FROM topics WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

// ==========================================
// ПОЛЬЗОВАТЕЛИ
// ==========================================
if ($action === 'toggle_user_role') {
    $targetId = intval($data['id'] ?? 0);
    if ($targetId === $adminId) {
        jsonOut(["success" => false, "message" => "Нельзя снять права администратора с самого себя"]);
    }
    $stmt = mysqli_prepare($conn, "UPDATE users SET role = IF(role = 'admin', 'user', 'admin') WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $targetId);
    mysqli_stmt_execute($stmt);
    jsonOut(["success" => true]);
}

jsonOut(["success" => false, "message" => "Неизвестное действие"]);