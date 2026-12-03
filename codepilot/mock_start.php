<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once "php/config/connect.php";
require_once "php/mock/mock_helper.php";

if (!isset($_SESSION['user']['id'])) {
    header("Location: auth.php");
    exit;
}

ensureMockTable($conn);

$userId = intval($_SESSION['user']['id']);
$routeId = intval($_GET['r'] ?? 0);
$levelId = intval($_GET['lv'] ?? 0);

// Проверяем валидность направления и уровня
$stmtR = mysqli_prepare($conn, "SELECT id, slug FROM routes WHERE id = ?");
mysqli_stmt_bind_param($stmtR, "i", $routeId);
mysqli_stmt_execute($stmtR);
$routeRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtR));

$stmtL = mysqli_prepare($conn, "SELECT id, level_value FROM experience_levels WHERE id = ?");
mysqli_stmt_bind_param($stmtL, "i", $levelId);
mysqli_stmt_execute($stmtL);
$levelRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtL));

if (!$routeRow || !$levelRow) {
    header("Location: interview.php?mode=mock&error=params");
    exit;
}

// Лимит 10 комплексных собеседований
$stmtCnt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM mock_interviews WHERE user_id = ?");
mysqli_stmt_bind_param($stmtCnt, "i", $userId);
mysqli_stmt_execute($stmtCnt);
$cntRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCnt));
if (($cntRow['c'] ?? 0) >= 10) {
    header("Location: interview.php?mode=mock&error=mock_limit");
    exit;
}

// 1. ЭТАП ТЕОРИИ: 5 вопросов по направлению и уровню (с фолбэком по уровню, если меньше 5)
$qSql = "SELECT q.id, q.question, q.explanation, q.difficulty, q.multiple_answers,
                l.title AS lang_title, l.code AS lang_code, t.title AS topic_title
         FROM questions q
         JOIN languages l ON q.language_id = l.id
         LEFT JOIN topics t ON q.topic_id = t.id
         WHERE q.route_id = ? AND q.experience_level_id = ? AND q.is_active = 1
         ORDER BY q.multiple_answers DESC, RAND()
         LIMIT 5";
$stmtQ = mysqli_prepare($conn, $qSql);
mysqli_stmt_bind_param($stmtQ, "ii", $routeId, $levelId);
mysqli_stmt_execute($stmtQ);
$questions = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

if (count($questions) < 5) {
    $need = 5 - count($questions);
    $existingIds = array_map(fn($x) => intval($x['id']), $questions);
    $notIn = empty($existingIds) ? '0' : implode(',', $existingIds);
    $fbSql = "SELECT q.id, q.question, q.explanation, q.difficulty, q.multiple_answers,
                     l.title AS lang_title, l.code AS lang_code, t.title AS topic_title
              FROM questions q
              JOIN languages l ON q.language_id = l.id
              LEFT JOIN topics t ON q.topic_id = t.id
              WHERE q.route_id = ? AND q.is_active = 1 AND q.id NOT IN ($notIn)
              ORDER BY RAND()
              LIMIT ?";
    $stmtFb = mysqli_prepare($conn, $fbSql);
    mysqli_stmt_bind_param($stmtFb, "ii", $routeId, $need);
    mysqli_stmt_execute($stmtFb);
    $questions = array_merge($questions, mysqli_fetch_all(mysqli_stmt_get_result($stmtFb), MYSQLI_ASSOC));
}

if (empty($questions)) {
    header("Location: interview.php?mode=mock&error=empty");
    exit;
}

shuffle($questions);

$theorySnapshot = [];
foreach ($questions as $q) {
    $stmtA = mysqli_prepare($conn, "SELECT id, answer, is_correct FROM question_answers WHERE question_id = ?");
    mysqli_stmt_bind_param($stmtA, "i", $q['id']);
    mysqli_stmt_execute($stmtA);
    $answers = mysqli_fetch_all(mysqli_stmt_get_result($stmtA), MYSQLI_ASSOC);
    shuffle($answers);

    $correctIds = [];
    foreach ($answers as $a) {
        if ((int)$a['is_correct'] === 1) {
            $correctIds[] = (int)$a['id'];
        }
    }
    sort($correctIds);

    $theorySnapshot[] = [
        'id' => (int)$q['id'],
        'question' => $q['question'],
        'explanation' => $q['explanation'] ?? '',
        'difficulty' => (int)$q['difficulty'],
        'multiple' => (int)$q['multiple_answers'] === 1,
        'lang_title' => $q['lang_title'],
        'lang_code' => $q['lang_code'],
        'topic_title' => $q['topic_title'] ?: 'Разное',
        'answers' => array_map(fn($a) => ['id' => (int)$a['id'], 'answer' => $a['answer']], $answers),
        'correct_ids' => $correctIds
    ];
}

// Соответствие грейда сложности задач
$lvVal = intval($levelRow['level_value']);
$targetDiff = ($lvVal <= 2) ? 'Easy' : (($lvVal === 3) ? 'Medium' : 'Hard');

// 2. ЭТАП ЛАЙВКОДИНГА: 1 задача под направление и грейд
$slug = $routeRow['slug'];
if ($slug === 'database') {
    $typeCond = "task_type = 'sql'";
} elseif ($slug === 'frontend') {
    $typeCond = "task_type IN ('algorithm', 'web')";
} else {
    $typeCond = "task_type = 'algorithm'";
}

$cSql = "SELECT id, task_type FROM coding_tasks WHERE is_active = 1 AND $typeCond AND difficulty = ? ORDER BY RAND() LIMIT 1";
$stmtC = mysqli_prepare($conn, $cSql);
mysqli_stmt_bind_param($stmtC, "s", $targetDiff);
mysqli_stmt_execute($stmtC);
$codingRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtC));

if (!$codingRow) {
    $codingRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id, task_type FROM coding_tasks WHERE is_active = 1 AND $typeCond ORDER BY RAND() LIMIT 1"));
}

$codingTaskId = $codingRow ? intval($codingRow['id']) : null;
$codingLang = null;
if ($codingRow) {
    if ($codingRow['task_type'] === 'sql') $codingLang = 'sql';
    elseif ($codingRow['task_type'] === 'web') $codingLang = 'web';
    elseif ($slug === 'frontend') $codingLang = 'js';
    else $codingLang = 'python';
}

// 3. ЭТАП CODE REVIEW: 1 кейс под направление и грейд
if ($slug === 'database') {
    $revLangCond = "language_code = 'sql'";
} elseif ($slug === 'frontend') {
    $revLangCond = "language_code = 'js'";
} else {
    $revLangCond = "language_code IN ('python', 'cpp', 'csharp')";
}

$rvSql = "SELECT id FROM review_tasks WHERE is_active = 1 AND $revLangCond AND difficulty = ? ORDER BY RAND() LIMIT 1";
$stmtRv = mysqli_prepare($conn, $rvSql);
mysqli_stmt_bind_param($stmtRv, "s", $targetDiff);
mysqli_stmt_execute($stmtRv);
$revRow = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRv));

if (!$revRow) {
    $revRow = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM review_tasks WHERE is_active = 1 AND $revLangCond ORDER BY RAND() LIMIT 1"));
}
$reviewTaskId = $revRow ? intval($revRow['id']) : null;

$theoryJson = json_encode($theorySnapshot, JSON_UNESCAPED_UNICODE);
$theoryTotal = count($theorySnapshot);

$ins = mysqli_prepare($conn, "
    INSERT INTO mock_interviews (
        user_id, route_id, experience_level_id,
        theory_questions_json, theory_total,
        coding_task_id, coding_lang, review_task_id, current_stage
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
");
mysqli_stmt_bind_param($ins, "iiisiisi", $userId, $routeId, $levelId, $theoryJson, $theoryTotal, $codingTaskId, $codingLang, $reviewTaskId);
mysqli_stmt_execute($ins);
$mockId = mysqli_insert_id($conn);

header("Location: mock_interview.php?id=" . $mockId);
exit;