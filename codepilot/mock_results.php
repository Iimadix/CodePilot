<?php
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_SESSION['user']['id'])) {
        header("Location: auth.php");
        exit;
    }

    require_once "php/config/connect.php";
    require_once "php/mock/mock_helper.php";
    ensureMockTable($conn);

    $mockId = intval($_GET['id'] ?? 0);
    $userId = intval($_SESSION['user']['id']);

    $stmt = mysqli_prepare($conn, "
        SELECT m.*, r.title AS route_title, el.title AS level_title,
               ct.title AS coding_title, ct.difficulty AS coding_diff, ct.task_type AS coding_type,
               rt.title AS review_title, rt.language_code AS review_lang, rt.difficulty AS review_diff, rt.explanation AS review_expl
        FROM mock_interviews m
        JOIN routes r ON m.route_id = r.id
        JOIN experience_levels el ON m.experience_level_id = el.id
        LEFT JOIN coding_tasks ct ON m.coding_task_id = ct.id
        LEFT JOIN review_tasks rt ON m.review_task_id = rt.id
        WHERE m.id = ? AND m.user_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $mockId, $userId);
    mysqli_stmt_execute($stmt);
    $mock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$mock) {
        header("Location: interview.php?mode=mock");
        exit;
    }
    if ($mock['status'] !== 'completed') {
        header("Location: mock_interview.php?id=" . $mockId);
        exit;
    }

    $questions = json_decode($mock['theory_questions_json'], true) ?: [];
    $userAnsMap = json_decode($mock['theory_answers_json'] ?? '{}', true) ?: [];
    $weakTopics = [];
    $evaluatedQ = [];

    foreach ($questions as $q) {
        $qid = (string)$q['id'];
        $picked = array_map('intval', $userAnsMap[$qid] ?? []);
        sort($picked);
        $corr = array_map('intval', $q['correct_ids'] ?? []);
        sort($corr);
        $isOk = (!empty($corr) && $picked === $corr);

        if (!$isOk) {
            $tKey = $q['lang_code'] . '_' . md5($q['topic_title']);
            if (!isset($weakTopics[$tKey])) {
                $weakTopics[$tKey] = [
                    'lang' => $q['lang_title'],
                    'lang_code' => $q['lang_code'],
                    'topic' => $q['topic_title'],
                    'hash' => md5($q['topic_title'])
                ];
            }
        }
        $evaluatedQ[] = ['q' => $q, 'picked' => $picked, 'corr' => $corr, 'ok' => $isOk];
    }

    $score = intval($mock['total_score']);
    $verdictClass = $score >= 75 ? 'pass' : ($score >= 50 ? 'verdict-mid' : 'fail');
    $verdictText = $score >= 75 ? 'Готов к офферу' : ($score >= 50 ? 'Хорошая база, есть пробелы' : 'Требуется подготовка');
    $durMin = floor($mock['duration_sec'] / 60);
    $durSec = $mock['duration_sec'] % 60;
    $durStr = sprintf('%02d:%02d', $durMin, $durSec);

    $page_title = "Отчёт по тех-собеседованию — CodePilot";
    $extra_css = "mockstyle.css";
    require_once "components/header.php";
?>
<link rel="stylesheet" href="resultsstyle.css?v=<?php echo @filemtime('resultsstyle.css') ?: 1; ?>">

<main class="container">
    <div class="mock-page">
        <div class="mr-head-bar no-print">
            <a href="interview.php?mode=mock" class="mock-back">← К списку собеседований</a>
            <button type="button" class="mock-btn primary" onclick="window.print()">Скачать отчёт / PDF</button>
        </div>

        <div class="mr-summary-grid">
            <aside class="mr-score-card">
                <div class="progress-ring-wrapper">
                    <svg class="progress-ring" width="160" height="160">
                        <circle class="progress-ring__circle-bg" stroke="#F1F3F9" stroke-width="12" fill="transparent" r="70" cx="80" cy="80"/>
                        <circle class="progress-ring__circle" stroke="#387FF5" stroke-width="12" fill="transparent" r="70" cx="80" cy="80"
                            style="stroke-dasharray: 440; stroke-dashoffset: <?php echo 440 - (440 * $score / 100); ?>;"/>
                    </svg>
                    <div class="score-data">
                        <span class="score-num"><?php echo $score; ?>%</span>
                        <span class="score-label">ИТОГ</span>
                    </div>
                </div>

                <div class="verdict-badge <?php echo $verdictClass; ?>"><?php echo $verdictText; ?></div>

                <div class="stats-table">
                    <div class="s-row"><span>Направление</span><strong><?php echo htmlspecialchars($mock['route_title']); ?></strong></div>
                    <div class="s-row"><span>Грейд</span><strong><?php echo htmlspecialchars($mock['level_title']); ?></strong></div>
                    <div class="s-row"><span>Время</span><strong><?php echo $durStr; ?></strong></div>
                    <div class="s-row"><span>Дата</span><strong><?php echo date('d.m.Y', strtotime($mock['completed_at'] ?: $mock['started_at'])); ?></strong></div>
                </div>
            </aside>

            <div>
                <div class="mr-stages-grid">
                    <div class="mr-stage-card">
                        <span class="mr-stage-num">ЭТАП 01 • ВЕС 40%</span>
                        <h3>Теория</h3>
                        <div class="mr-stage-val"><?php echo intval($mock['theory_correct']); ?> / <?php echo intval($mock['theory_total']); ?></div>
                        <div class="mr-stage-sub">верных ответов</div>
                    </div>

                    <div class="mr-stage-card">
                        <span class="mr-stage-num">ЭТАП 02 • ВЕС 35%</span>
                        <h3>Лайвкодинг</h3>
                        <div class="mr-stage-val"><?php echo htmlspecialchars(formatMockCodingStatus($mock['coding_status'])); ?></div>
                        <div class="mr-stage-sub">Тесты: <?php echo intval($mock['coding_passed']); ?> / <?php echo intval($mock['coding_total']); ?> (попыток: <?php echo intval($mock['coding_attempts']); ?>)</div>
                    </div>

                    <div class="mr-stage-card">
                        <span class="mr-stage-num">ЭТАП 03 • ВЕС 25%</span>
                        <h3>Code Review</h3>
                        <div class="mr-stage-val"><?php echo $mock['review_accuracy'] !== null ? ($mock['review_accuracy'] . '%') : 'Пропущен'; ?></div>
                        <div class="mr-stage-sub">Ошибок: <?php echo intval($mock['review_mistakes']); ?></div>
                    </div>
                </div>

                <?php if (!empty($weakTopics)): ?>
                    <div class="mr-detail-card">
                        <h3>Что повторить в базе знаний</h3>
                        <div class="weak-topics-list">
                            <?php foreach ($weakTopics as $wt): ?>
                                <a href="language_view.php?id=<?php echo urlencode($wt['lang_code']); ?>&topic=<?php echo $wt['hash']; ?>" class="weak-topic-item">
                                    <div class="wt-info">
                                        <strong><?php echo htmlspecialchars($wt['lang'] . ' — ' . $wt['topic']); ?></strong>
                                    </div>
                                    <span class="wt-link no-print">Повторить →</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="mr-detail-card">
            <h3>Разбор этапа 1: Теория</h3>
            <?php foreach ($evaluatedQ as $idx => $item): $q = $item['q']; ?>
                <div class="mr-q-item <?php echo $item['ok'] ? 'ok' : 'bad'; ?>">
                    <div style="font-weight:700;color:var(--text-primary);margin-bottom:6px;">
                        <?php echo ($idx + 1) . '. ' . htmlspecialchars($q['question']); ?>
                    </div>
                    <div style="color:var(--text-muted);margin-bottom:4px;">
                        Ваш ответ:
                        <?php
                            $uStr = [];
                            foreach ($q['answers'] as $a) {
                                if (in_array((int)$a['id'], $item['picked'], true)) $uStr[] = htmlspecialchars($a['answer']);
                            }
                            echo $uStr ? implode(', ', $uStr) : '<i>Не выбран</i>';
                        ?>
                    </div>
                    <?php if (!$item['ok']): ?>
                        <div style="color:var(--success);font-weight:600;">
                            Правильно:
                            <?php
                                $cStr = [];
                                foreach ($q['answers'] as $a) {
                                    if (in_array((int)$a['id'], $item['corr'], true)) $cStr[] = htmlspecialchars($a['answer']);
                                }
                                echo implode(', ', $cStr);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($mock['coding_title'])): ?>
            <div class="mr-detail-card">
                <h3>Разбор этапа 2: Лайвкодинг — <?php echo htmlspecialchars($mock['coding_title']); ?></h3>
                <p style="font-size:13.5px;color:var(--text-muted);margin-bottom:12px;">
                    Язык: <b><?php echo strtoupper(htmlspecialchars($mock['coding_lang'] ?: '—')); ?></b> •
                    Статус: <b><?php echo htmlspecialchars(formatMockCodingStatus($mock['coding_status'])); ?></b> •
                    Тесты: <b><?php echo intval($mock['coding_passed']); ?> / <?php echo intval($mock['coding_total']); ?></b>
                </p>
                <?php if (!empty($mock['coding_code']) && $mock['coding_status'] !== 'Skipped'): ?>
                    <pre class="mr-code-pre"><?php echo htmlspecialchars($mock['coding_code']); ?></pre>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($mock['review_title'])): ?>
            <div class="mr-detail-card">
                <h3>Разбор этапа 3: Code Review — <?php echo htmlspecialchars($mock['review_title']); ?></h3>
                <p style="font-size:13.5px;color:var(--text-muted);margin-bottom:10px;">
                    Язык: <b><?php echo strtoupper(htmlspecialchars($mock['review_lang'])); ?></b> •
                    Точность: <b><?php echo $mock['review_accuracy'] !== null ? ($mock['review_accuracy'] . '%') : 'Пропущен'; ?></b>
                </p>
                <?php if (!empty($mock['review_expl'])): ?>
                    <div style="font-size:14px;line-height:1.65;color:var(--text-secondary);">
                        <?php echo nl2br(htmlspecialchars($mock['review_expl'])); ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once "components/footer.php"; ?>