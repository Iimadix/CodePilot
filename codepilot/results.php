<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    if (!isset($_SESSION['user']['id'])) {
        header("Location: auth.php");
        exit;
    }

    require_once "php/config/connect.php";

    $interviewId = intval($_GET['id'] ?? 0);
    $userId = intval($_SESSION['user']['id']);

    $query = "SELECT i.*, l.title as lang_title, l.code as lang_code, r.title as route_title, el.title as level_title 
              FROM interviews i 
              JOIN languages l ON i.language_id = l.id 
              JOIN routes r ON i.route_id = r.id
              JOIN experience_levels el ON i.experience_level_id = el.id
              WHERE i.id = ? AND i.user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $interviewId, $userId);
    mysqli_stmt_execute($stmt);
    $interview = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$interview) { header("Location: interview.php"); exit; }

    $qQuery = "SELECT iq.*, q.topic_id, t.title as topic_title,
               (SELECT GROUP_CONCAT(answer_id) FROM interview_answers ia WHERE ia.interview_id = iq.interview_id AND ia.question_id = iq.question_id) as user_answers
               FROM interview_questions iq
               LEFT JOIN questions q ON iq.question_id = q.id
               LEFT JOIN topics t ON q.topic_id = t.id
               WHERE iq.interview_id = ? 
               ORDER BY iq.question_order ASC";
    $stmtQ = mysqli_prepare($conn, $qQuery);
    mysqli_stmt_bind_param($stmtQ, "i", $interviewId);
    mysqli_stmt_execute($stmtQ);
    $questionsData = mysqli_fetch_all(mysqli_stmt_get_result($stmtQ), MYSQLI_ASSOC);

    $evaluatedQuestions = [];
    $correctCount = 0;
    $weakTopics = [];

    foreach ($questionsData as $item) {
        $snapshot = json_decode($item['question_snapshot'], true) ?? ['question_text' => '', 'answers' => []];
        $answers = $snapshot['answers'] ?? [];

        $userAnsIds = array_values(array_unique(array_filter(
            array_map('intval', explode(',', $item['user_answers'] ?? '')),
            fn($v) => $v > 0
        )));
        sort($userAnsIds);

        $correctIds = [];
        $hasSnapshotCorrectFlag = false;
        foreach ($answers as $ans) {
            if (array_key_exists('is_correct', $ans)) {
                $hasSnapshotCorrectFlag = true;
                if ((int)$ans['is_correct'] === 1) {
                    $correctIds[] = (int)$ans['id'];
                }
            }
        }

        if (!$hasSnapshotCorrectFlag && !empty($item['question_id'])) {
            $qId = intval($item['question_id']);
            $stmtC = mysqli_prepare($conn, "SELECT id FROM question_answers WHERE question_id = ? AND is_correct = 1");
            mysqli_stmt_bind_param($stmtC, "i", $qId);
            mysqli_stmt_execute($stmtC);
            $resC = mysqli_stmt_get_result($stmtC);
            while ($rC = mysqli_fetch_assoc($resC)) {
                $correctIds[] = (int)$rC['id'];
            }
        }

        $correctIds = array_values(array_unique($correctIds));
        sort($correctIds);

        $isQuestionCorrect = (!empty($correctIds) && $correctIds === $userAnsIds);
        $topicName = $item['topic_title'] ?: 'Разное';

        if ($isQuestionCorrect) {
            $correctCount++;
        } else {
            $tHash = md5($topicName);
            if (!isset($weakTopics[$tHash])) {
                $weakTopics[$tHash] = [
                    'title' => $topicName,
                    'hash' => $tHash,
                    'mistakes' => 0
                ];
            }
            $weakTopics[$tHash]['mistakes']++;
        }

        $evaluatedQuestions[] = [
            'order' => $item['question_order'],
            'topic' => $topicName,
            'question_text' => $snapshot['question_text'] ?? '',
            'answers' => $answers,
            'user_ans_ids' => $userAnsIds,
            'correct_ids' => $correctIds,
            'is_correct' => $isQuestionCorrect
        ];
    }

    usort($weakTopics, fn($a, $b) => $b['mistakes'] <=> $a['mistakes']);

    if ($interview['status'] === 'in_progress') {
        $totalQ = max(1, intval($interview['total_questions']));
        $finalScore = intval(round(($correctCount / $totalQ) * 100));
        
        $update = mysqli_prepare($conn, "UPDATE interviews SET status = 'completed', score = ?, correct_answers = ?, completed_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($update, "iii", $finalScore, $correctCount, $interviewId);
        mysqli_stmt_execute($update);
        
        $interview['score'] = $finalScore;
        $interview['correct_answers'] = $correctCount;
        $interview['status'] = 'completed';
    }

    $page_title = "Результаты";
    $extra_css = "resultsstyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <div class="results-wrapper">
        <div class="results-details">
            <div class="weak-topics-card">
                <div class="wt-header">
                    <h3>Рекомендации по итогам теста</h3>
                    <span>База знаний • <?php echo htmlspecialchars($interview['lang_title']); ?></span>
                </div>

                <?php if (empty($weakTopics)): ?>
                    <p class="wt-perfect">Отличный результат — ошибок нет, все темы усвоены уверенно.</p>
                <?php else: ?>
                    <p class="wt-desc">На основе ваших ответов стоит повторить следующие темы:</p>
                    <div class="weak-topics-list">
                        <?php foreach ($weakTopics as $wt): ?>
                            <a href="language_view.php?id=<?php echo urlencode($interview['lang_code']); ?>&topic=<?php echo $wt['hash']; ?>" class="weak-topic-item">
                                <div class="wt-info">
                                    <strong><?php echo htmlspecialchars($wt['title']); ?></strong>
                                    <span class="wt-mistakes">Ошибок: <?php echo $wt['mistakes']; ?></span>
                                </div>
                                <span class="wt-link">Повторить →</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <h2 class="section-title">Разбор вопросов</h2>
            
            <?php foreach ($evaluatedQuestions as $item): 
                $correctClass = $item['is_correct'] ? 'correct' : 'wrong';
            ?>
                <div class="res-card <?php echo $correctClass; ?>">
                    <div class="res-card__top">
                        <span class="res-card__num">Вопрос <?php echo $item['order']; ?></span>
                        <span class="res-card__topic"><?php echo htmlspecialchars($item['topic']); ?></span>
                    </div>
                    <h3><?php echo htmlspecialchars($item['question_text']); ?></h3>
                    
                    <div class="res-answers">
                        <strong>Ваши ответы:</strong>
                        <ul>
                            <?php 
                            $foundAny = false;
                            foreach ($item['answers'] as $ans): 
                                if (in_array((int)$ans['id'], $item['user_ans_ids'], true)): $foundAny = true;
                            ?>
                                <li><?php echo htmlspecialchars($ans['answer']); ?></li>
                            <?php endif; endforeach; 
                            if (!$foundAny) echo "<li><i>Ответ не выбран</i></li>";
                            ?>
                        </ul>
                    </div>

                    <?php if (!$item['is_correct']): ?>
                    <div class="res-correct">
                        <strong>Правильный ответ:</strong>
                        <p>
                            <?php 
                            $correctStrs = [];
                            foreach ($item['answers'] as $ans) {
                                if (in_array((int)$ans['id'], $item['correct_ids'], true)) {
                                    $correctStrs[] = htmlspecialchars($ans['answer']);
                                }
                            } 
                            echo implode(', ', $correctStrs);
                            ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <aside class="results-sidebar">
            <div class="score-card main-card">
                <div class="progress-ring-wrapper">
                    <svg class="progress-ring" width="160" height="160">
                        <circle class="progress-ring__circle-bg" stroke="#F4F7FF" stroke-width="12" fill="transparent" r="70" cx="80" cy="80"/>
                        <circle class="progress-ring__circle" stroke="#387FF5" stroke-width="12" fill="transparent" r="70" cx="80" cy="80" 
                            style="stroke-dasharray: 440; stroke-dashoffset: <?php echo 440 - (440 * $interview['score'] / 100); ?>;"/>
                    </svg>
                    <div class="score-data">
                        <span class="score-num"><?php echo round($interview['score']); ?>%</span>
                        <span class="score-label">успешно</span>
                    </div>
                </div>
                
                <div class="verdict-badge <?php echo ($interview['score'] >= 70) ? 'pass' : 'fail'; ?>">
                    <?php echo ($interview['score'] >= 70) ? 'Пройдено' : 'Не пройдено'; ?>
                </div>

                <div class="stats-table">
                    <div class="s-row"><span>Направление</span><strong><?php echo htmlspecialchars($interview['route_title']); ?></strong></div>
                    <div class="s-row"><span>Язык</span><strong><?php echo htmlspecialchars($interview['lang_title']); ?></strong></div>
                    <div class="s-row"><span>Верно</span><strong><?php echo intval($interview['correct_answers']); ?> / <?php echo intval($interview['total_questions']); ?></strong></div>
                </div>

                <div class="action-btns">
                    <a href="interview.php" class="start-btn">К списку тестов</a>
                </div>
            </div>
        </aside>
    </div>
</main>

<?php require_once "components/footer.php"; ?>