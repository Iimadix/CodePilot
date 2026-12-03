<?php
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    $reviewId = intval($_GET['id'] ?? 0);
    $userId = intval($_SESSION['user']['id'] ?? 0);

    $stmt = mysqli_prepare($conn, "SELECT * FROM review_tasks WHERE id = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt, "i", $reviewId);
    mysqli_stmt_execute($stmt);
    $task = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$task) {
        header("Location: code_review.php");
        exit;
    }

    $prevRes = mysqli_query($conn, "SELECT id FROM review_tasks WHERE is_active = 1 AND id < $reviewId ORDER BY id DESC LIMIT 1");
    $prevTask = mysqli_fetch_assoc($prevRes);
    $nextRes = mysqli_query($conn, "SELECT id FROM review_tasks WHERE is_active = 1 AND id > $reviewId ORDER BY id ASC LIMIT 1");
    $nextTask = mysqli_fetch_assoc($nextRes);

    $savedProgress = null;
    if ($userId > 0) {
        $stmtP = mysqli_prepare($conn, "SELECT accuracy, mistakes_count FROM review_progress WHERE user_id = ? AND review_id = ?");
        mysqli_stmt_bind_param($stmtP, "ii", $userId, $reviewId);
        mysqli_stmt_execute($stmtP);
        $savedProgress = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtP));
    }

    $lc = $task['language_code'];
    $langTitle = $lc === 'cpp' ? 'C++' : ($lc === 'csharp' ? 'C#' : ($lc === 'python' ? 'Python' : ($lc === 'js' ? 'JavaScript' : 'SQL')));
    $fileExt = $lc === 'cpp' ? 'solution.cpp' : ($lc === 'csharp' ? 'Service.cs' : ($lc === 'python' ? 'app.py' : ($lc === 'js' ? 'script.js' : 'query.sql')));

    $buggyLines = explode("\n", str_replace("\r\n", "\n", $task['buggy_code']));
    $issues = json_decode($task['issues_json'], true) ?: [];

    $page_title = "CodePilot - Code Review: " . $task['title'];
    $extra_css = "review_viewstyle.css";
    require_once "components/header.php";
?>

<main class="container">
    <div class="rv-workspace">
        <div class="rv-topbar">
            <a href="code_review.php" class="back-link">← К списку кейсов</a>
            <div class="rv-topbar-right">
                <?php if ($prevTask): ?>
                    <a href="review_view.php?id=<?php echo $prevTask['id']; ?>" class="rv-nav-btn">← Предыдущий</a>
                <?php endif; ?>
                <?php if ($nextTask): ?>
                    <a href="review_view.php?id=<?php echo $nextTask['id']; ?>" class="rv-nav-btn">Следующий →</a>
                <?php endif; ?>
            </div>
        </div>

        <section class="rv-header-card">
            <div class="rv-title-wrap">
                <div class="rv-badges">
                    <span class="lang-pill lang-<?php echo htmlspecialchars($lc); ?>"><?php echo $langTitle; ?></span>
                    <span class="diff-pill diff-<?php echo strtolower($task['difficulty']); ?>"><?php echo htmlspecialchars($task['difficulty']); ?></span>
                    <span class="cat-pill"><?php echo htmlspecialchars($task['category']); ?></span>
                </div>
                <h1><?php echo $task['id']; ?>. <?php echo htmlspecialchars($task['title']); ?></h1>
                <p><?php echo htmlspecialchars($task['description']); ?></p>
            </div>

            <div class="rv-progress-box">
                <span class="rv-prog-label">Найдено проблем</span>
                <div class="rv-prog-val"><span id="found-count">0</span> / <?php echo count($issues); ?></div>
                <span class="rv-prog-sub">
                    Ошибочных кликов: <b id="mistakes-count">0</b>
                    <?php if ($savedProgress): ?>
                        • Лучший результат: <b><?php echo $savedProgress['accuracy']; ?>%</b>
                    <?php endif; ?>
                </span>
            </div>
        </section>

        <div class="rv-split">
            <section class="pr-card">
                <div class="pr-toolbar">
                    <div class="pr-tabs">
                        <button type="button" class="pr-tab active" id="tab-btn-buggy" onclick="switchCodeTab('buggy')">Код на проверку (PR)</button>
                        <button type="button" class="pr-tab" id="tab-btn-fixed" onclick="switchCodeTab('fixed')" disabled title="Откроется после нахождения всех проблем">Исправленный код (Стало)</button>
                    </div>
                    <span class="pr-file-label"><?php echo $fileExt; ?></span>
                </div>

                <div id="pr-buggy-pane" class="pr-code-wrap"></div>

                <div id="pr-fixed-pane" class="fixed-code-wrap" style="display: none;">
                    <pre class="fixed-code-pre" id="fixed-code-pre"></pre>
                    <div class="explanation-box">
                        <strong>Итоговый разбор</strong>
                        <?php echo nl2br(htmlspecialchars($task['explanation'])); ?>
                    </div>
                </div>
            </section>

            <section class="inspector-card">
                <div class="pr-toolbar">
                    <span class="pr-file-label" style="font-family: inherit; color: var(--text-primary); font-weight: 700;">Инспектор ревью</span>
                    <button type="button" class="rv-action-btn secondary" style="padding: 5px 12px; font-size: 12px;" onclick="resetReview()">Начать заново</button>
                </div>

                <div class="inspector-body">
                    <div id="complete-banner-slot"></div>

                    <div class="inspector-hint-banner" id="inspector-intro">
                        Кликните по строке кода слева, в которой видите ошибку, уязвимость или проблему производительности.
                    </div>

                    <div class="issues-checklist" id="issues-checklist"></div>

                    <div id="quiz-slot"></div>
                </div>
            </section>
        </div>
    </div>
</main>

<script>
const REVIEW_ID = <?php echo $reviewId; ?>;
const LANG_CODE = <?php echo json_encode($lc); ?>;
const IS_LOGGED_IN = <?php echo $userId > 0 ? 'true' : 'false'; ?>;
const NEXT_TASK_ID = <?php echo $nextTask ? intval($nextTask['id']) : 'null'; ?>;
const BUGGY_LINES = <?php echo json_encode($buggyLines, JSON_UNESCAPED_UNICODE); ?>;
const FIXED_CODE = <?php echo json_encode($task['fixed_code'], JSON_UNESCAPED_UNICODE); ?>;
const ISSUES = <?php echo json_encode($issues, JSON_UNESCAPED_UNICODE); ?>;

let solvedIssueIds = new Set();
let activeLine = null;
let mistakesCount = 0;
let wrongCleanLinesClicked = new Set();
let completedSaved = false;
let shuffledOptionsMap = {};

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function highlightLine(line, lang) {
    let commentPart = '\\/\\/.*$';
    if (lang === 'python') commentPart = '#.*$';
    else if (lang === 'sql') commentPart = '--.*$';

    const kw = 'int|void|bool|char|double|float|auto|const|virtual|override|default|public|private|class|struct|return|if|else|for|while|foreach|using|async|await|var|new|delete|nullptr|true|false|def|lambda|import|in|not|and|or|try|except|with|as|pass|None|True|False|function|let|typeof|SELECT|FROM|WHERE|AND|OR|GROUP|BY|HAVING|ORDER|ASC|DESC|UNION|ALL|NOT|IN|EXISTS|NULL|IS|UPDATE|SET|BEGIN|COMMIT|AS|SUM|YEAR';
    const regex = new RegExp(`(${commentPart}|"(?:\\\\.|[^"\\\\])*"|'(?:\\\\.|[^'\\\\])*'|\\b(?:${kw})\\b|\\b\\d+\\b)`, 'g');

    let out = '';
    let lastIdx = 0;
    let match;
    while ((match = regex.exec(line)) !== null) {
        if (match.index > lastIdx) {
            out += escapeHtml(line.slice(lastIdx, match.index));
        }
        const tok = match[0];
        let cls = 'tok-num';
        if ((lang === 'python' && tok.startsWith('#')) ||
            (lang === 'sql' && tok.startsWith('--')) ||
            (lang !== 'python' && lang !== 'sql' && tok.startsWith('//'))) {
            cls = 'tok-com';
        } else if (tok.startsWith('"') || tok.startsWith("'")) {
            cls = 'tok-str';
        } else if (!/^\d+$/.test(tok)) {
            cls = 'tok-kw';
        }
        out += `<span class="${cls}">${escapeHtml(tok)}</span>`;
        lastIdx = regex.lastIndex;
    }
    if (lastIdx < line.length) {
        out += escapeHtml(line.slice(lastIdx));
    }
    return out || '&nbsp;';
}

function getIssueForLine(lineNum) {
    return ISSUES.find(iss => iss.lines.includes(lineNum)) || null;
}

function getShuffledOptions(issue) {
    if (shuffledOptionsMap[issue.id]) return shuffledOptionsMap[issue.id];
    const items = issue.options.map((text, idx) => ({
        text,
        isCorrect: idx === issue.correct_index
    }));
    for (let i = items.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [items[i], items[j]] = [items[j], items[i]];
    }
    shuffledOptionsMap[issue.id] = items;
    return items;
}

function renderCodeLines() {
    const pane = document.getElementById('pr-buggy-pane');
    pane.innerHTML = '';

    BUGGY_LINES.forEach((lineText, idx) => {
        const lineNum = idx + 1;
        const issue = getIssueForLine(lineNum);
        const isSolvedLine = issue && solvedIssueIds.has(issue.id);

        const row = document.createElement('div');
        row.className = 'pr-line';
        row.dataset.line = lineNum;
        if (activeLine === lineNum) row.classList.add('active-line');
        if (isSolvedLine) row.classList.add('found-line');

        row.innerHTML = `<span class="pr-ln">${lineNum}</span><span class="pr-code-text">${highlightLine(lineText, LANG_CODE)}</span>`;
        row.onclick = () => onLineClick(lineNum, row);
        pane.appendChild(row);

        // Показываем прикреплённый комментарий под последней строкой найденной проблемы
        if (isSolvedLine && Math.max(...issue.lines) === lineNum) {
            const comment = document.createElement('div');
            comment.className = 'inline-comment';
            comment.innerHTML = `<strong>✓ ${escapeHtml(issue.title)}</strong><span>${escapeHtml(issue.options[issue.correct_index])}</span>`;
            pane.appendChild(comment);
        }
    });
}

function renderChecklist() {
    const box = document.getElementById('issues-checklist');
    box.innerHTML = '';
    ISSUES.forEach((iss, idx) => {
        const done = solvedIssueIds.has(iss.id);
        const chip = document.createElement('div');
        chip.className = 'issue-chip' + (done ? ' done' : '');
        chip.innerHTML = `<span>${done ? '✓ ' + escapeHtml(iss.title) : `Проблема #${idx + 1}: не найдена`}</span><span>${done ? 'Найдено' : 'В поиске'}</span>`;
        box.appendChild(chip);
    });

    document.getElementById('found-count').innerText = solvedIssueIds.size;
    document.getElementById('mistakes-count').innerText = mistakesCount;
}

function onLineClick(lineNum, rowEl) {
    activeLine = lineNum;
    const issue = getIssueForLine(lineNum);
    const quizSlot = document.getElementById('quiz-slot');

    renderCodeLines();

    if (!issue) {
        if (!wrongCleanLinesClicked.has(lineNum)) {
            wrongCleanLinesClicked.add(lineNum);
            mistakesCount++;
            renderChecklist();
        }
        const clickedRow = document.querySelector(`.pr-line[data-line="${lineNum}"]`);
        if (clickedRow) {
            clickedRow.classList.add('wrong-flash');
            setTimeout(() => clickedRow.classList.remove('wrong-flash'), 600);
        }
        quizSlot.innerHTML = `
            <div class="quiz-box">
                <span class="quiz-line-tag">Строка ${lineNum}</span>
                <div class="quiz-feedback err">На этой строке критических проблем не обнаружено. Проверьте другие участки кода.</div>
            </div>
        `;
        return;
    }

    if (solvedIssueIds.has(issue.id)) {
        quizSlot.innerHTML = `
            <div class="quiz-box">
                <span class="quiz-line-tag">Строка ${lineNum}</span>
                <div class="quiz-feedback ok">Эта проблема уже найдена: ${escapeHtml(issue.title)}</div>
            </div>
        `;
        return;
    }

    const opts = getShuffledOptions(issue);
    quizSlot.innerHTML = `
        <div class="quiz-box">
            <span class="quiz-line-tag">Замечание к строке ${lineNum}</span>
            <div class="quiz-question">${escapeHtml(issue.question)}</div>
            <div class="quiz-options" id="quiz-options-list"></div>
            <div id="quiz-fb-slot"></div>
            <button type="button" class="hint-toggle-btn" onclick="toggleIssueHint()">Показать подсказку</button>
            <div id="issue-hint-box" class="hint-text-box" style="display: none;">${escapeHtml(issue.hint)}</div>
        </div>
    `;

    const optsList = document.getElementById('quiz-options-list');
    opts.forEach((opt) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'quiz-opt-btn';
        btn.innerText = opt.text;
        btn.onclick = () => handleOptionPick(btn, opt.isCorrect, issue);
        optsList.appendChild(btn);
    });
}

function toggleIssueHint() {
    const box = document.getElementById('issue-hint-box');
    box.style.display = box.style.display === 'none' ? 'block' : 'none';
}

async function handleOptionPick(btn, isCorrect, issue) {
    const fbSlot = document.getElementById('quiz-fb-slot');
    if (!isCorrect) {
        btn.classList.add('opt-wrong');
        btn.disabled = true;
        mistakesCount++;
        renderChecklist();
        fbSlot.innerHTML = `<div class="quiz-feedback err">Неверно. Подумайте ещё и выберите другой вариант.</div>`;
        return;
    }

    btn.classList.add('opt-right');
    document.querySelectorAll('.quiz-opt-btn').forEach(b => b.disabled = true);
    solvedIssueIds.add(issue.id);
    fbSlot.innerHTML = `<div class="quiz-feedback ok">Верно! Замечание добавлено к Pull Request.</div>`;

    renderCodeLines();
    renderChecklist();

    if (solvedIssueIds.size === ISSUES.length) {
        await finishReview();
    }
}

async function finishReview() {
    const total = ISSUES.length;
    const accuracy = Math.max(20, Math.round((total / (total + mistakesCount)) * 100));

    const fixedBtn = document.getElementById('tab-btn-fixed');
    fixedBtn.disabled = false;
    fixedBtn.title = '';

    document.getElementById('fixed-code-pre').innerHTML = FIXED_CODE
        .split('\n')
        .map(l => highlightLine(l, LANG_CODE))
        .join('\n');

    const bannerSlot = document.getElementById('complete-banner-slot');
    const nextLink = NEXT_TASK_ID ? `<a href="review_view.php?id=${NEXT_TASK_ID}" class="rv-action-btn primary">Следующий кейс →</a>` : '';
    bannerSlot.innerHTML = `
        <div class="rv-complete-banner">
            <h3>Code Review пройдено!</h3>
            <p>Вы нашли все проблемы в коде. Точность: <b>${accuracy}%</b> (ошибок: ${mistakesCount}). Теперь во вкладке «Исправленный код (Стало)» можно изучить эталонное решение.</p>
            <div class="rv-complete-actions">
                <button type="button" class="rv-action-btn secondary" onclick="switchCodeTab('fixed')">Смотреть исправленный код</button>
                ${nextLink}
            </div>
        </div>
    `;

    if (IS_LOGGED_IN && !completedSaved) {
        completedSaved = true;
        await fetch('php/review/save_review.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({
                review_id: REVIEW_ID,
                mistakes_count: mistakesCount,
                accuracy: accuracy
            })
        });
    }
}

function switchCodeTab(tab) {
    const buggyBtn = document.getElementById('tab-btn-buggy');
    const fixedBtn = document.getElementById('tab-btn-fixed');
    const buggyPane = document.getElementById('pr-buggy-pane');
    const fixedPane = document.getElementById('pr-fixed-pane');

    if (tab === 'fixed' && fixedBtn.disabled) return;

    buggyBtn.classList.toggle('active', tab === 'buggy');
    fixedBtn.classList.toggle('active', tab === 'fixed');
    buggyPane.style.display = tab === 'buggy' ? 'block' : 'none';
    fixedPane.style.display = tab === 'fixed' ? 'block' : 'none';
}

function resetReview() {
    solvedIssueIds = new Set();
    activeLine = null;
    mistakesCount = 0;
    wrongCleanLinesClicked = new Set();
    completedSaved = false;
    shuffledOptionsMap = {};
    document.getElementById('complete-banner-slot').innerHTML = '';
    document.getElementById('quiz-slot').innerHTML = '';
    const fixedBtn = document.getElementById('tab-btn-fixed');
    fixedBtn.disabled = true;
    switchCodeTab('buggy');
    renderCodeLines();
    renderChecklist();
}

renderCodeLines();
renderChecklist();
</script>

<?php require_once "components/footer.php"; ?>