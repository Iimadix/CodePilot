<?php
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    $taskId = intval($_GET['id'] ?? 0);
    $userId = intval($_SESSION['user']['id'] ?? 0);

    $stmt = mysqli_prepare($conn, "SELECT * FROM coding_tasks WHERE id = ? AND is_active = 1");
    mysqli_stmt_bind_param($stmt, "i", $taskId);
    mysqli_stmt_execute($stmt);
    $task = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$task) {
        header("Location: coding.php");
        exit;
    }

    $stmtTpl = mysqli_prepare(
        $conn,
        "SELECT language_code, function_name, starter_code
         FROM coding_task_templates
         WHERE task_id = ? AND language_code IN ('python', 'js', 'sql', 'web')
         ORDER BY FIELD(language_code, 'python', 'js', 'sql', 'web')"
    );
    mysqli_stmt_bind_param($stmtTpl, "i", $taskId);
    mysqli_stmt_execute($stmtTpl);
    $templatesRaw = mysqli_fetch_all(mysqli_stmt_get_result($stmtTpl), MYSQLI_ASSOC);

    $templates = [];
    foreach ($templatesRaw as $row) {
        $templates[$row['language_code']] = $row;
    }

    $stmtTc = mysqli_prepare($conn, "SELECT id, input_json, expected_output_json, is_sample, test_order FROM coding_test_cases WHERE task_id = ? ORDER BY test_order ASC");
    mysqli_stmt_bind_param($stmtTc, "i", $taskId);
    mysqli_stmt_execute($stmtTc);
    $testCasesRaw = mysqli_fetch_all(mysqli_stmt_get_result($stmtTc), MYSQLI_ASSOC);

    $testCases = [];
    foreach ($testCasesRaw as $tc) {
        $testCases[] = [
            'id' => (int)$tc['id'],
            'order' => (int)$tc['test_order'],
            'is_sample' => (int)$tc['is_sample'] === 1,
            'args' => json_decode($tc['input_json'], true),
            'expected' => json_decode($tc['expected_output_json'], true),
            'input_raw' => $tc['input_json'],
            'expected_raw' => $tc['expected_output_json']
        ];
    }

    $prevRes = mysqli_query($conn, "SELECT id FROM coding_tasks WHERE is_active = 1 AND id < $taskId ORDER BY id DESC LIMIT 1");
    $prevTask = mysqli_fetch_assoc($prevRes);
    $nextRes = mysqli_query($conn, "SELECT id FROM coding_tasks WHERE is_active = 1 AND id > $taskId ORDER BY id ASC LIMIT 1");
    $nextTask = mysqli_fetch_assoc($nextRes);

    $submissions = [];
    $isSolved = false;
    if ($userId > 0) {
        $stmtSub = mysqli_prepare($conn, "SELECT id, language_code, status, passed_tests, total_tests, execution_ms, code, created_at FROM coding_submissions WHERE user_id = ? AND task_id = ? ORDER BY id DESC LIMIT 20");
        mysqli_stmt_bind_param($stmtSub, "ii", $userId, $taskId);
        mysqli_stmt_execute($stmtSub);
        $subRows = mysqli_fetch_all(mysqli_stmt_get_result($stmtSub), MYSQLI_ASSOC);
        foreach ($subRows as $sr) {
            if ($sr['status'] === 'Accepted') $isSolved = true;
            $sr['created_at'] = date('d.m.Y H:i', strtotime($sr['created_at']));
            $submissions[] = $sr;
        }
        if (!$isSolved) {
            $chkAcc = mysqli_prepare($conn, "SELECT 1 FROM coding_submissions WHERE user_id = ? AND task_id = ? AND status = 'Accepted' LIMIT 1");
            mysqli_stmt_bind_param($chkAcc, "ii", $userId, $taskId);
            mysqli_stmt_execute($chkAcc);
            if (mysqli_num_rows(mysqli_stmt_get_result($chkAcc)) > 0) {
                $isSolved = true;
            }
        }
    }

    $sqlPreviewTables = [];
    if ($task['task_type'] === 'sql' && extension_loaded('pdo_sqlite')) {
        try {
            $pdo = new PDO('sqlite::memory:');
            $pdo->exec($task['sql_schema']);
            $pdo->exec($task['sql_seed']);
            $tblStmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
            $tblNames = $tblStmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tblNames as $tName) {
                $rStmt = $pdo->query("SELECT * FROM \"$tName\" LIMIT 10");
                $rows = $rStmt->fetchAll(PDO::FETCH_ASSOC);
                $cols = !empty($rows) ? array_keys($rows[0]) : [];
                $sqlPreviewTables[] = ['name' => $tName, 'columns' => $cols, 'rows' => $rows];
            }
        } catch (Throwable $e) {
            $sqlPreviewTables = [];
        }
    }

    function formatTaskDescription($text) {
        $escaped = htmlspecialchars($text);
        $formatted = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
        return nl2br($formatted);
    }

    function formatSubCodeForHtml($lang, $code) {
        if ($lang === 'web') {
            $parsed = json_decode($code, true);
            if (is_array($parsed)) {
                return "<!-- HTML -->\n" . ($parsed['html'] ?? '') . "\n\n/* CSS */\n" . ($parsed['css'] ?? '');
            }
        }
        return $code;
    }

    $examples = json_decode($task['examples_json'] ?? '[]', true) ?: [];
    $hints = json_decode($task['hints_json'] ?? '[]', true) ?: [];
    $availableLangs = array_keys($templates);
    $defaultLang = $availableLangs[0] ?? ($task['task_type'] === 'sql' ? 'sql' : ($task['task_type'] === 'web' ? 'web' : 'python'));
    $sampleOneRaw = $testCases[0]['input_raw'] ?? '[]';

    $page_title = "CodePilot - " . $task['title'];
    $extra_css = "taskstyle.css";
    require_once "components/header.php";
?>

<script>document.body.classList.add('ide-body');</script>

<main class="container task-ide-main">
    <div class="task-workspace">
        <div class="task-topbar">
            <a href="coding.php" id="back-to-coding" class="back-link">← К списку задач</a>
            <div class="task-topbar-right">
                <div class="task-timer" id="task-timer">00:00</div>
                <div class="task-nav-pills">
                    <?php if ($prevTask): ?>
                        <a href="task.php?id=<?php echo $prevTask['id']; ?>" class="nav-task-btn">← Предыдущая</a>
                    <?php endif; ?>
                    <?php if ($nextTask): ?>
                        <a href="task.php?id=<?php echo $nextTask['id']; ?>" class="nav-task-btn">Следующая →</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="ide-split" id="ide-split">
            <!-- ЛЕВАЯ ПАНЕЛЬ -->
            <section class="panel-card ide-left" id="ide-left">
                <div class="panel-tabs">
                    <button class="panel-tab active" onclick="switchLeftTab('desc', this)">Условие</button>
                    <button class="panel-tab" onclick="switchLeftTab('subs', this)">
                        Отправленные (<span id="subs-count"><?php echo count($submissions); ?></span>)
                    </button>
                    <button class="panel-tab" id="tab-btn-solutions" onclick="switchLeftTab('solutions', this)">
                        Решения
                        <span class="tab-lock-icon" id="sol-lock-icon" style="<?php echo $isSolved ? 'display:none;' : ''; ?>">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        </span>
                    </button>
                </div>

                <div class="panel-body" id="tab-desc">
                    <h1 class="task-title-h1"><?php echo $task['id']; ?>. <?php echo htmlspecialchars($task['title']); ?></h1>

                    <div class="task-badges">
                        <span class="diff-pill diff-<?php echo strtolower($task['difficulty']); ?>">
                            <?php echo htmlspecialchars($task['difficulty']); ?>
                        </span>
                        <span class="cat-pill"><?php echo htmlspecialchars($task['category']); ?></span>
                        <?php if ($isSolved): ?>
                            <span class="solved-pill" id="solved-badge">✓ Решено</span>
                        <?php else: ?>
                            <span class="solved-pill" id="solved-badge" style="display:none;">✓ Решено</span>
                        <?php endif; ?>
                    </div>

                    <div class="task-desc">
                        <?php echo formatTaskDescription($task['description']); ?>
                    </div>

                    <?php if (!empty($sqlPreviewTables)): ?>
                        <div class="section-subtitle">Таблицы в базе данных</div>
                        <?php foreach ($sqlPreviewTables as $tbl): ?>
                            <div class="sql-preview-wrap">
                                <div class="sql-table-title"><?php echo htmlspecialchars($tbl['name']); ?></div>
                                <div class="mini-table-scroll">
                                    <table class="mini-table">
                                        <thead>
                                            <tr>
                                                <?php foreach ($tbl['columns'] as $col): ?>
                                                    <th><?php echo htmlspecialchars($col); ?></th>
                                                <?php endforeach; ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($tbl['rows'] as $r): ?>
                                                <tr>
                                                    <?php foreach ($r as $val): ?>
                                                        <td><?php echo htmlspecialchars((string)$val); ?></td>
                                                    <?php endforeach; ?>
                                                </tr>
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
                                <?php if (!empty($ex['explain'])): ?>
                                    <div>Пояснение: <?php echo htmlspecialchars($ex['explain']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (!empty($task['constraints_text'])): ?>
                        <div class="section-subtitle">Примечания и ограничения</div>
                        <div class="constraints-box">
                            <?php echo htmlspecialchars($task['constraints_text']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($hints)): ?>
                        <div class="section-subtitle">Подсказки</div>
                        <div class="hints-list">
                            <?php foreach ($hints as $idx => $hint): ?>
                                <details class="hint-item">
                                    <summary>Подсказка <?php echo $idx + 1; ?></summary>
                                    <div class="hint-body"><?php echo htmlspecialchars($hint); ?></div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="panel-body" id="tab-subs" style="display: none;">
                    <div id="submissions-list">
                        <?php if ($userId === 0): ?>
                            <p class="console-placeholder">
                                <a href="auth.php" style="color: var(--accent); font-weight: 600;">Войдите в аккаунт</a>, чтобы видеть историю своих попыток.
                            </p>
                        <?php elseif (empty($submissions)): ?>
                            <p class="console-placeholder" id="no-subs-msg">Вы еще не отправляли решения для этой задачи.</p>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): 
                                $stClass = $sub['status'] === 'Accepted' ? 'st-accepted' : 'st-wrong';
                                $langLabel = $sub['language_code'] === 'web' ? 'HTML / CSS' : strtoupper($sub['language_code']);
                            ?>
                                <div class="sub-item">
                                    <div class="sub-top">
                                        <div class="sub-meta">
                                            <span class="sub-status <?php echo $stClass; ?>"><?php echo htmlspecialchars($sub['status']); ?></span>
                                            <span class="sub-details">
                                                <?php echo htmlspecialchars($langLabel); ?> •
                                                Тесты: <?php echo $sub['passed_tests']; ?>/<?php echo $sub['total_tests']; ?> •
                                                <?php echo $sub['execution_ms']; ?> мс •
                                                <?php echo $sub['created_at']; ?>
                                            </span>
                                        </div>
                                        <div class="sub-actions">
                                            <button type="button" class="load-sub-btn" onclick="toggleSubCode(this)">Код</button>
                                            <button type="button" class="load-sub-btn" onclick='loadSubmissionCode(<?php echo json_encode($sub["language_code"]); ?>, <?php echo json_encode($sub["code"]); ?>)'>
                                                В редактор
                                            </button>
                                        </div>
                                    </div>
                                    <pre class="sub-code-preview" style="display: none;"><?php echo htmlspecialchars(formatSubCodeForHtml($sub['language_code'], $sub['code'])); ?></pre>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="panel-body" id="tab-solutions" style="display: none;">
                    <div id="solutions-viewport"></div>
                </div>
            </section>

            <!-- ВЕРТИКАЛЬНЫЙ ПОЛЗУНОК -->
            <div class="resizer-v" id="resizer-v" title="Потяните, чтобы изменить ширину"></div>

            <!-- ПРАВАЯ ПАНЕЛЬ -->
            <div class="ide-right" id="ide-right">
                <section class="panel-card ide-editor-pane" id="ide-editor-pane">
                    <div class="editor-toolbar">
                        <div class="editor-left-tools">
                            <?php if ($task['task_type'] === 'web'): ?>
                                <div class="web-file-tabs">
                                    <button type="button" class="web-file-tab active" onclick="switchWebFile('html', this)">index.html</button>
                                    <button type="button" class="web-file-tab" onclick="switchWebFile('css', this)">style.css</button>
                                </div>
                                <select id="lang-select" style="display:none;"><option value="web">web</option></select>
                            <?php else:
                                $langLabels = [
                                    'python' => 'Python 3',
                                    'js'     => 'JavaScript (ES6)',
                                    'sql'    => 'SQL (SQLite)',
                                ];
                            ?>
                                <select id="lang-select" class="lang-select">
                                    <?php foreach ($availableLangs as $lc): ?>
                                        <option value="<?php echo htmlspecialchars($lc); ?>">
                                            <?php echo htmlspecialchars($langLabels[$lc] ?? strtoupper($lc)); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            <?php endif; ?>
                            <span id="runtime-badge" class="runtime-badge">Готово</span>
                        </div>
                        <button type="button" class="reset-code-btn" onclick="resetStarterCode()">Сбросить код</button>
                    </div>

                    <div id="code-editor"></div>

                    <div class="editor-actions">
                        <?php if ($userId === 0): ?>
                            <span class="guest-hint">Гостевой режим (<a href="auth.php">войти</a> для сохранения)</span>
                        <?php endif; ?>
                        <div class="action-btns-row">
                            <button type="button" id="btn-run" class="btn-run" onclick="executeCode('run')">Запустить тесты</button>
                            <button type="button" id="btn-submit" class="btn-submit" onclick="executeCode('submit')">Отправить</button>
                        </div>
                    </div>
                </section>

                <!-- ГОРИЗОНТАЛЬНЫЙ ПОЛЗУНОК -->
                <div class="resizer-h" id="resizer-h" title="Потяните, чтобы изменить высоту"></div>

                <section class="panel-card ide-bottom-pane" id="ide-bottom-pane">
                    <div class="console-header">
                        <div class="console-tabs">
                            <button type="button" class="console-tab-btn active" onclick="switchConsoleTab('results', this)">Результаты проверки</button>
                            <?php if ($task['task_type'] === 'algorithm'): ?>
                                <button type="button" class="console-tab-btn" onclick="switchConsoleTab('custom', this)">Свой тест</button>
                            <?php endif; ?>
                        </div>
                        <span id="console-verdict" class="verdict-pill" style="display: none;"></span>
                    </div>

                    <div class="console-inner">
                        <div id="console-notice" style="display: none; margin-bottom: 10px; padding: 9px 12px; border-radius: 9px; font-size: 13px; background: var(--warning-bg); color: var(--warning); border: 1px solid var(--warning-border);"></div>

                        <?php if ($task['task_type'] === 'web'): ?>
                            <div class="web-bottom-split">
                                <div class="web-live-box">
                                    <div class="web-live-head">Предпросмотр (Live)</div>
                                    <iframe id="web-preview-frame" sandbox="allow-same-origin"></iframe>
                                </div>
                                <div class="web-tests-box">
                                    <div id="console-results-pane">
                                        <div id="console-body">
                                            <p class="console-placeholder">Нажмите «Запустить тесты» или «Отправить» для проверки вёрстки.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div id="console-results-pane">
                                <div id="console-body">
                                    <p class="console-placeholder">Нажмите «Запустить тесты» для проверки на примерах или «Отправить» для полной проверки и сохранения.</p>
                                </div>
                            </div>

                            <?php if ($task['task_type'] === 'algorithm'): ?>
                                <div id="console-custom-pane" style="display: none;">
                                    <div class="td-label" style="margin-bottom: 6px;">Аргументы функции в формате JSON-массива</div>
                                    <textarea id="custom-test-input" class="custom-test-input" placeholder='Например: [[2, 7, 11, 15], 9]'><?php echo htmlspecialchars($sampleOneRaw); ?></textarea>
                                    <div style="display: flex; justify-content: flex-end; margin-bottom: 10px;">
                                        <button type="button" id="btn-run-custom" class="btn-run" onclick="runCustomTest()">Запустить на своём тесте</button>
                                    </div>
                                    <div id="custom-test-output"></div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </div>
    </div>
</main>

<script src="vendor/ace/ace.js"></script>
<script src="vendor/ace/ext-language_tools.js"></script>
<script>
const TASK_ID = <?php echo $taskId; ?>;
const TASK_TYPE = <?php echo json_encode($task['task_type']); ?>;
const TEMPLATES = <?php echo json_encode($templates, JSON_UNESCAPED_UNICODE); ?>;
const TEST_CASES = <?php echo json_encode($testCases, JSON_UNESCAPED_UNICODE); ?>;
const IS_LOGGED_IN = <?php echo $userId > 0 ? 'true' : 'false'; ?>;
let IS_SOLVED = <?php echo $isSolved ? 'true' : 'false'; ?>;

const savedBackQuery = sessionStorage.getItem('cp_coding_back');
if (savedBackQuery) {
    document.getElementById('back-to-coding').href = 'coding.php' + savedBackQuery;
}

let taskSeconds = 0;
setInterval(() => {
    taskSeconds++;
    const m = Math.floor(taskSeconds / 60).toString().padStart(2, '0');
    const s = (taskSeconds % 60).toString().padStart(2, '0');
    const tEl = document.getElementById('task-timer');
    if (tEl) tEl.innerText = `${m}:${s}`;
}, 1000);

ace.config.set('basePath', 'vendor/ace');
ace.require('ace/ext/language_tools');
const editor = ace.edit('code-editor');
editor.setShowPrintMargin(false);
editor.setOptions({
    fontSize: '14px',
    tabSize: 4,
    useSoftTabs: true,
    wrap: true,
    enableBasicAutocompletion: true,
    enableLiveAutocompletion: true,
    enableSnippets: true
});

(function initResizers() {
    const splitEl = document.getElementById('ide-split');
    const leftEl = document.getElementById('ide-left');
    const rightEl = document.getElementById('ide-right');
    const edPane = document.getElementById('ide-editor-pane');
    const bottomPane = document.getElementById('ide-bottom-pane');
    const resV = document.getElementById('resizer-v');
    const resH = document.getElementById('resizer-h');

    function applyVerticalFlex(topPct) {
        edPane.style.flex = `${topPct} 1 0`;
        bottomPane.style.flex = `${(100 - topPct).toFixed(2)} 1 0`;
    }

    const savedW = parseFloat(localStorage.getItem('cp_ide_left_pct'));
    if (!isNaN(savedW) && savedW >= 22 && savedW <= 70) {
        leftEl.style.width = savedW + '%';
    }
    const savedH = parseFloat(localStorage.getItem('cp_ide_top_pct'));
    if (!isNaN(savedH) && savedH >= 25 && savedH <= 80) {
        applyVerticalFlex(savedH);
    }

    let dragging = null;

    resV.addEventListener('mousedown', (e) => {
        e.preventDefault();
        dragging = 'v';
        resV.classList.add('active');
        document.body.classList.add('is-resizing');
    });

    resH.addEventListener('mousedown', (e) => {
        e.preventDefault();
        dragging = 'h';
        resH.classList.add('active');
        document.body.classList.add('is-resizing');
    });

    document.addEventListener('mousemove', (e) => {
        if (!dragging) return;
        if (dragging === 'v') {
            const rect = splitEl.getBoundingClientRect();
            const pct = ((e.clientX - rect.left) / rect.width) * 100;
            const clamped = Math.max(22, Math.min(70, pct));
            leftEl.style.width = clamped.toFixed(2) + '%';
            localStorage.setItem('cp_ide_left_pct', clamped.toFixed(2));
            editor.resize();
        } else if (dragging === 'h') {
            const rect = rightEl.getBoundingClientRect();
            const pct = ((e.clientY - rect.top) / rect.height) * 100;
            const clamped = Math.max(25, Math.min(80, pct));
            applyVerticalFlex(clamped.toFixed(2));
            localStorage.setItem('cp_ide_top_pct', clamped.toFixed(2));
            editor.resize();
        }
    });

    document.addEventListener('mouseup', () => {
        if (!dragging) return;
        dragging = null;
        resV.classList.remove('active');
        resH.classList.remove('active');
        document.body.classList.remove('is-resizing');
        editor.resize();
    });

    window.addEventListener('resize', () => editor.resize());
    requestAnimationFrame(() => editor.resize());
})();

let currentLang = <?php echo json_encode($defaultLang); ?>;
let activeWebFile = 'html';
let webState = { html: '', css: '' };
const langSelect = document.getElementById('lang-select');
const runtimeBadge = document.getElementById('runtime-badge');
let submitCooldownEnd = 0;
let cooldownInterval = null;
let isProgrammaticSet = false;

function syncEditorTheme() {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    editor.setTheme(isDark ? 'ace/theme/tomorrow_night_eighties' : 'ace/theme/chrome');
}
syncEditorTheme();

const themeObserver = new MutationObserver(syncEditorTheme);
themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

function loadWebStarterOrDraft() {
    const draftKey = `cp_draft_${TASK_ID}_web`;
    const saved = localStorage.getItem(draftKey);
    let parsed = null;
    if (saved) {
        try { parsed = JSON.parse(saved); } catch (e) { parsed = null; }
    }
    if (!parsed || (!parsed.html && !parsed.css)) {
        try { parsed = JSON.parse(TEMPLATES.web?.starter_code || '{}'); } catch (e) { parsed = {}; }
    }
    webState.html = parsed.html || '';
    webState.css = parsed.css || '';
    switchWebFile(activeWebFile, document.querySelector('.web-file-tab.active'));
    renderWebPreview();
}

function switchWebFile(file, btn) {
    if (btn) {
        document.querySelectorAll('.web-file-tab').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
    }
    activeWebFile = file;
    isProgrammaticSet = true;
    editor.session.setMode(file === 'css' ? 'ace/mode/css' : 'ace/mode/html');
    editor.setValue(webState[file] || '', -1);
    isProgrammaticSet = false;
    updateRuntimeBadge();
}

let previewTimer = null;
function renderWebPreview() {
    const frame = document.getElementById('web-preview-frame');
    if (!frame) return;
    const doc = frame.contentDocument || frame.contentWindow.document;
    const htmlDoc = `<!DOCTYPE html><html><head><meta charset="UTF-8"><style>body{margin:0;padding:16px;font-family:Inter,Arial,sans-serif;background:#ffffff;color:#1c1f25;}${webState.css}</style></head><body>${webState.html}</body></html>`;
    doc.open();
    doc.write(htmlDoc);
    doc.close();
}

function setEditorLanguage(lang) {
    currentLang = lang;
    if (lang === 'web') {
        loadWebStarterOrDraft();
        return;
    }
    const modeMap = { python: 'ace/mode/python', js: 'ace/mode/javascript', sql: 'ace/mode/sql' };
    isProgrammaticSet = true;
    editor.session.setMode(modeMap[lang] || 'ace/mode/text');
    const draftKey = `cp_draft_${TASK_ID}_${lang}`;
    const savedDraft = localStorage.getItem(draftKey);
    editor.setValue(savedDraft !== null ? savedDraft : (TEMPLATES[lang]?.starter_code || ''), -1);
    isProgrammaticSet = false;
    updateRuntimeBadge();
}

function updateRuntimeBadge() {
    if (currentLang === 'js') {
        runtimeBadge.innerText = 'JS Worker готов';
        runtimeBadge.className = 'runtime-badge ready';
    } else if (currentLang === 'sql') {
        runtimeBadge.innerText = 'SQLite готов';
        runtimeBadge.className = 'runtime-badge ready';
    } else if (currentLang === 'web') {
        runtimeBadge.innerText = 'HTML / CSS Live';
        runtimeBadge.className = 'runtime-badge ready';
    } else if (currentLang === 'python') {
        if (pyReady) {
            runtimeBadge.innerText = pyMode === 'worker' ? 'Python 3 (Worker)' : 'Python 3 готов';
            runtimeBadge.className = 'runtime-badge ready';
        } else {
            runtimeBadge.innerText = 'Python (загрузится при запуске)';
            runtimeBadge.className = 'runtime-badge';
        }
    }
}

editor.session.on('change', () => {
    if (isProgrammaticSet) return;
    if (TASK_TYPE === 'web') {
        webState[activeWebFile] = editor.getValue();
        localStorage.setItem(`cp_draft_${TASK_ID}_web`, JSON.stringify(webState));
        clearTimeout(previewTimer);
        previewTimer = setTimeout(renderWebPreview, 200);
    } else {
        localStorage.setItem(`cp_draft_${TASK_ID}_${currentLang}`, editor.getValue());
    }
});

if (langSelect && TASK_TYPE !== 'web') {
    langSelect.addEventListener('change', (e) => {
        setEditorLanguage(e.target.value);
    });
}

function resetStarterCode() {
    if (TASK_TYPE === 'web') {
        localStorage.removeItem(`cp_draft_${TASK_ID}_web`);
        loadWebStarterOrDraft();
        return;
    }
    const starter = TEMPLATES[currentLang]?.starter_code || '';
    isProgrammaticSet = true;
    editor.setValue(starter, -1);
    isProgrammaticSet = false;
    localStorage.removeItem(`cp_draft_${TASK_ID}_${currentLang}`);
}

function loadSubmissionCode(lang, code) {
    if (lang === 'web') {
        try {
            const parsed = JSON.parse(code);
            webState.html = parsed.html || '';
            webState.css = parsed.css || '';
            localStorage.setItem(`cp_draft_${TASK_ID}_web`, JSON.stringify(webState));
            switchWebFile(activeWebFile, document.querySelector('.web-file-tab.active'));
            renderWebPreview();
        } catch (e) {}
        return;
    }
    if (TEMPLATES[lang]) {
        langSelect.value = lang;
        currentLang = lang;
        const modeMap = { python: 'ace/mode/python', js: 'ace/mode/javascript', sql: 'ace/mode/sql' };
        isProgrammaticSet = true;
        editor.session.setMode(modeMap[lang] || 'ace/mode/text');
        editor.setValue(code, -1);
        isProgrammaticSet = false;
        updateRuntimeBadge();
    }
}

function toggleSubCode(btn) {
    const item = btn.closest('.sub-item');
    const pre = item.querySelector('.sub-code-preview');
    if (pre.style.display === 'none') {
        pre.style.display = 'block';
        btn.innerText = 'Скрыть';
    } else {
        pre.style.display = 'none';
        btn.innerText = 'Код';
    }
}

let solutionsLoaded = false;
let cachedSolutions = [];
let activeSolFilter = 'all';

function switchLeftTab(tab, btn) {
    document.querySelectorAll('.panel-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-desc').style.display = (tab === 'desc') ? 'block' : 'none';
    document.getElementById('tab-subs').style.display = (tab === 'subs') ? 'block' : 'none';
    document.getElementById('tab-solutions').style.display = (tab === 'solutions') ? 'block' : 'none';

    if (tab === 'solutions') {
        loadCommunitySolutions();
    }
}

async function loadCommunitySolutions(forceRefresh = false) {
    const vp = document.getElementById('solutions-viewport');
    if (!IS_SOLVED) {
        vp.innerHTML = `
            <div class="solutions-locked-box">
                <div class="solutions-locked-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </div>
                <h4>Вкладка «Решения» закрыта</h4>
                <p>Сначала решите эту задачу самостоятельно (получите статус <b>Accepted</b>), чтобы увидеть подходы и код других пользователей.</p>
            </div>
        `;
        return;
    }

    if (solutionsLoaded && !forceRefresh) {
        renderSolutionsList();
        return;
    }

    vp.innerHTML = '<p class="console-placeholder">Загрузка решений...</p>';
    try {
        const resp = await fetch(`php/coding/get_solutions.php?task_id=${TASK_ID}`, { credentials: 'include' });
        const data = await resp.json();
        if (!data.success) {
            vp.innerHTML = `
                <div class="solutions-locked-box">
                    <h4>Доступ ограничен</h4>
                    <p>${escapeHtml(data.message || 'Не удалось загрузить решения')}</p>
                </div>
            `;
            return;
        }
        cachedSolutions = data.solutions || [];
        solutionsLoaded = true;
        renderSolutionsList();
    } catch (e) {
        vp.innerHTML = '<div class="td-error">Ошибка загрузки решений</div>';
    }
}

function renderSolutionsList() {
    const vp = document.getElementById('solutions-viewport');
    if (cachedSolutions.length === 0) {
        vp.innerHTML = '<p class="console-placeholder">Пока нет опубликованных решений для этой задачи.</p>';
        return;
    }

    const langsPresent = Array.from(new Set(cachedSolutions.map(s => s.language_code)));
    let html = '';

    if (langsPresent.length > 1) {
        html += `<div class="sol-filter-bar">`;
        html += `<button type="button" class="sol-filter-btn ${activeSolFilter === 'all' ? 'active' : ''}" onclick="setSolFilter('all')">Все (${cachedSolutions.length})</button>`;
        langsPresent.forEach(lc => {
            const label = lc === 'web' ? 'HTML / CSS' : lc.toUpperCase();
            const cnt = cachedSolutions.filter(s => s.language_code === lc).length;
            html += `<button type="button" class="sol-filter-btn ${activeSolFilter === lc ? 'active' : ''}" onclick="setSolFilter('${lc}')">${label} (${cnt})</button>`;
        });
        html += `</div>`;
    }

    const filtered = cachedSolutions.filter(s => activeSolFilter === 'all' || s.language_code === activeSolFilter);
    html += `<div id="sol-cards-container"></div>`;
    vp.innerHTML = html;

    const container = document.getElementById('sol-cards-container');
    filtered.forEach(sol => {
        const langLabel = sol.language_code === 'web' ? 'HTML / CSS' : sol.language_code.toUpperCase();
        const card = document.createElement('div');
        card.className = 'sol-card';
        card.innerHTML = `
            <div class="sol-card-head">
                <a href="profile.php?u=${encodeURIComponent(sol.login)}" class="sol-author">
                    <img src="images/avatars/${sol.image_id}.png" alt="Avatar">
                    <div>
                        <div class="sol-author-name">${escapeHtml(sol.display_name)}${sol.is_mine ? ' (Вы)' : ''}</div>
                        <div class="sol-author-meta">${escapeHtml(sol.level)} • ${escapeHtml(sol.created_at)}</div>
                    </div>
                </a>
                <div class="sol-right-meta">
                    <span class="sol-lang-pill">${escapeHtml(langLabel)}</span>
                    <span class="sol-ms">${sol.execution_ms} мс</span>
                </div>
            </div>
            <pre class="sol-code-pre">${escapeHtml(formatCodeForPreview(sol.language_code, sol.code))}</pre>
            <div style="margin-top: 10px; display: flex; justify-content: flex-end;"></div>
        `;
        const btnWrap = card.lastElementChild;
        const loadBtn = document.createElement('button');
        loadBtn.type = 'button';
        loadBtn.className = 'load-sub-btn';
        loadBtn.innerText = 'Загрузить в редактор';
        loadBtn.onclick = () => loadSubmissionCode(sol.language_code, sol.code);
        btnWrap.appendChild(loadBtn);
        container.appendChild(card);
    });
}

function setSolFilter(lc) {
    activeSolFilter = lc;
    renderSolutionsList();
}

function switchConsoleTab(tab, btn) {
    document.querySelectorAll('.console-tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    const resPane = document.getElementById('console-results-pane');
    const cusPane = document.getElementById('console-custom-pane');
    if (resPane) resPane.style.display = (tab === 'results') ? 'block' : 'none';
    if (cusPane) cusPane.style.display = (tab === 'custom') ? 'block' : 'none';
}

function showNotice(text) {
    const el = document.getElementById('console-notice');
    if (!text) {
        el.style.display = 'none';
        el.innerText = '';
        return;
    }
    el.innerText = text;
    el.style.display = 'block';
}

function startSubmitCooldown(seconds = 3) {
    const btnSubmit = document.getElementById('btn-submit');
    submitCooldownEnd = Date.now() + seconds * 1000;
    if (cooldownInterval) clearInterval(cooldownInterval);

    const tick = () => {
        const left = Math.ceil((submitCooldownEnd - Date.now()) / 1000);
        if (left <= 0) {
            clearInterval(cooldownInterval);
            cooldownInterval = null;
            btnSubmit.disabled = false;
            btnSubmit.innerText = 'Отправить';
        } else {
            btnSubmit.disabled = true;
            btnSubmit.innerText = `Отправить (${left}с)`;
        }
    };
    tick();
    cooldownInterval = setInterval(tick, 250);
}

function deepEqual(a, b) {
    if (a === b) return true;
    if (typeof a === 'number' && typeof b === 'number') {
        if (Number.isNaN(a) && Number.isNaN(b)) return true;
        return Math.abs(a - b) <= 1e-5;
    }
    if (a === null || b === null || typeof a !== 'object' || typeof b !== 'object') return false;
    if (Array.isArray(a) !== Array.isArray(b)) return false;
    if (Array.isArray(a)) {
        if (a.length !== b.length) return false;
        for (let i = 0; i < a.length; i++) {
            if (!deepEqual(a[i], b[i])) return false;
        }
        return true;
    }
    const keysA = Object.keys(a), keysB = Object.keys(b);
    if (keysA.length !== keysB.length) return false;
    for (const k of keysA) {
        if (!keysB.includes(k) || !deepEqual(a[k], b[k])) return false;
    }
    return true;
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

// PYTHON RUNNER
let pyWorker = null;
let pyMainInstance = null;
let pyMode = null;
let pyReady = false;
let pyInitPromise = null;

const MAIN_PY_HARNESS = `
import json, io, sys, time, traceback

def __cp_run_tests__(user_code, fn_name, tests_json):
    tests = json.loads(tests_json)
    ns = {}
    try:
        exec(compile(user_code, "<solution>", "exec"), ns)
    except Exception:
        return json.dumps({"compile_error": traceback.format_exc()})

    if fn_name not in ns or not callable(ns[fn_name]):
        return json.dumps({"compile_error": f"Функция '{fn_name}' не найдена. Не переименовывайте её!"})

    fn = ns[fn_name]
    results = []
    for t in tests:
        buf = io.StringIO()
        old_stdout = sys.stdout
        sys.stdout = buf
        t0 = time.perf_counter()
        try:
            args = json.loads(json.dumps(t["args"]))
            actual = fn(*args)
            dt = int(round((time.perf_counter() - t0) * 1000))
            sys.stdout = old_stdout
            results.append({"id": t["id"], "actual": actual, "stdout": buf.getvalue(), "error": None, "ms": dt})
        except Exception:
            dt = int(round((time.perf_counter() - t0) * 1000))
            sys.stdout = old_stdout
            results.append({"id": t["id"], "actual": None, "stdout": buf.getvalue(), "error": traceback.format_exc(limit=3), "ms": dt})
    return json.dumps({"results": results}, default=str)
`;

function loadScriptOnce(src) {
    return new Promise((resolve, reject) => {
        if (window.loadPyodide) { resolve(); return; }
        const s = document.createElement('script');
        s.src = src;
        s.onload = resolve;
        s.onerror = () => reject(new Error('Не удалось загрузить vendor/pyodide/pyodide.js'));
        document.head.appendChild(s);
    });
}

function ensurePyodide() {
    if (pyReady) return Promise.resolve();
    if (pyInitPromise) return pyInitPromise;

    runtimeBadge.innerText = 'Загрузка Python...';
    runtimeBadge.className = 'runtime-badge';
    const baseUrl = new URL('vendor/pyodide/', document.baseURI).href;

    pyInitPromise = new Promise((resolve, reject) => {
        const initMainFallback = async () => {
            try {
                await loadScriptOnce('vendor/pyodide/pyodide.js');
                pyMainInstance = await window.loadPyodide({ indexURL: baseUrl });
                await pyMainInstance.runPythonAsync(MAIN_PY_HARNESS);
                pyMode = 'main';
                pyReady = true;
                updateRuntimeBadge();
                resolve();
            } catch (err) {
                pyInitPromise = null;
                reject(err);
            }
        };

        try {
            pyWorker = new Worker('js/pyodide_worker.js', { type: 'module' });
            pyWorker.onmessage = (e) => {
                if (e.data.type === 'ready') {
                    pyMode = 'worker';
                    pyReady = true;
                    updateRuntimeBadge();
                    resolve();
                } else if (e.data.type === 'init_error') {
                    pyWorker.terminate();
                    pyWorker = null;
                    initMainFallback();
                }
            };
            pyWorker.onerror = () => {
                if (pyWorker) pyWorker.terminate();
                pyWorker = null;
                initMainFallback();
            };
            pyWorker.postMessage({ type: 'init', baseUrl });
        } catch (e) {
            initMainFallback();
        }
    });

    return pyInitPromise;
}

function runPythonTests(code, fnName, tests) {
    return new Promise(async (resolve) => {
        try {
            await ensurePyodide();
        } catch (err) {
            resolve({ compile_error: err.message });
            return;
        }

        if (pyMode === 'main') {
            try {
                const runner = pyMainInstance.globals.get('__cp_run_tests__');
                const rawJson = runner(code, fnName, JSON.stringify(tests));
                runner.destroy();
                resolve(JSON.parse(rawJson));
            } catch (err) {
                resolve({ compile_error: String(err) });
            }
            return;
        }

        let finished = false;
        const timer = setTimeout(() => {
            if (!finished) {
                finished = true;
                if (pyWorker) pyWorker.terminate();
                pyWorker = null;
                pyReady = false;
                pyInitPromise = null;
                updateRuntimeBadge();
                resolve({ tle: true });
            }
        }, 4000);

        pyWorker.onmessage = (e) => {
            if (finished) return;
            if (e.data.type === 'result') {
                finished = true;
                clearTimeout(timer);
                resolve(e.data.payload);
            } else if (e.data.type === 'run_error') {
                finished = true;
                clearTimeout(timer);
                resolve({ compile_error: e.data.error });
            }
        };

        pyWorker.postMessage({ type: 'run', code, fnName, tests });
    });
}

// JS RUNNER
function runJsTests(code, fnName, tests) {
    return new Promise((resolve) => {
        const workerSrc = `
            self.onmessage = function(e) {
                const { code, fnName, tests } = e.data;
                let fn;
                try {
                    const factory = new Function(code + "\\n; return (typeof " + fnName + " === 'function') ? " + fnName + " : null;");
                    fn = factory();
                } catch (err) {
                    self.postMessage({ compile_error: err.toString() });
                    return;
                }
                if (typeof fn !== 'function') {
                    self.postMessage({ compile_error: "Функция '" + fnName + "' не найдена. Не переименовывайте её!" });
                    return;
                }
                const results = [];
                for (const t of tests) {
                    const logs = [];
                    const origLog = console.log;
                    console.log = (...a) => logs.push(a.map(x => typeof x === 'object' ? JSON.stringify(x) : String(x)).join(' '));
                    const t0 = performance.now();
                    try {
                        const args = JSON.parse(JSON.stringify(t.args));
                        const actual = fn(...args);
                        const ms = Math.round(performance.now() - t0);
                        console.log = origLog;
                        results.push({ id: t.id, actual, stdout: logs.join('\\n'), error: null, ms });
                    } catch (err) {
                        const ms = Math.round(performance.now() - t0);
                        console.log = origLog;
                        results.push({ id: t.id, actual: null, stdout: logs.join('\\n'), error: err.toString(), ms });
                    }
                }
                self.postMessage({ results });
            };
        `;
        const blob = new Blob([workerSrc], { type: 'application/javascript' });
        const url = URL.createObjectURL(blob);
        const worker = new Worker(url);

        let finished = false;
        const timer = setTimeout(() => {
            if (!finished) {
                finished = true;
                worker.terminate();
                URL.revokeObjectURL(url);
                resolve({ tle: true });
            }
        }, 2500);

        worker.onmessage = (e) => {
            if (finished) return;
            finished = true;
            clearTimeout(timer);
            worker.terminate();
            URL.revokeObjectURL(url);
            resolve(e.data);
        };

        worker.onerror = (err) => {
            if (finished) return;
            finished = true;
            clearTimeout(timer);
            worker.terminate();
            URL.revokeObjectURL(url);
            resolve({ compile_error: err.message || 'Ошибка выполнения JS' });
        };

        worker.postMessage({ code, fnName, tests });
    });
}

// HTML/CSS (WEB) TEST RUNNER
function evaluateWebSpec(doc, win, spec) {
    const type = spec.type;
    if (type === 'exists') {
        const el = doc.querySelector(spec.selector);
        return { ok: !!el, actual: el ? 'Найден' : 'Элемент не найден' };
    }
    if (type === 'min_count') {
        const cnt = doc.querySelectorAll(spec.selector).length;
        return { ok: cnt >= spec.min, actual: `Найдено: ${cnt}` };
    }
    if (type === 'has_attr') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const has = el.hasAttribute(spec.attr);
        const val = el.getAttribute(spec.attr);
        const ok = spec.attr === 'required' ? has : (has && val !== null && val.trim() !== '');
        return { ok, actual: ok ? `${spec.attr}="${val ?? ''}"` : `Атрибут ${spec.attr} отсутствует или пуст` };
    }
    if (type === 'attr_match') {
        const e1 = doc.querySelector(spec.selector1);
        const e2 = doc.querySelector(spec.selector2);
        if (!e1 || !e2) return { ok: false, actual: 'Один из элементов не найден' };
        const v1 = (e1.getAttribute(spec.attr1) || '').trim();
        const v2 = (e2.getAttribute(spec.attr2) || '').trim();
        const ok = v1 !== '' && v1 === v2;
        return { ok, actual: `${spec.attr1}="${v1}", ${spec.attr2}="${v2}"` };
    }
    if (type === 'style') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const val = win.getComputedStyle(el).getPropertyValue(spec.prop).trim();
        return { ok: spec.values.includes(val), actual: `${spec.prop}: ${val}` };
    }
    if (type === 'style_gt') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const raw = win.getComputedStyle(el).getPropertyValue(spec.prop).trim();
        const num = parseFloat(raw) || 0;
        return { ok: num >= spec.min, actual: `${spec.prop}: ${raw}` };
    }
    if (type === 'transition_nonzero') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const dur = win.getComputedStyle(el).transitionDuration;
        const maxDur = Math.max(...dur.split(',').map(x => parseFloat(x) || 0));
        return { ok: maxDur > 0, actual: `transition-duration: ${dur}` };
    }
    if (type === 'zindex_min') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const zRaw = win.getComputedStyle(el).zIndex;
        const z = parseInt(zRaw, 10);
        return { ok: !isNaN(z) && z >= spec.min, actual: `z-index: ${zRaw}` };
    }
    if (type === 'rect_range') {
        const el = doc.querySelector(spec.selector);
        if (!el) return { ok: false, actual: 'Элемент не найден' };
        const val = Math.round(el.getBoundingClientRect()[spec.dim]);
        return { ok: val >= spec.min && val <= spec.max, actual: `${spec.dim}: ${val}px` };
    }
    if (type === 'centered_in') {
        const c = doc.querySelector(spec.container);
        const ch = doc.querySelector(spec.child);
        if (!c || !ch) return { ok: false, actual: 'Контейнер или блок не найдены' };
        const cr = c.getBoundingClientRect(), chr = ch.getBoundingClientRect();
        const dx = Math.abs((chr.left + chr.width / 2) - (cr.left + cr.width / 2));
        const dy = Math.abs((chr.top + chr.height / 2) - (cr.top + cr.height / 2));
        const ok = dx <= spec.tolerance && dy <= spec.tolerance;
        return { ok, actual: `Смещение: dX=${dx.toFixed(1)}px, dY=${dy.toFixed(1)}px` };
    }
    if (type === 'row_layout') {
        const els = Array.from(doc.querySelectorAll(spec.selector));
        if (els.length < spec.min_count) return { ok: false, actual: `Найдено элементов: ${els.length}` };
        const rects = els.map(e => e.getBoundingClientRect());
        let sameRow = true, horizontal = true;
        for (let i = 1; i < rects.length; i++) {
            if (Math.abs(rects[i].top - rects[0].top) > 10) sameRow = false;
            if (rects[i].left < rects[i - 1].right - 1) horizontal = false;
        }
        return { ok: sameRow && horizontal, actual: sameRow && horizontal ? 'Выстроены в один ряд' : 'Элементы не в одну линию' };
    }
    if (type === 'corner_bottom_right') {
        const c = doc.querySelector(spec.container);
        const ch = doc.querySelector(spec.child);
        if (!c || !ch) return { ok: false, actual: 'Элементы не найдены' };
        const cr = c.getBoundingClientRect(), chr = ch.getBoundingClientRect();
        const cx = chr.left + chr.width / 2, cy = chr.top + chr.height / 2;
        const ok = cx >= cr.left + cr.width / 2 && cx <= cr.right + 12 && cy >= cr.top + cr.height / 2 && cy <= cr.bottom + 12;
        return { ok, actual: ok ? 'В правом нижнем углу' : 'Элемент не в правом нижнем углу' };
    }
    if (type === 'two_columns') {
        const l = doc.querySelector(spec.left), r = doc.querySelector(spec.right);
        if (!l || !r) return { ok: false, actual: 'Колонки не найдены' };
        const lr = l.getBoundingClientRect(), rr = r.getBoundingClientRect();
        const ok = rr.left >= lr.right - 2 && Math.abs(rr.top - lr.top) <= 15 && rr.width > lr.width;
        return { ok, actual: `sidebar=${Math.round(lr.width)}px, content=${Math.round(rr.width)}px` };
    }
    if (type === 'full_width_match') {
        const p = doc.querySelector(spec.parent), ch = doc.querySelector(spec.child);
        if (!p || !ch) return { ok: false, actual: 'Элементы не найдены' };
        const pw = p.getBoundingClientRect().width, cw = ch.getBoundingClientRect().width;
        return { ok: Math.abs(pw - cw) <= 2, actual: `Ширина ${Math.round(cw)}px из ${Math.round(pw)}px` };
    }
    if (type === 'aspect_ratio') {
        const els = Array.from(doc.querySelectorAll(spec.selector));
        if (els.length === 0) return { ok: false, actual: 'Блоки не найдены' };
        for (const el of els) {
            const r = el.getBoundingClientRect();
            if (r.height <= 0) return { ok: false, actual: 'Высота блока 0px' };
            const ratio = r.width / r.height;
            if (Math.abs(ratio - spec.target) > spec.tolerance) {
                return { ok: false, actual: `Текущее соотношение: ${ratio.toFixed(2)}` };
            }
        }
        const firstR = els[0].getBoundingClientRect();
        return { ok: true, actual: `Соотношение ${(firstR.width / firstR.height).toFixed(2)} (16:9)` };
    }
    return { ok: false, actual: 'Неизвестная проверка' };
}

async function executeCode(mode) {
    if (mode === 'submit' && Date.now() < submitCooldownEnd) return;

    const btnRun = document.getElementById('btn-run');
    const btnSubmit = document.getElementById('btn-submit');
    const consoleBody = document.getElementById('console-body');
    const verdictEl = document.getElementById('console-verdict');

    switchConsoleTab('results', document.querySelector('.console-tab-btn'));
    showNotice(null);

    if (TASK_TYPE === 'web') {
        btnRun.disabled = true;
        btnSubmit.disabled = true;
        try {
            await handleWebExecution(mode);
        } finally {
            btnRun.disabled = false;
            if (mode === 'submit') startSubmitCooldown(3);
            else if (Date.now() >= submitCooldownEnd) btnSubmit.disabled = false;
        }
        return;
    }

    const code = editor.getValue();
    if (!code.trim()) {
        verdictEl.style.display = 'inline-block';
        verdictEl.className = 'verdict-pill verdict-failed';
        verdictEl.innerText = 'Пустой код';
        return;
    }

    btnRun.disabled = true;
    btnSubmit.disabled = true;
    verdictEl.style.display = 'none';
    consoleBody.innerHTML = '<p class="console-placeholder">Выполнение кода...</p>';

    try {
        if (TASK_TYPE === 'sql') {
            await handleSqlExecution(code, mode);
        } else {
            await handleAlgoExecution(code, mode);
        }
    } finally {
        btnRun.disabled = false;
        if (mode === 'submit') {
            startSubmitCooldown(3);
        } else if (Date.now() >= submitCooldownEnd) {
            btnSubmit.disabled = false;
        }
    }
}

async function handleWebExecution(mode) {
    renderWebPreview();
    const frame = document.getElementById('web-preview-frame');
    const doc = frame.contentDocument || frame.contentWindow.document;
    const win = frame.contentWindow;
    const verdictEl = document.getElementById('console-verdict');

    const t0 = performance.now();
    let passedCount = 0;
    const evaluated = TEST_CASES.map(tc => {
        const spec = tc.args;
        const res = evaluateWebSpec(doc, win, spec);
        if (res.ok) passedCount++;
        return {
            isOk: res.ok,
            tc: {
                is_sample: true,
                input_raw: spec.desc,
                expected_raw: tc.expected
            },
            r: { actual: res.actual, error: null, stdout: '' }
        };
    });
    const totalMs = Math.max(1, Math.round(performance.now() - t0));
    const finalStatus = (passedCount === TEST_CASES.length) ? 'Accepted' : 'Wrong Answer';

    verdictEl.style.display = 'inline-block';
    verdictEl.className = 'verdict-pill ' + (finalStatus === 'Accepted' ? 'verdict-accepted' : 'verdict-failed');
    verdictEl.innerText = `${finalStatus} • ${passedCount}/${TEST_CASES.length}`;

    renderTestTabs(evaluated);

    if (mode === 'submit' && IS_LOGGED_IN) {
        const resp = await fetch('php/coding/save_submission.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({
                task_id: TASK_ID,
                language_code: 'web',
                code: JSON.stringify(webState),
                status: finalStatus,
                passed_tests: passedCount,
                total_tests: TEST_CASES.length,
                execution_ms: totalMs
            })
        });
        const saveRes = await resp.json();
        if (saveRes.success && saveRes.submission) prependSubmission(saveRes.submission);
        else if (saveRes.notice || saveRes.message) showNotice(saveRes.notice || saveRes.message);
    }
}

async function handleSqlExecution(query, mode) {
    const consoleBody = document.getElementById('console-body');
    const verdictEl = document.getElementById('console-verdict');

    const resp = await fetch('php/coding/run_sql.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ task_id: TASK_ID, query, mode })
    });
    const data = await resp.json();

    if (!data.success) {
        verdictEl.style.display = 'inline-block';
        verdictEl.className = 'verdict-pill verdict-failed';
        verdictEl.innerText = 'Ошибка';
        consoleBody.innerHTML = `<div class="td-error">${escapeHtml(data.message)}</div>`;
        return;
    }

    verdictEl.style.display = 'inline-block';
    verdictEl.className = 'verdict-pill ' + (data.passed ? 'verdict-accepted' : 'verdict-failed');
    verdictEl.innerText = `${data.status} (${data.execution_ms} мс)`;

    if (data.notice) showNotice(data.notice);

    if (data.error) {
        consoleBody.innerHTML = `<div class="td-error">${escapeHtml(data.error)}</div>`;
    } else {
        let html = '';
        if (data.columns && data.columns.length > 0) {
            html += `<div class="td-label" style="margin-bottom:6px;">Ваш результат (${data.rows.length} строк):</div>`;
            html += `<div class="sql-preview-wrap"><div class="mini-table-scroll"><table class="mini-table"><thead><tr>`;
            data.columns.forEach(c => { html += `<th>${escapeHtml(c)}</th>`; });
            html += `</tr></thead><tbody>`;
            data.rows.forEach(r => {
                html += `<tr>`;
                data.columns.forEach(c => { html += `<td>${escapeHtml(r[c] ?? 'NULL')}</td>`; });
                html += `</tr>`;
            });
            html += `</tbody></table></div></div>`;
        } else {
            html += `<div class="td-code">Запрос вернул 0 строк.</div>`;
        }

        if (!data.passed && data.expected_rows && data.expected_rows.length > 0) {
            const expCols = Object.keys(data.expected_rows[0]);
            html += `<div class="td-label" style="margin:10px 0 6px;">Ожидаемый результат:</div>`;
            html += `<div class="sql-preview-wrap"><div class="mini-table-scroll"><table class="mini-table"><thead><tr>`;
            expCols.forEach(c => { html += `<th>${escapeHtml(c)}</th>`; });
            html += `</tr></thead><tbody>`;
            data.expected_rows.forEach(r => {
                html += `<tr>`;
                expCols.forEach(c => { html += `<td>${escapeHtml(r[c] ?? 'NULL')}</td>`; });
                html += `</tr>`;
            });
            html += `</tbody></table></div></div>`;
        }

        consoleBody.innerHTML = html;
    }

    if (mode === 'submit' && data.saved && data.submission) prependSubmission(data.submission);
}

async function handleAlgoExecution(code, mode) {
    const consoleBody = document.getElementById('console-body');
    const verdictEl = document.getElementById('console-verdict');
    const fnName = TEMPLATES[currentLang].function_name;
    const testsToRun = (mode === 'run') ? TEST_CASES.filter(t => t.is_sample) : TEST_CASES;

    const tStart = performance.now();
    const out = (currentLang === 'python')
        ? await runPythonTests(code, fnName, testsToRun)
        : await runJsTests(code, fnName, testsToRun);
    const totalMs = Math.max(1, Math.round(performance.now() - tStart));

    let finalStatus = 'Wrong Answer';
    let passedCount = 0;

    if (out.tle) {
        finalStatus = 'Time Limit';
        verdictEl.style.display = 'inline-block';
        verdictEl.className = 'verdict-pill verdict-failed';
        verdictEl.innerText = 'Time Limit Exceeded';
        consoleBody.innerHTML = `<div class="td-error">Превышено время выполнения (возможно, бесконечный цикл).</div>`;
    } else if (out.compile_error) {
        finalStatus = 'Runtime Error';
        verdictEl.style.display = 'inline-block';
        verdictEl.className = 'verdict-pill verdict-failed';
        verdictEl.innerText = 'Ошибка выполнения';
        consoleBody.innerHTML = `<div class="td-error">${escapeHtml(out.compile_error)}</div>`;
    } else {
        const evaluated = testsToRun.map((tc, i) => {
            const r = out.results[i];
            const isOk = !r.error && deepEqual(r.actual, tc.expected);
            if (isOk) passedCount++;
            return { tc, r, isOk };
        });

        if (passedCount === testsToRun.length) finalStatus = 'Accepted';
        else if (evaluated.some(x => x.r.error)) finalStatus = 'Runtime Error';
        else finalStatus = 'Wrong Answer';

        verdictEl.style.display = 'inline-block';
        verdictEl.className = 'verdict-pill ' + (finalStatus === 'Accepted' ? 'verdict-accepted' : 'verdict-failed');
        verdictEl.innerText = `${finalStatus} • ${passedCount}/${testsToRun.length} (${totalMs} мс)`;

        renderTestTabs(evaluated);
    }

    if (mode === 'submit' && IS_LOGGED_IN) {
        const resp = await fetch('php/coding/save_submission.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({
                task_id: TASK_ID,
                language_code: currentLang,
                code,
                status: finalStatus,
                passed_tests: passedCount,
                total_tests: testsToRun.length,
                execution_ms: totalMs
            })
        });
        const saveRes = await resp.json();
        if (saveRes.success && saveRes.submission) prependSubmission(saveRes.submission);
        else if (saveRes.notice || saveRes.message) showNotice(saveRes.notice || saveRes.message);
    }
}

async function runCustomTest() {
    const inputEl = document.getElementById('custom-test-input');
    const outEl = document.getElementById('custom-test-output');
    const btn = document.getElementById('btn-run-custom');
    const fnName = TEMPLATES[currentLang].function_name;
    const code = editor.getValue();

    let args;
    try {
        args = JSON.parse(inputEl.value);
        if (!Array.isArray(args)) throw new Error('Аргументы должны быть JSON-массивом, например: [[1,2,3], 4]');
    } catch (err) {
        outEl.innerHTML = `<div class="td-error">${escapeHtml(err.message)}</div>`;
        return;
    }

    btn.disabled = true;
    outEl.innerHTML = '<p class="console-placeholder">Запуск...</p>';

    try {
        const tests = [{ id: 1, args }];
        const out = (currentLang === 'python')
            ? await runPythonTests(code, fnName, tests)
            : await runJsTests(code, fnName, tests);

        if (out.tle) {
            outEl.innerHTML = `<div class="td-error">Time Limit Exceeded</div>`;
        } else if (out.compile_error) {
            outEl.innerHTML = `<div class="td-error">${escapeHtml(out.compile_error)}</div>`;
        } else {
            const r = out.results[0];
            if (r.error) {
                outEl.innerHTML = `<div class="td-error">${escapeHtml(r.error)}</div>`;
            } else {
                const actualStr = (r.actual === undefined) ? 'undefined' : JSON.stringify(r.actual);
                let html = `<div class="test-detail-box"><div><div class="td-label">Результат (${r.ms} мс)</div><div class="td-code">${escapeHtml(actualStr)}</div></div>`;
                if (r.stdout && r.stdout.trim() !== '') {
                    html += `<div><div class="td-label">Консоль (print / console.log)</div><div class="td-code">${escapeHtml(r.stdout)}</div></div>`;
                }
                html += `</div>`;
                outEl.innerHTML = html;
            }
        }
    } finally {
        btn.disabled = false;
    }
}

let currentEvaluated = [];

function renderTestTabs(evaluated) {
    currentEvaluated = evaluated;
    const consoleBody = document.getElementById('console-body');
    let tabsHtml = '<div class="test-tabs">';
    evaluated.forEach((item, idx) => {
        const mark = item.isOk ? '<span class="dot-pass">✓</span>' : '<span class="dot-fail">✗</span>';
        tabsHtml += `<button type="button" class="test-tab-btn ${idx === 0 ? 'active' : ''}" onclick="showTestDetail(${idx}, this)">${mark} Тест ${idx + 1}</button>`;
    });
    tabsHtml += '</div><div id="test-detail-slot"></div>';
    consoleBody.innerHTML = tabsHtml;
    showTestDetail(0, consoleBody.querySelector('.test-tab-btn'));
}

function showTestDetail(idx, btn) {
    document.querySelectorAll('.test-tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const { tc, r, isOk } = currentEvaluated[idx];
    const slot = document.getElementById('test-detail-slot');

    let html = `<div class="test-detail-box">`;
    if (tc.is_sample) {
        const labelIn = (TASK_TYPE === 'web') ? 'Проверка' : 'Входные данные';
        html += `<div><div class="td-label">${labelIn}</div><div class="td-code">${escapeHtml(tc.input_raw)}</div></div>`;
        html += `<div><div class="td-label">Ожидаемый результат</div><div class="td-code">${escapeHtml(tc.expected_raw)}</div></div>`;
    } else {
        html += `<div class="td-label">Скрытый тест-кейс #${idx + 1} (${isOk ? 'Пройден' : 'Провален'})</div>`;
    }

    if (r.error) {
        html += `<div class="td-error">${escapeHtml(r.error)}</div>`;
    } else if (tc.is_sample || !isOk) {
        const actualStr = (TASK_TYPE === 'web') ? r.actual : ((r.actual === undefined) ? 'undefined' : JSON.stringify(r.actual));
        html += `<div><div class="td-label">${TASK_TYPE === 'web' ? 'Фактически в браузере' : 'Ваш вывод'}</div><div class="td-code">${escapeHtml(actualStr)}</div></div>`;
    }

    if (r.stdout && r.stdout.trim() !== '') {
        html += `<div><div class="td-label">Консоль (print / console.log)</div><div class="td-code">${escapeHtml(r.stdout)}</div></div>`;
    }

    html += `</div>`;
    slot.innerHTML = html;
}

function formatCodeForPreview(lang, code) {
    if (lang === 'web') {
        try {
            const p = JSON.parse(code);
            return `<!-- HTML -->\n${p.html || ''}\n\n/* CSS */\n${p.css || ''}`;
        } catch (e) {}
    }
    return code;
}

function prependSubmission(sub) {
    if (sub.status === 'Accepted') {
        IS_SOLVED = true;
        document.getElementById('solved-badge').style.display = 'inline-block';
        const lockIcon = document.getElementById('sol-lock-icon');
        if (lockIcon) lockIcon.style.display = 'none';
        solutionsLoaded = false;
    }
    const noMsg = document.getElementById('no-subs-msg');
    if (noMsg) noMsg.remove();

    const list = document.getElementById('submissions-list');
    const stClass = sub.status === 'Accepted' ? 'st-accepted' : 'st-wrong';
    const langLabel = sub.language_code === 'web' ? 'HTML / CSS' : sub.language_code.toUpperCase();

    const item = document.createElement('div');
    item.className = 'sub-item';
    item.innerHTML = `
        <div class="sub-top">
            <div class="sub-meta">
                <span class="sub-status ${stClass}">${escapeHtml(sub.status)}</span>
                <span class="sub-details">
                    ${escapeHtml(langLabel)} •
                    Тесты: ${sub.passed_tests}/${sub.total_tests} •
                    ${sub.execution_ms} мс •
                    ${escapeHtml(sub.created_at)}
                </span>
            </div>
            <div class="sub-actions"></div>
        </div>
        <pre class="sub-code-preview" style="display: none;">${escapeHtml(formatCodeForPreview(sub.language_code, sub.code))}</pre>
    `;

    const actions = item.querySelector('.sub-actions');
    const viewBtn = document.createElement('button');
    viewBtn.type = 'button';
    viewBtn.className = 'load-sub-btn';
    viewBtn.innerText = 'Код';
    viewBtn.onclick = () => toggleSubCode(viewBtn);

    const loadBtn = document.createElement('button');
    loadBtn.type = 'button';
    loadBtn.className = 'load-sub-btn';
    loadBtn.innerText = 'В редактор';
    loadBtn.onclick = () => loadSubmissionCode(sub.language_code, sub.code);

    actions.appendChild(viewBtn);
    actions.appendChild(loadBtn);

    list.prepend(item);
    const cntEl = document.getElementById('subs-count');
    cntEl.innerText = parseInt(cntEl.innerText || '0', 10) + 1;
}

setEditorLanguage(currentLang);
</script>

<?php require_once "components/footer.php"; ?>