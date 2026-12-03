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
        SELECT m.*, r.title AS route_title, r.slug AS route_slug, el.title AS level_title
        FROM mock_interviews m
        JOIN routes r ON m.route_id = r.id
        JOIN experience_levels el ON m.experience_level_id = el.id
        WHERE m.id = ? AND m.user_id = ?
    ");
    mysqli_stmt_bind_param($stmt, "ii", $mockId, $userId);
    mysqli_stmt_execute($stmt);
    $mock = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$mock) {
        header("Location: interview.php?mode=mock");
        exit;
    }
    if ($mock['status'] === 'completed') {
        header("Location: mock_results.php?id=" . $mockId);
        exit;
    }

    $stage = intval($mock['current_stage']);
    $theoryQuestions = json_decode($mock['theory_questions_json'], true) ?: [];

    $codingTask = null;
    $codingTemplates = [];
    $codingTestCases = [];
    $sqlPreviewTables = [];
    if ($stage === 2 && !empty($mock['coding_task_id'])) {
        $cid = intval($mock['coding_task_id']);
        $codingTask = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM coding_tasks WHERE id = $cid"));
        $tplRes = mysqli_query($conn, "SELECT language_code, function_name, starter_code FROM coding_task_templates WHERE task_id = $cid AND language_code IN ('python','js','sql','web') ORDER BY FIELD(language_code, 'python','js','sql','web')");
        foreach (mysqli_fetch_all($tplRes, MYSQLI_ASSOC) as $tr) {
            $codingTemplates[$tr['language_code']] = $tr;
        }
        $tcRes = mysqli_query($conn, "SELECT id, input_json, expected_output_json, is_sample, test_order FROM coding_test_cases WHERE task_id = $cid ORDER BY test_order ASC");
        foreach (mysqli_fetch_all($tcRes, MYSQLI_ASSOC) as $tc) {
            $codingTestCases[] = [
                'id' => (int)$tc['id'],
                'order' => (int)$tc['test_order'],
                'is_sample' => (int)$tc['is_sample'] === 1,
                'args' => json_decode($tc['input_json'], true),
                'expected' => json_decode($tc['expected_output_json'], true),
                'input_raw' => $tc['input_json'],
                'expected_raw' => $tc['expected_output_json']
            ];
        }
        if ($codingTask && $codingTask['task_type'] === 'sql' && extension_loaded('pdo_sqlite')) {
            try {
                $pdo = new PDO('sqlite::memory:');
                $pdo->exec($codingTask['sql_schema']);
                $pdo->exec($codingTask['sql_seed']);
                $tbls = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tbls as $tn) {
                    $rows = $pdo->query("SELECT * FROM \"$tn\" LIMIT 8")->fetchAll(PDO::FETCH_ASSOC);
                    $cols = !empty($rows) ? array_keys($rows[0]) : [];
                    $sqlPreviewTables[] = ['name' => $tn, 'columns' => $cols, 'rows' => $rows];
                }
            } catch (Throwable $e) {}
        }
    }

    $reviewTask = null;
    $reviewBuggyLines = [];
    $reviewIssues = [];
    if ($stage === 3 && !empty($mock['review_task_id'])) {
        $rid = intval($mock['review_task_id']);
        $reviewTask = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM review_tasks WHERE id = $rid"));
        if ($reviewTask) {
            $reviewBuggyLines = explode("\n", str_replace("\r\n", "\n", $reviewTask['buggy_code']));
            $reviewIssues = json_decode($reviewTask['issues_json'], true) ?: [];
        }
    }

    $page_title = "Тех-собеседование — " . $mock['route_title'];
    $extra_css = "mockstyle.css";
    require_once "components/header.php";
?>
<?php if ($stage === 2): ?>
<link rel="stylesheet" href="taskstyle.css?v=<?php echo @filemtime('taskstyle.css') ?: 1; ?>">
<?php elseif ($stage === 3): ?>
<link rel="stylesheet" href="review_viewstyle.css?v=<?php echo @filemtime('review_viewstyle.css') ?: 1; ?>">
<?php endif; ?>

<main class="container">
    <div class="mock-page">
        <div class="mock-topbar">
            <a href="interview.php?mode=mock" class="mock-back">← К списку собеседований</a>

            <div class="mock-stepper">
                <div class="ms-item <?php echo $stage === 1 ? 'active' : ($stage > 1 ? 'done' : ''); ?>">
                    <span>01</span> Теория
                </div>
                <span class="ms-sep">→</span>
                <div class="ms-item <?php echo $stage === 2 ? 'active' : ($stage > 2 ? 'done' : ''); ?>">
                    <span>02</span> Лайвкодинг
                </div>
                <span class="ms-sep">→</span>
                <div class="ms-item <?php echo $stage === 3 ? 'active' : ''; ?>">
                    <span>03</span> Code Review
                </div>
            </div>

            <div class="mock-meta-right">
                <span class="mock-pill"><?php echo htmlspecialchars($mock['route_title']); ?> · <?php echo htmlspecialchars($mock['level_title']); ?></span>
                <span class="mock-timer" id="mock-timer">00:00</span>
            </div>
        </div>

        <div id="mock-error" class="mock-err"></div>

        <?php if ($stage === 1): ?>
            <!-- ЭТАП 1: ТЕОРИЯ -->
            <div class="mock-theory-wrap">
                <div class="mt-progress-row">
                    <span>Этап 1 из 3 • Теоретические вопросы</span>
                    <span id="mt-counter">1 / <?php echo count($theoryQuestions); ?></span>
                </div>
                <div class="mt-progress-track">
                    <div class="mt-progress-fill" id="mt-fill" style="width: <?php echo round(100 / max(1, count($theoryQuestions))); ?>%;"></div>
                </div>

                <div class="mt-card" id="mt-card"></div>

                <div class="mt-footer">
                    <button type="button" class="mock-btn secondary" id="mt-prev" onclick="prevTheoryQ()" disabled>← Назад</button>
                    <button type="button" class="mock-btn primary" id="mt-next" onclick="nextTheoryQ()">Далее →</button>
                </div>
            </div>

        <?php elseif ($stage === 2 && $codingTask): 
            $examples = json_decode($codingTask['examples_json'] ?? '[]', true) ?: [];
            $cLangs = array_keys($codingTemplates);
            $defaultCodingLang = ($mock['coding_lang'] && isset($codingTemplates[$mock['coding_lang']])) ? $mock['coding_lang'] : ($cLangs[0] ?? 'python');
            $attemptsUsed = intval($mock['coding_attempts'] ?? 0);
            $attemptsLeft = max(0, 5 - $attemptsUsed);
            $savedCodingCode = $mock['coding_code'] ?? '';
        ?>
            <!-- ЭТАП 2: ЛАЙВКОДИНГ -->
            <div class="mc-split">
                <section class="mc-card">
                    <div class="mc-desc-body">
                        <div class="task-badges" style="margin-bottom:12px;">
                            <span class="diff-pill diff-<?php echo strtolower($codingTask['difficulty']); ?>"><?php echo htmlspecialchars($codingTask['difficulty']); ?></span>
                            <span class="cat-pill"><?php echo htmlspecialchars($codingTask['category']); ?></span>
                        </div>
                        <h1><?php echo htmlspecialchars($codingTask['title']); ?></h1>
                        <div class="mc-desc-text">
                            <?php echo nl2br(preg_replace('/`([^`]+)`/', '<code>$1</code>', htmlspecialchars($codingTask['description']))); ?>
                        </div>

                        <?php if (!empty($sqlPreviewTables)): ?>
                            <div class="section-subtitle">Таблицы БД</div>
                            <?php foreach ($sqlPreviewTables as $tbl): ?>
                                <div class="sql-preview-wrap">
                                    <div class="sql-table-title"><?php echo htmlspecialchars($tbl['name']); ?></div>
                                    <div class="mini-table-scroll">
                                        <table class="mini-table">
                                            <thead><tr><?php foreach ($tbl['columns'] as $c): ?><th><?php echo htmlspecialchars($c); ?></th><?php endforeach; ?></tr></thead>
                                            <tbody>
                                                <?php foreach ($tbl['rows'] as $r): ?>
                                                    <tr><?php foreach ($r as $v): ?><td><?php echo htmlspecialchars((string)$v); ?></td><?php endforeach; ?></tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($examples)): ?>
                            <div class="section-subtitle">Примеры</div>
                            <?php foreach ($examples as $idx => $ex): ?>
                                <div class="example-box">
                                    <div><strong>Пример <?php echo $idx + 1; ?>:</strong></div>
                                    <div>Вход: <code><?php echo htmlspecialchars($ex['input'] ?? ''); ?></code></div>
                                    <div>Выход: <code><?php echo htmlspecialchars($ex['output'] ?? ''); ?></code></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                        <?php if (!empty($codingTask['constraints_text'])): ?>
                            <div class="section-subtitle">Ограничения</div>
                            <div class="constraints-box"><?php echo htmlspecialchars($codingTask['constraints_text']); ?></div>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="mc-card">
                    <div class="mc-toolbar">
                        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                            <?php if ($codingTask['task_type'] === 'web'): ?>
                                <div class="web-file-tabs">
                                    <button type="button" class="web-file-tab active" onclick="switchMockWebFile('html', this)">index.html</button>
                                    <button type="button" class="web-file-tab" onclick="switchMockWebFile('css', this)">style.css</button>
                                </div>
                                <select id="mock-lang-select" style="display:none;"><option value="web">web</option></select>
                            <?php else: ?>
                                <select id="mock-lang-select" class="lang-select" onchange="setMockLang(this.value)">
                                    <?php foreach ($cLangs as $lc): ?>
                                        <option value="<?php echo htmlspecialchars($lc); ?>" <?php echo $lc === $defaultCodingLang ? 'selected' : ''; ?>>
                                            <?php echo $lc === 'python' ? 'Python 3' : ($lc === 'js' ? 'JavaScript (ES6)' : 'SQL (SQLite)'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <span id="mc-runtime-badge" class="runtime-badge">Готово</span>
                            <span id="mc-attempts-badge" class="runtime-badge">Попыток: <?php echo $attemptsLeft; ?>/5</span>
                        </div>
                        <button type="button" class="mock-btn danger-soft" style="padding:6px 12px;font-size:12px;" onclick="skipMockCoding()">Пропустить этап</button>
                    </div>

                    <div id="mock-editor" class="mc-editor-box"></div>

                    <div class="mc-actions">
                        <button type="button" id="mc-btn-run" class="mock-btn secondary" onclick="runMockCoding('run')">Проверить на примерах</button>
                        <button type="button" id="mc-btn-submit" class="mock-btn primary" onclick="runMockCoding('submit')">Отправить решение (<?php echo $attemptsLeft; ?>/5)</button>
                    </div>

                    <div class="mc-console">
                        <?php if ($codingTask['task_type'] === 'web'): ?>
                            <iframe id="mock-web-frame" class="mc-web-frame" sandbox="allow-same-origin"></iframe>
                        <?php endif; ?>
                        <div id="mc-verdict" style="margin-bottom:8px;"></div>
                        <div id="mc-console-body"><p class="console-placeholder">Отладьте решение на примерах или нажмите «Отправить решение» (доступно 5 попыток).</p></div>
                    </div>
                </section>
            </div>

        <?php elseif ($stage === 3 && $reviewTask): 
            $rlc = $reviewTask['language_code'];
            $rLangTitle = $rlc === 'cpp' ? 'C++' : ($rlc === 'csharp' ? 'C#' : ($rlc === 'python' ? 'Python' : ($rlc === 'js' ? 'JavaScript' : 'SQL')));
            $rFileExt = $rlc === 'cpp' ? 'solution.cpp' : ($rlc === 'csharp' ? 'Service.cs' : ($rlc === 'python' ? 'app.py' : ($rlc === 'js' ? 'script.js' : 'query.sql')));
        ?>
            <!-- ЭТАП 3: CODE REVIEW -->
            <section class="rv-header-card">
                <div class="rv-title-wrap">
                    <div class="rv-badges">
                        <span class="lang-pill lang-<?php echo htmlspecialchars($rlc); ?>"><?php echo $rLangTitle; ?></span>
                        <span class="diff-pill diff-<?php echo strtolower($reviewTask['difficulty']); ?>"><?php echo htmlspecialchars($reviewTask['difficulty']); ?></span>
                        <span class="cat-pill"><?php echo htmlspecialchars($reviewTask['category']); ?></span>
                    </div>
                    <h1><?php echo htmlspecialchars($reviewTask['title']); ?></h1>
                    <p><?php echo htmlspecialchars($reviewTask['description']); ?></p>
                </div>

                <div class="rv-progress-box">
                    <span class="rv-prog-label">Найдено проблем</span>
                    <div class="rv-prog-val"><span id="mrv-found">0</span> / <?php echo count($reviewIssues); ?></div>
                    <span class="rv-prog-sub">Ошибочных кликов: <b id="mrv-mistakes">0</b></span>
                </div>
            </section>

            <div class="rv-split">
                <section class="pr-card">
                    <div class="pr-toolbar">
                        <div class="pr-tabs">
                            <button type="button" class="pr-tab active" id="mrv-tab-buggy" onclick="switchMrvTab('buggy')">Код на проверку (PR)</button>
                            <button type="button" class="pr-tab" id="mrv-tab-fixed" onclick="switchMrvTab('fixed')" disabled>Исправленный код</button>
                        </div>
                        <span class="pr-file-label"><?php echo $rFileExt; ?></span>
                    </div>
                    <div id="mrv-buggy-pane" class="pr-code-wrap"></div>
                    <div id="mrv-fixed-pane" class="fixed-code-wrap" style="display:none;">
                        <pre class="fixed-code-pre" id="mrv-fixed-pre"></pre>
                    </div>
                </section>

                <section class="inspector-card">
                    <div class="pr-toolbar">
                        <span class="pr-file-label" style="font-family:inherit;color:var(--text-primary);font-weight:700;">Инспектор ревью</span>
                        <button type="button" class="mock-btn danger-soft" style="padding:5px 11px;font-size:12px;" onclick="finishMockReview(true)">Пропустить этап</button>
                    </div>
                    <div class="inspector-body">
                        <div id="mrv-complete-slot"></div>
                        <div class="inspector-hint-banner">Кликните по строке кода слева, где видите проблему, и выберите правильную причину.</div>
                        <div class="issues-checklist" id="mrv-checklist"></div>
                        <div id="mrv-quiz-slot"></div>
                    </div>
                </section>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php if ($stage === 2): ?>
<script src="vendor/ace/ace.js"></script>
<script src="vendor/ace/ext-language_tools.js"></script>
<?php endif; ?>

<script>
const MOCK_ID = <?php echo $mockId; ?>;
const CURRENT_STAGE = <?php echo $stage; ?>;
let totalSeconds = <?php echo intval($mock['duration_sec']); ?>;

function fmtTime(sec) {
    const m = Math.floor(sec / 60).toString().padStart(2, '0');
    const s = (sec % 60).toString().padStart(2, '0');
    return `${m}:${s}`;
}
document.getElementById('mock-timer').innerText = fmtTime(totalSeconds);
setInterval(() => {
    totalSeconds++;
    document.getElementById('mock-timer').innerText = fmtTime(totalSeconds);
}, 1000);

function showMockError(msg) {
    const el = document.getElementById('mock-error');
    el.innerText = msg;
    el.style.display = 'block';
}
function hideMockError() {
    document.getElementById('mock-error').style.display = 'none';
}
function esc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

// ==========================================
// STAGE 1: ТЕОРИЯ
// ==========================================
<?php if ($stage === 1): ?>
const THEORY_QS = <?php echo json_encode($theoryQuestions, JSON_UNESCAPED_UNICODE); ?>;
let tIdx = 0;
const tPicked = {};

function renderTheoryQ() {
    hideMockError();
    const q = THEORY_QS[tIdx];
    const picked = tPicked[q.id] || [];
    const diffTxt = q.difficulty === 1 ? 'Легко' : (q.difficulty === 2 ? 'Средне' : 'Сложно');

    document.getElementById('mt-counter').innerText = `${tIdx + 1} / ${THEORY_QS.length}`;
    document.getElementById('mt-fill').style.width = Math.round(((tIdx + 1) / THEORY_QS.length) * 100) + '%';
    document.getElementById('mt-prev').disabled = (tIdx === 0);
    document.getElementById('mt-next').innerText = (tIdx === THEORY_QS.length - 1) ? 'Завершить этап 1 →' : 'Далее →';

    document.getElementById('mt-card').innerHTML = `
        <div class="mt-q-head">
            <div class="mt-q-top">
                <h2>${esc(q.question)}</h2>
                <span class="tbl-pill">${esc(diffTxt)}</span>
            </div>
            <div class="mt-q-tags">
                <span>${esc(q.lang_title)}</span>
                <span>•</span>
                <span>${esc(q.topic_title)}</span>
                <span>•</span>
                <span>${q.multiple ? 'Можно выбрать несколько' : 'Один вариант'}</span>
            </div>
        </div>
        <div class="mt-answers">
            ${q.answers.map(a => `
                <div class="mt-opt ${q.multiple ? 'multi' : ''} ${picked.includes(a.id) ? 'selected' : ''}" onclick="toggleTheoryOpt(${q.id}, ${a.id}, ${q.multiple ? 'true' : 'false'})">
                    <div class="mt-check"></div>
                    <span>${esc(a.answer)}</span>
                </div>
            `).join('')}
        </div>
    `;
}

function toggleTheoryOpt(qid, aid, isMulti) {
    hideMockError();
    let arr = tPicked[qid] ? [...tPicked[qid]] : [];
    if (!isMulti) {
        arr = [aid];
    } else {
        if (arr.includes(aid)) arr = arr.filter(x => x !== aid);
        else arr.push(aid);
    }
    tPicked[qid] = arr;
    renderTheoryQ();
}

function prevTheoryQ() {
    if (tIdx > 0) {
        tIdx--;
        renderTheoryQ();
    }
}

async function nextTheoryQ() {
    const q = THEORY_QS[tIdx];
    const picked = tPicked[q.id] || [];
    if (picked.length === 0) {
        showMockError('Выберите хотя бы один вариант ответа.');
        return;
    }

    if (tIdx < THEORY_QS.length - 1) {
        tIdx++;
        renderTheoryQ();
        return;
    }

    const btn = document.getElementById('mt-next');
    btn.disabled = true;
    btn.innerText = 'Сохранение...';
    const resp = await fetch('php/mock/mock_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ action: 'submit_theory', mock_id: MOCK_ID, answers: tPicked, duration_sec: totalSeconds })
    });
    const data = await resp.json();
    if (data.success) {
        if (data.next_stage === 4) window.location.href = `mock_results.php?id=${MOCK_ID}`;
        else location.reload();
    } else {
        btn.disabled = false;
        showMockError(data.message || 'Ошибка сохранения');
    }
}

renderTheoryQ();
<?php endif; ?>

// ==========================================
// STAGE 2: ЛАЙВКОДИНГ
// ==========================================
<?php if ($stage === 2 && $codingTask): ?>
const MC_TYPE = <?php echo json_encode($codingTask['task_type']); ?>;
const MC_TASK_ID = <?php echo intval($codingTask['id']); ?>;
const MC_TEMPLATES = <?php echo json_encode($codingTemplates, JSON_UNESCAPED_UNICODE); ?>;
const MC_TESTS = <?php echo json_encode($codingTestCases, JSON_UNESCAPED_UNICODE); ?>;
const MC_SAVED_CODE = <?php echo json_encode($savedCodingCode, JSON_UNESCAPED_UNICODE); ?>;
let mcLang = <?php echo json_encode($defaultCodingLang); ?>;
let mcAttemptsLeft = <?php echo $attemptsLeft; ?>;
let mcWebState = { html: '', css: '' };
let mcWebFile = 'html';

ace.config.set('basePath', 'vendor/ace');
ace.require('ace/ext/language_tools');
const mcEditor = ace.edit('mock-editor');
mcEditor.setShowPrintMargin(false);
mcEditor.setOptions({ fontSize: '14px', tabSize: 4, useSoftTabs: true, wrap: true, enableBasicAutocompletion: true, enableLiveAutocompletion: true });

function syncMcTheme() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    mcEditor.setTheme(isDark ? 'ace/theme/tomorrow_night_eighties' : 'ace/theme/chrome');
}
syncMcTheme();
new MutationObserver(syncMcTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

function renderMockWebPreview() {
    const frame = document.getElementById('mock-web-frame');
    if (!frame) return;
    const doc = frame.contentDocument || frame.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;padding:14px;font-family:Inter,Arial,sans-serif;background:#fff;color:#111;}${mcWebState.css}</style></head><body>${mcWebState.html}</body></html>`);
    doc.close();
}

function switchMockWebFile(file, btn) {
    document.querySelectorAll('.web-file-tab').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    mcWebFile = file;
    mcEditor.session.setMode(file === 'css' ? 'ace/mode/css' : 'ace/mode/html');
    mcEditor.setValue(mcWebState[file] || '', -1);
}

function setMockLang(lang, customCode = null) {
    mcLang = lang;
    if (lang === 'web') {
        try {
            const p = JSON.parse(customCode || MC_TEMPLATES.web?.starter_code || '{}');
            mcWebState.html = p.html || '';
            mcWebState.css = p.css || '';
        } catch (e) {}
        switchMockWebFile('html', document.querySelector('.web-file-tab.active'));
        renderMockWebPreview();
        return;
    }
    const modeMap = { python: 'ace/mode/python', js: 'ace/mode/javascript', sql: 'ace/mode/sql' };
    mcEditor.session.setMode(modeMap[lang] || 'ace/mode/text');
    mcEditor.setValue(customCode !== null && customCode !== '' ? customCode : (MC_TEMPLATES[lang]?.starter_code || ''), -1);
}

let mcWebTimer = null;
mcEditor.session.on('change', () => {
    if (MC_TYPE === 'web') {
        mcWebState[mcWebFile] = mcEditor.getValue();
        clearTimeout(mcWebTimer);
        mcWebTimer = setTimeout(renderMockWebPreview, 220);
    }
});

setMockLang(mcLang, MC_SAVED_CODE !== '' ? MC_SAVED_CODE : null);

function deepEqual(a, b) {
    if (a === b) return true;
    if (typeof a === 'number' && typeof b === 'number') return Math.abs(a - b) <= 1e-5;
    if (!a || !b || typeof a !== 'object' || typeof b !== 'object') return false;
    if (Array.isArray(a) !== Array.isArray(b)) return false;
    if (Array.isArray(a)) return a.length === b.length && a.every((v, i) => deepEqual(v, b[i]));
    const ka = Object.keys(a), kb = Object.keys(b);
    return ka.length === kb.length && ka.every(k => kb.includes(k) && deepEqual(a[k], b[k]));
}

let mcPyWorker = null, mcPyReady = false, mcPyInit = null;
function runMockPy(code, fnName, tests) {
    const baseUrl = new URL('vendor/pyodide/', document.baseURI).href;
    const ensure = () => {
        if (mcPyReady) return Promise.resolve();
        if (mcPyInit) return mcPyInit;
        document.getElementById('mc-runtime-badge').innerText = 'Загрузка Python...';
        mcPyInit = new Promise((res, rej) => {
            mcPyWorker = new Worker('js/pyodide_worker.js', { type: 'module' });
            mcPyWorker.onmessage = (e) => {
                if (e.data.type === 'ready') {
                    mcPyReady = true;
                    document.getElementById('mc-runtime-badge').innerText = 'Python 3 готов';
                    document.getElementById('mc-runtime-badge').className = 'runtime-badge ready';
                    res();
                } else if (e.data.type === 'init_error') rej(new Error(e.data.error));
            };
            mcPyWorker.postMessage({ type: 'init', baseUrl });
        });
        return mcPyInit;
    };
    return new Promise(async (resolve) => {
        try { await ensure(); } catch (err) { return resolve({ compile_error: err.message }); }
        let done = false;
        const timer = setTimeout(() => {
            if (!done) { done = true; mcPyWorker.terminate(); mcPyReady = false; mcPyInit = null; resolve({ tle: true }); }
        }, 4000);
        mcPyWorker.onmessage = (e) => {
            if (done) return;
            if (e.data.type === 'result') { done = true; clearTimeout(timer); resolve(e.data.payload); }
            else if (e.data.type === 'run_error') { done = true; clearTimeout(timer); resolve({ compile_error: e.data.error }); }
        };
        mcPyWorker.postMessage({ type: 'run', code, fnName, tests });
    });
}

function runMockJs(code, fnName, tests) {
    return new Promise((resolve) => {
        const src = `self.onmessage = function(e) {
            const { code, fnName, tests } = e.data;
            let fn;
            try { fn = new Function(code + "\\n;return typeof " + fnName + "==='function' ? " + fnName + " : null;")(); }
            catch (err) { return self.postMessage({ compile_error: err.toString() }); }
            if (typeof fn !== 'function') return self.postMessage({ compile_error: "Функция '" + fnName + "' не найдена" });
            const results = tests.map(t => {
                try { return { id: t.id, actual: fn(...JSON.parse(JSON.stringify(t.args))), error: null }; }
                catch (err) { return { id: t.id, actual: null, error: err.toString() }; }
            });
            self.postMessage({ results });
        };`;
        const url = URL.createObjectURL(new Blob([src], { type: 'application/javascript' }));
        const w = new Worker(url);
        let done = false;
        const timer = setTimeout(() => { if (!done) { done = true; w.terminate(); URL.revokeObjectURL(url); resolve({ tle: true }); } }, 2500);
        w.onmessage = (e) => { if (!done) { done = true; clearTimeout(timer); w.terminate(); URL.revokeObjectURL(url); resolve(e.data); } };
        w.postMessage({ code, fnName, tests });
    });
}

function evalMockWebSpec(doc, win, spec) {
    if (spec.type === 'exists') return !!doc.querySelector(spec.selector);
    if (spec.type === 'min_count') return doc.querySelectorAll(spec.selector).length >= spec.min;
    if (spec.type === 'has_attr') {
        const el = doc.querySelector(spec.selector);
        return !!el && el.hasAttribute(spec.attr) && (spec.attr === 'required' || (el.getAttribute(spec.attr) || '').trim() !== '');
    }
    if (spec.type === 'attr_match') {
        const e1 = doc.querySelector(spec.selector1), e2 = doc.querySelector(spec.selector2);
        return !!e1 && !!e2 && (e1.getAttribute(spec.attr1) || '').trim() !== '' && e1.getAttribute(spec.attr1) === e2.getAttribute(spec.attr2);
    }
    if (spec.type === 'style') {
        const el = doc.querySelector(spec.selector);
        return !!el && spec.values.includes(win.getComputedStyle(el).getPropertyValue(spec.prop).trim());
    }
    if (spec.type === 'style_gt') {
        const el = doc.querySelector(spec.selector);
        return !!el && (parseFloat(win.getComputedStyle(el).getPropertyValue(spec.prop)) || 0) >= spec.min;
    }
    if (spec.type === 'transition_nonzero') {
        const el = doc.querySelector(spec.selector);
        return !!el && Math.max(...win.getComputedStyle(el).transitionDuration.split(',').map(x => parseFloat(x) || 0)) > 0;
    }
    if (spec.type === 'zindex_min') {
        const el = doc.querySelector(spec.selector);
        const z = el ? parseInt(win.getComputedStyle(el).zIndex, 10) : NaN;
        return !isNaN(z) && z >= spec.min;
    }
    if (spec.type === 'rect_range') {
        const el = doc.querySelector(spec.selector);
        if (!el) return false;
        const v = Math.round(el.getBoundingClientRect()[spec.dim]);
        return v >= spec.min && v <= spec.max;
    }
    if (spec.type === 'centered_in') {
        const c = doc.querySelector(spec.container), ch = doc.querySelector(spec.child);
        if (!c || !ch) return false;
        const cr = c.getBoundingClientRect(), chr = ch.getBoundingClientRect();
        return Math.abs((chr.left + chr.width/2) - (cr.left + cr.width/2)) <= spec.tolerance && Math.abs((chr.top + chr.height/2) - (cr.top + cr.height/2)) <= spec.tolerance;
    }
    if (spec.type === 'row_layout') {
        const els = Array.from(doc.querySelectorAll(spec.selector));
        if (els.length < spec.min_count) return false;
        const r = els.map(e => e.getBoundingClientRect());
        return r.every((x, i) => i === 0 || (Math.abs(x.top - r[0].top) <= 10 && x.left >= r[i-1].right - 1));
    }
    if (spec.type === 'corner_bottom_right') {
        const c = doc.querySelector(spec.container), ch = doc.querySelector(spec.child);
        if (!c || !ch) return false;
        const cr = c.getBoundingClientRect(), chr = ch.getBoundingClientRect();
        const cx = chr.left + chr.width/2, cy = chr.top + chr.height/2;
        return cx >= cr.left + cr.width/2 && cx <= cr.right + 12 && cy >= cr.top + cr.height/2 && cy <= cr.bottom + 12;
    }
    if (spec.type === 'two_columns') {
        const l = doc.querySelector(spec.left), r = doc.querySelector(spec.right);
        if (!l || !r) return false;
        const lr = l.getBoundingClientRect(), rr = r.getBoundingClientRect();
        return rr.left >= lr.right - 2 && Math.abs(rr.top - lr.top) <= 15 && rr.width > lr.width;
    }
    if (spec.type === 'full_width_match') {
        const p = doc.querySelector(spec.parent), ch = doc.querySelector(spec.child);
        return !!p && !!ch && Math.abs(p.getBoundingClientRect().width - ch.getBoundingClientRect().width) <= 2;
    }
    if (spec.type === 'aspect_ratio') {
        const els = Array.from(doc.querySelectorAll(spec.selector));
        return els.length > 0 && els.every(el => { const r = el.getBoundingClientRect(); return r.height > 0 && Math.abs((r.width / r.height) - spec.target) <= spec.tolerance; });
    }
    return false;
}

async function runMockCoding(mode) {
    if (mode === 'submit' && mcAttemptsLeft <= 0) return;

    const btnRun = document.getElementById('mc-btn-run');
    const btnSub = document.getElementById('mc-btn-submit');
    const vBox = document.getElementById('mc-verdict');
    const cBody = document.getElementById('mc-console-body');
    btnRun.disabled = true;
    btnSub.disabled = true;
    cBody.innerHTML = '<p class="console-placeholder">Проверка...</p>';

    let status = 'Wrong Answer', passed = 0, total = MC_TESTS.length, codePayload = mcEditor.getValue();
    let isAdvancing = false;

    try {
        if (MC_TYPE === 'sql') {
            const resp = await fetch('php/coding/run_sql.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include',
                body: JSON.stringify({ task_id: MC_TASK_ID, query: codePayload, mode: 'run' })
            });
            const data = await resp.json();
            total = 1;
            if (!data.success || data.error) {
                status = 'Runtime Error';
                cBody.innerHTML = `<div class="td-error">${esc(data.error || data.message)}</div>`;
            } else {
                passed = data.passed ? 1 : 0;
                status = data.status;
                cBody.innerHTML = `<div class="td-code">${data.passed ? 'Запрос вернул верный результат!' : `Строк: ${data.rows.length}, ожидалось: ${data.expected_rows.length}`}</div>`;
            }
        } else if (MC_TYPE === 'web') {
            renderMockWebPreview();
            codePayload = JSON.stringify(mcWebState);
            const frame = document.getElementById('mock-web-frame');
            const doc = frame.contentDocument || frame.contentWindow.document;
            const win = frame.contentWindow;
            const lines = MC_TESTS.map((tc, i) => {
                const ok = evalMockWebSpec(doc, win, tc.args);
                if (ok) passed++;
                return `<div>${ok ? '✓' : '✗'} Проверка ${i+1}: ${esc(tc.args.desc)}</div>`;
            });
            status = (passed === total) ? 'Accepted' : 'Wrong Answer';
            cBody.innerHTML = `<div class="td-code">${lines.join('')}</div>`;
        } else {
            const tests = (mode === 'run') ? MC_TESTS.filter(t => t.is_sample) : MC_TESTS;
            total = tests.length;
            const fnName = MC_TEMPLATES[mcLang].function_name;
            const out = (mcLang === 'python') ? await runMockPy(codePayload, fnName, tests) : await runMockJs(codePayload, fnName, tests);
            if (out.tle) {
                status = 'Time Limit';
                cBody.innerHTML = `<div class="td-error">Превышено время выполнения</div>`;
            } else if (out.compile_error) {
                status = 'Runtime Error';
                cBody.innerHTML = `<div class="td-error">${esc(out.compile_error)}</div>`;
            } else {
                const rowsHtml = tests.map((tc, idx) => {
                    const r = out.results[idx];
                    const ok = !r.error && deepEqual(r.actual, tc.expected);
                    if (ok) passed++;
                    return `<div>${ok ? '✓' : '✗'} Тест ${idx+1}: ${r.error ? esc(r.error) : (ok ? 'OK' : 'Неверный вывод: ' + esc(JSON.stringify(r.actual)))}</div>`;
                });
                status = (passed === total) ? 'Accepted' : (out.results.some(r => r.error) ? 'Runtime Error' : 'Wrong Answer');
                cBody.innerHTML = `<div class="td-code">${rowsHtml.join('')}</div>`;
            }
        }

        vBox.innerHTML = `<span class="verdict-pill ${status === 'Accepted' ? 'verdict-accepted' : 'verdict-failed'}">${status} • ${passed}/${total}</span>`;

        if (mode === 'submit') {
            const save = await fetch('php/mock/mock_api.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include',
                body: JSON.stringify({
                    action: 'submit_coding', mock_id: MOCK_ID,
                    language_code: mcLang, code: codePayload, status,
                    passed_tests: passed, total_tests: total, duration_sec: totalSeconds
                })
            });
            const sRes = await save.json();
            if (sRes.success) {
                mcAttemptsLeft = sRes.attempts_left;
                document.getElementById('mc-attempts-badge').innerText = `Попыток: ${mcAttemptsLeft}/5`;
                btnSub.innerText = `Отправить решение (${mcAttemptsLeft}/5)`;

                if (sRes.advance) {
                    isAdvancing = true;
                    const msg = (status === 'Accepted')
                        ? '✓ Все тесты пройдены! Переход к Code Review...'
                        : 'Попытки исчерпаны (5/5). Переход к Code Review...';
                    vBox.innerHTML += ` <span style="font-size:12.5px;color:var(--text-muted);margin-left:8px;">${msg}</span>`;
                    setTimeout(() => {
                        if (sRes.next_stage === 4) window.location.href = `mock_results.php?id=${MOCK_ID}`;
                        else location.reload();
                    }, 1100);
                    return;
                } else {
                    vBox.innerHTML += ` <span style="font-size:12.5px;color:var(--warning);margin-left:8px;">Не принято — исправьте код (осталось попыток: ${mcAttemptsLeft})</span>`;
                }
            }
        }
    } finally {
        if (!isAdvancing) {
            btnRun.disabled = false;
            btnSub.disabled = (mcAttemptsLeft <= 0);
        }
    }
}

async function skipMockCoding() {
    if (!confirm('Пропустить задачу кодинга (за этап будет 0 баллов)?')) return;
    const save = await fetch('php/mock/mock_api.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include',
        body: JSON.stringify({
            action: 'submit_coding', mock_id: MOCK_ID,
            language_code: mcLang, code: '', status: 'Skipped',
            passed_tests: 0, total_tests: MC_TESTS.length, duration_sec: totalSeconds
        })
    });
    const sRes = await save.json();
    if (sRes.success) {
        if (sRes.next_stage === 4) window.location.href = `mock_results.php?id=${MOCK_ID}`;
        else location.reload();
    }
}
<?php endif; ?>

// ==========================================
// STAGE 3: CODE REVIEW
// ==========================================
<?php if ($stage === 3 && $reviewTask): ?>
const MRV_LANG = <?php echo json_encode($reviewTask['language_code']); ?>;
const MRV_BUGGY = <?php echo json_encode($reviewBuggyLines, JSON_UNESCAPED_UNICODE); ?>;
const MRV_FIXED = <?php echo json_encode($reviewTask['fixed_code'], JSON_UNESCAPED_UNICODE); ?>;
const MRV_ISSUES = <?php echo json_encode($reviewIssues, JSON_UNESCAPED_UNICODE); ?>;

let mrvSolved = new Set();
let mrvActiveLine = null;
let mrvMistakes = 0;
let mrvWrongLines = new Set();
let mrvShuffled = {};

function highlightMrvLine(line, lang) {
    let commentPart = '\\/\\/.*$';
    if (lang === 'python') commentPart = '#.*$';
    else if (lang === 'sql') commentPart = '--.*$';
    const kw = 'int|void|bool|char|double|float|auto|const|virtual|override|default|public|private|class|struct|return|if|else|for|while|foreach|using|async|await|var|new|delete|nullptr|true|false|def|lambda|import|in|not|and|or|try|except|with|as|pass|None|True|False|function|let|typeof|SELECT|FROM|WHERE|AND|OR|GROUP|BY|HAVING|ORDER|ASC|DESC|UNION|ALL|NOT|IN|EXISTS|NULL|IS|UPDATE|SET|BEGIN|COMMIT|AS|SUM|YEAR';
    const regex = new RegExp(`(${commentPart}|"(?:\\\\.|[^"\\\\])*"|'(?:\\\\.|[^'\\\\])*'|\\b(?:${kw})\\b|\\b\\d+\\b)`, 'g');
    let out = '', last = 0, m;
    while ((m = regex.exec(line)) !== null) {
        if (m.index > last) out += esc(line.slice(last, m.index));
        const tok = m[0];
        let cls = 'tok-num';
        if ((lang === 'python' && tok.startsWith('#')) || (lang === 'sql' && tok.startsWith('--')) || (lang !== 'python' && lang !== 'sql' && tok.startsWith('//'))) cls = 'tok-com';
        else if (tok.startsWith('"') || tok.startsWith("'")) cls = 'tok-str';
        else if (!/^\d+$/.test(tok)) cls = 'tok-kw';
        out += `<span class="${cls}">${esc(tok)}</span>`;
        last = regex.lastIndex;
    }
    return (out + esc(line.slice(last))) || '&nbsp;';
}

function getMrvIssue(lineNum) {
    return MRV_ISSUES.find(iss => iss.lines.includes(lineNum)) || null;
}

function renderMrvCode() {
    const pane = document.getElementById('mrv-buggy-pane');
    pane.innerHTML = '';
    MRV_BUGGY.forEach((lineText, idx) => {
        const ln = idx + 1;
        const iss = getMrvIssue(ln);
        const isSolved = iss && mrvSolved.has(iss.id);
        const row = document.createElement('div');
        row.className = 'pr-line' + (mrvActiveLine === ln ? ' active-line' : '') + (isSolved ? ' found-line' : '');
        row.innerHTML = `<span class="pr-ln">${ln}</span><span class="pr-code-text">${highlightMrvLine(lineText, MRV_LANG)}</span>`;
        row.onclick = () => onMrvLineClick(ln, row);
        pane.appendChild(row);
        if (isSolved && Math.max(...iss.lines) === ln) {
            const c = document.createElement('div');
            c.className = 'inline-comment';
            c.innerHTML = `<strong>✓ ${esc(iss.title)}</strong><span>${esc(iss.options[iss.correct_index])}</span>`;
            pane.appendChild(c);
        }
    });
}

function renderMrvChecklist() {
    const box = document.getElementById('mrv-checklist');
    box.innerHTML = MRV_ISSUES.map((iss, idx) => {
        const done = mrvSolved.has(iss.id);
        return `<div class="issue-chip ${done ? 'done' : ''}"><span>${done ? '✓ ' + esc(iss.title) : `Проблема #${idx + 1}: не найдена`}</span><span>${done ? 'Найдено' : 'В поиске'}</span></div>`;
    }).join('');
    document.getElementById('mrv-found').innerText = mrvSolved.size;
    document.getElementById('mrv-mistakes').innerText = mrvMistakes;
}

function onMrvLineClick(ln) {
    mrvActiveLine = ln;
    const iss = getMrvIssue(ln);
    const slot = document.getElementById('mrv-quiz-slot');
    renderMrvCode();

    if (!iss) {
        if (!mrvWrongLines.has(ln)) { mrvWrongLines.add(ln); mrvMistakes++; renderMrvChecklist(); }
        slot.innerHTML = `<div class="quiz-box"><span class="quiz-line-tag">Строка ${ln}</span><div class="quiz-feedback err">На этой строке проблем нет.</div></div>`;
        return;
    }
    if (mrvSolved.has(iss.id)) {
        slot.innerHTML = `<div class="quiz-box"><span class="quiz-line-tag">Строка ${ln}</span><div class="quiz-feedback ok">Проблема уже найдена: ${esc(iss.title)}</div></div>`;
        return;
    }
    if (!mrvShuffled[iss.id]) {
        const arr = iss.options.map((text, idx) => ({ text, ok: idx === iss.correct_index }));
        for (let i = arr.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [arr[i], arr[j]] = [arr[j], arr[i]]; }
        mrvShuffled[iss.id] = arr;
    }
    slot.innerHTML = `
        <div class="quiz-box">
            <span class="quiz-line-tag">Строка ${ln}</span>
            <div class="quiz-question">${esc(iss.question)}</div>
            <div class="quiz-options" id="mrv-opts"></div>
            <div id="mrv-fb"></div>
        </div>`;
    const list = document.getElementById('mrv-opts');
    mrvShuffled[iss.id].forEach(o => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'quiz-opt-btn';
        b.innerText = o.text;
        b.onclick = () => {
            if (!o.ok) {
                b.classList.add('opt-wrong'); b.disabled = true; mrvMistakes++; renderMrvChecklist();
                document.getElementById('mrv-fb').innerHTML = `<div class="quiz-feedback err">Неверно, попробуйте другой вариант.</div>`;
                return;
            }
            b.classList.add('opt-right');
            document.querySelectorAll('.quiz-opt-btn').forEach(x => x.disabled = true);
            mrvSolved.add(iss.id);
            document.getElementById('mrv-fb').innerHTML = `<div class="quiz-feedback ok">Верно!</div>`;
            renderMrvCode(); renderMrvChecklist();
            if (mrvSolved.size === MRV_ISSUES.length) {
                document.getElementById('mrv-tab-fixed').disabled = false;
                document.getElementById('mrv-fixed-pre').innerHTML = MRV_FIXED.split('\n').map(l => highlightMrvLine(l, MRV_LANG)).join('\n');
                document.getElementById('mrv-complete-slot').innerHTML = `
                    <div class="rv-complete-banner">
                        <h3>Все проблемы найдены!</h3>
                        <p>Нажмите кнопку ниже, чтобы завершить собеседование и получить итоговый отчёт.</p>
                        <button type="button" class="rv-action-btn primary" onclick="finishMockReview(false)">Завершить и открыть отчёт →</button>
                    </div>`;
            }
        };
        list.appendChild(b);
    });
}

function switchMrvTab(tab) {
    const fb = document.getElementById('mrv-tab-fixed');
    if (tab === 'fixed' && fb.disabled) return;
    document.getElementById('mrv-tab-buggy').classList.toggle('active', tab === 'buggy');
    fb.classList.toggle('active', tab === 'fixed');
    document.getElementById('mrv-buggy-pane').style.display = tab === 'buggy' ? 'block' : 'none';
    document.getElementById('mrv-fixed-pane').style.display = tab === 'fixed' ? 'block' : 'none';
}

async function finishMockReview(skipped) {
    if (skipped && !confirm('Пропустить Code Review (за этап будет 0 баллов)?')) return;
    const total = MRV_ISSUES.length;
    const accuracy = skipped ? 0 : Math.max(20, Math.round((total / (total + mrvMistakes)) * 100));
    const resp = await fetch('php/mock/mock_api.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, credentials: 'include',
        body: JSON.stringify({ action: 'submit_review', mock_id: MOCK_ID, skipped, accuracy, mistakes_count: mrvMistakes, duration_sec: totalSeconds })
    });
    const data = await resp.json();
    if (data.success) window.location.href = `mock_results.php?id=${MOCK_ID}`;
}

renderMrvCode();
renderMrvChecklist();
<?php endif; ?>
</script>

<?php require_once "components/footer.php"; ?>