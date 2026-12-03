<?php
require_once __DIR__ . "/../mock/mock_helper.php";

function getUserFullProfileStats(mysqli $conn, int $userId): array {
    ensureMockTable($conn);

    // 1. Общее количество задач кодинга по сложности
    $diffTotals = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $resTot = mysqli_query($conn, "SELECT difficulty, COUNT(*) AS cnt FROM coding_tasks WHERE is_active = 1 GROUP BY difficulty");
    while ($r = mysqli_fetch_assoc($resTot)) {
        if (isset($diffTotals[$r['difficulty']])) {
            $diffTotals[$r['difficulty']] = (int)$r['cnt'];
        }
    }
    $totalCodingTasks = array_sum($diffTotals);

    // 2. Уникальные решённые задачи пользователя
    $diffSolved = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $typeSolved = ['algorithm' => 0, 'sql' => 0, 'web' => 0];
    $solvedCodingTotal = 0;

    $stmtSolved = mysqli_prepare($conn, "
        SELECT ct.id, ct.difficulty, ct.task_type
        FROM coding_tasks ct
        WHERE ct.is_active = 1 AND EXISTS (
            SELECT 1 FROM coding_submissions cs
            WHERE cs.user_id = ? AND cs.task_id = ct.id AND cs.status = 'Accepted'
        )
    ");
    mysqli_stmt_bind_param($stmtSolved, "i", $userId);
    mysqli_stmt_execute($stmtSolved);
    $resSolved = mysqli_stmt_get_result($stmtSolved);
    while ($r = mysqli_fetch_assoc($resSolved)) {
        $solvedCodingTotal++;
        if (isset($diffSolved[$r['difficulty']])) $diffSolved[$r['difficulty']]++;
        if (isset($typeSolved[$r['task_type']])) $typeSolved[$r['task_type']]++;
    }

    // 3. Решённые задачи по языкам
    $byLang = ['python' => 0, 'js' => 0, 'sql' => 0, 'web' => 0];
    $stmtLang = mysqli_prepare($conn, "
        SELECT language_code, COUNT(DISTINCT task_id) AS cnt
        FROM coding_submissions
        WHERE user_id = ? AND status = 'Accepted'
        GROUP BY language_code
    ");
    mysqli_stmt_bind_param($stmtLang, "i", $userId);
    mysqli_stmt_execute($stmtLang);
    $resLang = mysqli_stmt_get_result($stmtLang);
    while ($r = mysqli_fetch_assoc($resLang)) {
        if (isset($byLang[$r['language_code']])) {
            $byLang[$r['language_code']] = (int)$r['cnt'];
        }
    }

    // 4. Всего отправок в кодинге
    $stmtSubCnt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM coding_submissions WHERE user_id = ?");
    mysqli_stmt_bind_param($stmtSubCnt, "i", $userId);
    mysqli_stmt_execute($stmtSubCnt);
    $totalSubmissions = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmtSubCnt))['cnt'] ?? 0);

    // 5. Последние 5 отправок кодинга
    $recentCoding = [];
    $stmtRecC = mysqli_prepare($conn, "
        SELECT cs.task_id, ct.title, cs.language_code, cs.status, cs.created_at
        FROM coding_submissions cs
        JOIN coding_tasks ct ON cs.task_id = ct.id
        WHERE cs.user_id = ?
        ORDER BY cs.id DESC
        LIMIT 5
    ");
    mysqli_stmt_bind_param($stmtRecC, "i", $userId);
    mysqli_stmt_execute($stmtRecC);
    $resRecC = mysqli_stmt_get_result($stmtRecC);
    while ($r = mysqli_fetch_assoc($resRecC)) {
        $r['created_at'] = date('d.m.Y H:i', strtotime($r['created_at']));
        $recentCoding[] = $r;
    }

    // 6. Статистика Code Review
    $totalReviews = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM review_tasks WHERE is_active = 1"))['cnt'] ?? 0);
    $stmtRev = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt, COALESCE(AVG(accuracy), 0) AS avg_acc, COALESCE(MAX(accuracy), 0) AS max_acc FROM review_progress WHERE user_id = ?");
    mysqli_stmt_bind_param($stmtRev, "i", $userId);
    mysqli_stmt_execute($stmtRev);
    $revData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRev));

    $recentReviews = [];
    $stmtRecR = mysqli_prepare($conn, "
        SELECT rp.review_id, rt.title, rt.language_code, rp.accuracy, rp.completed_at
        FROM review_progress rp
        JOIN review_tasks rt ON rp.review_id = rt.id
        WHERE rp.user_id = ?
        ORDER BY rp.completed_at DESC
        LIMIT 5
    ");
    mysqli_stmt_bind_param($stmtRecR, "i", $userId);
    mysqli_stmt_execute($stmtRecR);
    $resRecR = mysqli_stmt_get_result($stmtRecR);
    while ($r = mysqli_fetch_assoc($resRecR)) {
        $r['completed_at'] = date('d.m.Y H:i', strtotime($r['completed_at']));
        $recentReviews[] = $r;
    }

    // 7. Статистика Комплексных тех-собеседований (3 этапа)
    $stmtMock = mysqli_prepare($conn, "
        SELECT COUNT(*) AS cnt,
               COALESCE(ROUND(AVG(total_score)), 0) AS avg_score,
               COALESCE(MAX(total_score), 0) AS best_score
        FROM mock_interviews
        WHERE user_id = ? AND status = 'completed'
    ");
    mysqli_stmt_bind_param($stmtMock, "i", $userId);
    mysqli_stmt_execute($stmtMock);
    $mockData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtMock));

    $recentMocks = [];
    $stmtRecM = mysqli_prepare($conn, "
        SELECT m.id, r.title AS route_title, el.title AS level_title,
               m.status, m.total_score, m.current_stage, m.started_at, m.completed_at
        FROM mock_interviews m
        JOIN routes r ON m.route_id = r.id
        JOIN experience_levels el ON m.experience_level_id = el.id
        WHERE m.user_id = ?
        ORDER BY m.started_at DESC
        LIMIT 5
    ");
    mysqli_stmt_bind_param($stmtRecM, "i", $userId);
    mysqli_stmt_execute($stmtRecM);
    $resRecM = mysqli_stmt_get_result($stmtRecM);
    while ($r = mysqli_fetch_assoc($resRecM)) {
        $dt = $r['completed_at'] ?: $r['started_at'];
        $r['date_label'] = date('d.m.Y H:i', strtotime($dt));
        $r['total_score'] = (int)$r['total_score'];
        $r['current_stage'] = (int)$r['current_stage'];
        $recentMocks[] = $r;
    }

    return [
        'coding_stats' => [
            'total_tasks' => $totalCodingTasks,
            'solved_total' => $solvedCodingTotal,
            'total_submissions' => $totalSubmissions,
            'diff_totals' => $diffTotals,
            'diff_solved' => $diffSolved,
            'type_solved' => $typeSolved,
            'by_lang' => $byLang,
            'recent' => $recentCoding
        ],
        'review_stats' => [
            'total_tasks' => $totalReviews,
            'completed_total' => (int)($revData['cnt'] ?? 0),
            'avg_accuracy' => (int)round((float)($revData['avg_acc'] ?? 0)),
            'max_accuracy' => (int)($revData['max_acc'] ?? 0),
            'recent' => $recentReviews
        ],
        'mock_stats' => [
            'completed_total' => (int)($mockData['cnt'] ?? 0),
            'avg_score' => (int)($mockData['avg_score'] ?? 0),
            'best_score' => (int)($mockData['best_score'] ?? 0),
            'recent' => $recentMocks
        ]
    ];
}