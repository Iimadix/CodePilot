<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    $userId = intval($_SESSION['user']['id'] ?? 0);

    $tasksRes = mysqli_query($conn, "SELECT id, title, slug, task_type, difficulty, category FROM coding_tasks WHERE is_active = 1 ORDER BY id ASC");
    $tasks = mysqli_fetch_all($tasksRes, MYSQLI_ASSOC);

    $tplRes = mysqli_query(
        $conn,
        "SELECT task_id, language_code
         FROM coding_task_templates
         WHERE language_code IN ('python', 'js', 'sql', 'web')
         ORDER BY FIELD(language_code, 'python', 'js', 'sql', 'web')"
    );
    $taskLangs = [];
    while ($row = mysqli_fetch_assoc($tplRes)) {
        $taskLangs[$row['task_id']][] = $row['language_code'];
    }

    $userProgress = [];
    if ($userId > 0) {
        $stmtP = mysqli_prepare($conn, "SELECT task_id, MAX(CASE WHEN status = 'Accepted' THEN 1 ELSE 0 END) AS is_solved, COUNT(*) AS attempts FROM coding_submissions WHERE user_id = ? GROUP BY task_id");
        mysqli_stmt_bind_param($stmtP, "i", $userId);
        mysqli_stmt_execute($stmtP);
        $resP = mysqli_stmt_get_result($stmtP);
        while ($row = mysqli_fetch_assoc($resP)) {
            $userProgress[$row['task_id']] = [
                'solved' => (int)$row['is_solved'] === 1,
                'attempts' => (int)$row['attempts']
            ];
        }
    }

    $totalTasks = count($tasks);
    $algoCount = 0;
    $sqlCount = 0;
    $webCount = 0;
    $solvedTotal = 0;
    $diffTotals = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $diffSolved = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $categories = [];

    foreach ($tasks as &$t) {
        $tid = (int)$t['id'];
        if ($t['task_type'] === 'sql') $sqlCount++;
        elseif ($t['task_type'] === 'web') $webCount++;
        else $algoCount++;

        $cat = $t['category'];
        if (!in_array($cat, $categories, true)) {
            $categories[] = $cat;
        }

        $diff = $t['difficulty'];
        if (isset($diffTotals[$diff])) $diffTotals[$diff]++;

        $status = 'todo';
        $attempts = 0;
        if (isset($userProgress[$tid])) {
            $attempts = $userProgress[$tid]['attempts'];
            if ($userProgress[$tid]['solved']) {
                $status = 'solved';
                $solvedTotal++;
                if (isset($diffSolved[$diff])) $diffSolved[$diff]++;
            } elseif ($attempts > 0) {
                $status = 'attempted';
            }
        }
        $t['user_status'] = $status;
        $t['attempts'] = $attempts;
        $t['langs'] = $taskLangs[$tid] ?? [];
    }
    unset($t);

    $progressPercent = $totalTasks > 0 ? round(($solvedTotal / $totalTasks) * 100) : 0;

    $page_title = "CodePilot - Задачи по программированию";
    $extra_css = "codingstyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <div class="coding-page">
        <section class="workspace-header">
            <div class="wh-left">
                <div class="wh-eyebrow">
                    <span class="status-dot"></span>
                    <span>ПРАКТИКА ПРОГРАММИРОВАНИЯ</span>
                </div>
                <h1>Тренажёр задач</h1>
                <p>Решайте алгоритмы на Python и JS в изолированных Web Workers, пишите SQL-запросы на SQLite и верстайте HTML/CSS с проверкой DOM.</p>
            </div>

            <div class="wh-stats-panel">
                <div class="wh-stats-top">
                    <div>
                        <span class="wh-stat-label">ОБЩИЙ ПРОГРЕСС</span>
                        <div class="wh-stat-big"><?php echo $solvedTotal; ?><span>/<?php echo $totalTasks; ?></span></div>
                    </div>
                    <span class="wh-pct-pill"><?php echo $progressPercent; ?>%</span>
                </div>

                <div class="wh-progress-track">
                    <div class="wh-progress-fill" style="width: <?php echo $progressPercent; ?>%;"></div>
                </div>

                <div class="wh-diff-grid">
                    <div class="wh-diff-box box-easy">
                        <span>Easy</span>
                        <b><?php echo $diffSolved['Easy']; ?>/<?php echo $diffTotals['Easy']; ?></b>
                    </div>
                    <div class="wh-diff-box box-med">
                        <span>Medium</span>
                        <b><?php echo $diffSolved['Medium']; ?>/<?php echo $diffTotals['Medium']; ?></b>
                    </div>
                    <div class="wh-diff-box box-hard">
                        <span>Hard</span>
                        <b><?php echo $diffSolved['Hard']; ?>/<?php echo $diffTotals['Hard']; ?></b>
                    </div>
                </div>

                <?php if ($userId === 0): ?>
                    <div class="wh-guest-note">
                        <a href="auth.php">Войдите в аккаунт</a>, чтобы сохранять решённые задачи.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="coding-controls">
            <div class="controls-top-row">
                <div class="track-tabs">
                    <button class="track-tab active" data-type="all">Все задачи <span><?php echo $totalTasks; ?></span></button>
                    <button class="track-tab" data-type="algorithm">Алгоритмы <span><?php echo $algoCount; ?></span></button>
                    <button class="track-tab" data-type="sql">SQL <span><?php echo $sqlCount; ?></span></button>
                    <button class="track-tab" data-type="web">HTML / CSS <span><?php echo $webCount; ?></span></button>
                </div>

                <button type="button" class="random-task-btn" onclick="openRandomTask()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 3 21 3 21 8"></polyline>
                        <line x1="4" y1="20" x2="21" y2="3"></line>
                        <polyline points="21 16 21 21 16 21"></polyline>
                        <line x1="15" y1="15" x2="21" y2="21"></line>
                        <line x1="4" y1="4" x2="9" y2="9"></line>
                    </svg>
                    Случайная задача
                </button>
            </div>

            <div class="filters-row">
                <div class="search-box">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="task-search" placeholder="Поиск по названию или теме...">
                </div>

                <div class="filter-group">
                    <select id="category-filter" class="filter-select">
                        <option value="all">Все темы</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="difficulty-filter" class="filter-select">
                        <option value="all">Любая сложность</option>
                        <option value="Easy">Easy</option>
                        <option value="Medium">Medium</option>
                        <option value="Hard">Hard</option>
                    </select>

                    <select id="status-filter" class="filter-select">
                        <option value="all">Любой статус</option>
                        <option value="solved">Решено</option>
                        <option value="todo">Не решено</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="tasks-table-card">
            <div class="tasks-table-head">
                <div class="col-status">Статус</div>
                <div class="col-title">Задача</div>
                <div class="col-langs">Язык</div>
                <div class="col-diff">Сложность</div>
                <div class="col-attempts">Попытки</div>
                <div class="col-action"></div>
            </div>

            <div class="tasks-list" id="tasks-list">
                <?php foreach ($tasks as $t): 
                    $diffClass = strtolower($t['difficulty']);
                    $searchText = mb_strtolower($t['title'] . ' ' . $t['category']);
                ?>
                    <a href="task.php?id=<?php echo $t['id']; ?>" 
                       class="task-row"
                       data-id="<?php echo $t['id']; ?>"
                       data-type="<?php echo htmlspecialchars($t['task_type']); ?>"
                       data-category="<?php echo htmlspecialchars($t['category']); ?>"
                       data-difficulty="<?php echo htmlspecialchars($t['difficulty']); ?>"
                       data-status="<?php echo $t['user_status'] === 'solved' ? 'solved' : 'todo'; ?>"
                       data-search="<?php echo htmlspecialchars($searchText); ?>">

                        <div class="col-status">
                            <?php if ($t['user_status'] === 'solved'): ?>
                                <span class="status-icon solved" title="Решено">✓</span>
                            <?php elseif ($t['user_status'] === 'attempted'): ?>
                                <span class="status-icon attempted" title="Были попытки">•</span>
                            <?php else: ?>
                                <span class="status-icon open" title="Не начато">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="col-title">
                            <div class="task-title-text">
                                <span class="task-num">#<?php echo str_pad($t['id'], 2, '0', STR_PAD_LEFT); ?></span>
                                <?php echo htmlspecialchars($t['title']); ?>
                            </div>
                            <span class="task-category-tag"><?php echo htmlspecialchars($t['category']); ?></span>
                        </div>

                        <div class="col-langs">
                            <?php foreach ($t['langs'] as $lc): ?>
                                <span class="lang-pill lang-<?php echo htmlspecialchars($lc); ?>">
                                    <?php 
                                        echo $lc === 'python' ? 'Python' : ($lc === 'js' ? 'JS' : ($lc === 'web' ? 'HTML / CSS' : strtoupper($lc))); 
                                    ?>
                                </span>
                            <?php endforeach; ?>
                        </div>

                        <div class="col-diff">
                            <span class="diff-pill diff-<?php echo $diffClass; ?>">
                                <?php echo htmlspecialchars($t['difficulty']); ?>
                            </span>
                        </div>

                        <div class="col-attempts">
                            <?php if ($t['attempts'] > 0): ?>
                                <span class="att-pill <?php echo $t['user_status'] === 'solved' ? 'done' : 'tried'; ?>">
                                    <?php echo $t['attempts']; ?> поп.
                                </span>
                            <?php else: ?>
                                <span class="att-pill empty">—</span>
                            <?php endif; ?>
                        </div>

                        <div class="col-action">
                            <span class="solve-btn">
                                <?php echo $t['user_status'] === 'solved' ? 'Открыть' : 'Решить →'; ?>
                            </span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div id="empty-tasks" class="empty-tasks" style="display: none;">
                <p>По выбранным фильтрам задачи не найдены.</p>
                <button type="button" class="reset-filters-btn" onclick="resetFilters()">Сбросить фильтры</button>
            </div>
        </section>

        <div class="pagination-bar" id="pagination-bar" style="display: none;">
            <span class="pagination-info" id="pagination-info"></span>
            <div class="pagination-controls" id="pagination-controls"></div>
        </div>
    </div>
</main>

<script>
    const PAGE_SIZE = 10;
    const trackTabs = document.querySelectorAll('.track-tab');
    const searchInput = document.getElementById('task-search');
    const catSelect = document.getElementById('category-filter');
    const diffSelect = document.getElementById('difficulty-filter');
    const statusSelect = document.getElementById('status-filter');
    const taskRows = Array.from(document.querySelectorAll('.task-row'));
    const emptyBox = document.getElementById('empty-tasks');
    const pagBar = document.getElementById('pagination-bar');
    const pagInfo = document.getElementById('pagination-info');
    const pagControls = document.getElementById('pagination-controls');

    let activeType = 'all';
    let currentPage = 1;

    function restoreStateFromUrl() {
        const params = new URLSearchParams(window.location.search);
        const typeParam = params.get('type');
        const catParam = params.get('cat');
        const diffParam = params.get('diff');
        const stParam = params.get('status');
        const qParam = params.get('q');
        const pageParam = parseInt(params.get('page') || '1', 10);

        if (typeParam && ['all', 'algorithm', 'sql', 'web'].includes(typeParam)) {
            activeType = typeParam;
            trackTabs.forEach(t => t.classList.toggle('active', t.dataset.type === activeType));
        }
        if (catParam) catSelect.value = catParam;
        if (diffParam) diffSelect.value = diffParam;
        if (stParam) statusSelect.value = stParam;
        if (qParam) searchInput.value = qParam;
        if (!isNaN(pageParam) && pageParam > 0) currentPage = pageParam;
    }

    function syncUrlState() {
        const params = new URLSearchParams();
        if (activeType !== 'all') params.set('type', activeType);
        if (catSelect.value !== 'all') params.set('cat', catSelect.value);
        if (diffSelect.value !== 'all') params.set('diff', diffSelect.value);
        if (statusSelect.value !== 'all') params.set('status', statusSelect.value);
        if (searchInput.value.trim() !== '') params.set('q', searchInput.value.trim());
        if (currentPage > 1) params.set('page', String(currentPage));

        const qs = params.toString();
        const newUrl = qs ? ('coding.php?' + qs) : 'coding.php';
        history.replaceState(null, '', newUrl);
        sessionStorage.setItem('cp_coding_back', qs ? ('?' + qs) : '');
    }

    function getFilteredRows() {
        const q = searchInput.value.trim().toLowerCase();
        const cat = catSelect.value;
        const diff = diffSelect.value;
        const st = statusSelect.value;

        return taskRows.filter(row => {
            const matchType = (activeType === 'all' || row.dataset.type === activeType);
            const matchCat = (cat === 'all' || row.dataset.category === cat);
            const matchDiff = (diff === 'all' || row.dataset.difficulty === diff);
            const matchStatus = (st === 'all' || row.dataset.status === st);
            const matchSearch = (!q || row.dataset.search.includes(q));
            return matchType && matchCat && matchDiff && matchStatus && matchSearch;
        });
    }

    function renderPage() {
        const filtered = getFilteredRows();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (currentPage > totalPages) currentPage = totalPages;

        syncUrlState();

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const endIdx = Math.min(startIdx + PAGE_SIZE, total);
        const pageSlice = new Set(filtered.slice(startIdx, endIdx));

        taskRows.forEach(row => {
            row.style.display = pageSlice.has(row) ? 'grid' : 'none';
        });

        emptyBox.style.display = (total === 0) ? 'block' : 'none';

        if (total === 0) {
            pagBar.style.display = 'none';
            return;
        }

        pagBar.style.display = 'flex';
        pagInfo.innerText = `Показано ${startIdx + 1}–${endIdx} из ${total}`;

        if (totalPages <= 1) {
            pagControls.innerHTML = '';
            return;
        }

        let html = `<button type="button" class="page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">← Назад</button>`;
        for (let p = 1; p <= totalPages; p++) {
            html += `<button type="button" class="page-btn ${p === currentPage ? 'active' : ''}" onclick="goToPage(${p})">${p}</button>`;
        }
        html += `<button type="button" class="page-btn" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">Вперёд →</button>`;
        pagControls.innerHTML = html;
    }

    function goToPage(page) {
        currentPage = page;
        renderPage();
        document.querySelector('.coding-controls').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function applyFilters() {
        currentPage = 1;
        renderPage();
    }

    function openRandomTask() {
        let pool = getFilteredRows();
        if (pool.length === 0) pool = taskRows;
        const unsolved = pool.filter(r => r.dataset.status !== 'solved');
        const targetPool = unsolved.length > 0 ? unsolved : pool;
        const pick = targetPool[Math.floor(Math.random() * targetPool.length)];
        if (pick) window.location.href = pick.getAttribute('href');
    }

    trackTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            trackTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            activeType = tab.dataset.type;
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);
    catSelect.addEventListener('change', applyFilters);
    diffSelect.addEventListener('change', applyFilters);
    statusSelect.addEventListener('change', applyFilters);

    function resetFilters() {
        activeType = 'all';
        trackTabs.forEach(t => t.classList.toggle('active', t.dataset.type === 'all'));
        searchInput.value = '';
        catSelect.value = 'all';
        diffSelect.value = 'all';
        statusSelect.value = 'all';
        applyFilters();
    }

    restoreStateFromUrl();
    renderPage();
</script>

<?php require_once "components/footer.php"; ?>