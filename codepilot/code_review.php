<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    $userId = intval($_SESSION['user']['id'] ?? 0);

    $res = mysqli_query($conn, "SELECT id, title, language_code, difficulty, category FROM review_tasks WHERE is_active = 1 ORDER BY id ASC");
    $tasks = mysqli_fetch_all($res, MYSQLI_ASSOC);

    $userProgress = [];
    $accuracySum = 0;
    if ($userId > 0) {
        $stmtP = mysqli_prepare($conn, "SELECT review_id, accuracy FROM review_progress WHERE user_id = ?");
        mysqli_stmt_bind_param($stmtP, "i", $userId);
        mysqli_stmt_execute($stmtP);
        $resP = mysqli_stmt_get_result($stmtP);
        while ($row = mysqli_fetch_assoc($resP)) {
            $userProgress[$row['review_id']] = (int)$row['accuracy'];
            $accuracySum += (int)$row['accuracy'];
        }
    }

    $totalTasks = count($tasks);
    $solvedTotal = count($userProgress);
    $avgAccuracy = $solvedTotal > 0 ? round($accuracySum / $solvedTotal) : 0;
    $langCounts = ['cpp' => 0, 'csharp' => 0, 'python' => 0, 'js' => 0, 'sql' => 0];
    $diffTotals = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $diffSolved = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
    $categories = [];

    foreach ($tasks as &$t) {
        $tid = (int)$t['id'];
        $lc = $t['language_code'];
        if (isset($langCounts[$lc])) $langCounts[$lc]++;

        $cat = $t['category'];
        if (!in_array($cat, $categories, true)) {
            $categories[] = $cat;
        }

        $diff = $t['difficulty'];
        if (isset($diffTotals[$diff])) $diffTotals[$diff]++;

        $t['solved'] = isset($userProgress[$tid]);
        $t['accuracy'] = $userProgress[$tid] ?? null;
        if ($t['solved'] && isset($diffSolved[$diff])) {
            $diffSolved[$diff]++;
        }
    }
    unset($t);

    $progressPercent = $totalTasks > 0 ? round(($solvedTotal / $totalTasks) * 100) : 0;

    $page_title = "CodePilot - Code Review";
    $extra_css = "reviewstyle.css";
    require_once "components/header.php";
?>

<main class="container">
    <div class="review-page">
        <section class="workspace-header">
            <div class="wh-left">
                <div class="wh-eyebrow">
                    <span class="status-dot"></span>
                    <span>НАВЫК ЧТЕНИЯ И АУДИТА КОДА</span>
                </div>
                <h1>Тренажёр Code Review</h1>
                <p>Проверяйте Pull Request на C++, C#, Python, JavaScript и SQL. Находите утечки памяти, уязвимости, гонки данных и узкие места производительности.</p>
            </div>

            <div class="wh-stats-panel">
                <div class="wh-stats-top">
                    <div>
                        <span class="wh-stat-label">ПРОЙДЕНО РЕВЬЮ</span>
                        <div class="wh-stat-big"><?php echo $solvedTotal; ?><span>/<?php echo $totalTasks; ?></span></div>
                    </div>
                    <span class="wh-pct-pill"><?php echo $avgAccuracy; ?>% точн.</span>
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
                        <a href="auth.php">Войдите в аккаунт</a>, чтобы сохранять результаты ревью.
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="review-controls">
            <div class="controls-top-row">
                <div class="lang-tabs">
                    <button class="lang-tab active" data-lang="all">Все языки <span><?php echo $totalTasks; ?></span></button>
                    <button class="lang-tab" data-lang="cpp">C++ <span><?php echo $langCounts['cpp']; ?></span></button>
                    <button class="lang-tab" data-lang="csharp">C# <span><?php echo $langCounts['csharp']; ?></span></button>
                    <button class="lang-tab" data-lang="python">Python <span><?php echo $langCounts['python']; ?></span></button>
                    <button class="lang-tab" data-lang="js">JavaScript <span><?php echo $langCounts['js']; ?></span></button>
                    <button class="lang-tab" data-lang="sql">SQL <span><?php echo $langCounts['sql']; ?></span></button>
                </div>

                <button type="button" class="random-task-btn" onclick="openRandomReview()">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="16 3 21 3 21 8"></polyline>
                        <line x1="4" y1="20" x2="21" y2="3"></line>
                        <polyline points="21 16 21 21 16 21"></polyline>
                        <line x1="15" y1="15" x2="21" y2="21"></line>
                        <line x1="4" y1="4" x2="9" y2="9"></line>
                    </svg>
                    Случайное ревью
                </button>
            </div>

            <div class="filters-row">
                <div class="search-box">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" id="review-search" placeholder="Поиск по названию или теме...">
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
                        <option value="solved">Пройдено</option>
                        <option value="todo">Не пройдено</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="pr-table-card">
            <div class="pr-table-head">
                <div class="col-status">Статус</div>
                <div class="col-title">Pull Request / Кейс</div>
                <div class="col-lang">Язык</div>
                <div class="col-diff">Сложность</div>
                <div class="col-acc">Точность</div>
                <div class="col-action"></div>
            </div>

            <div class="pr-list" id="review-grid">
                <?php foreach ($tasks as $t): 
                    $lc = $t['language_code'];
                    $langTitle = $lc === 'cpp' ? 'C++' : ($lc === 'csharp' ? 'C#' : ($lc === 'python' ? 'Python' : ($lc === 'js' ? 'JavaScript' : 'SQL')));
                    $diffClass = strtolower($t['difficulty']);
                    $searchText = mb_strtolower($t['title'] . ' ' . $t['category'] . ' ' . $langTitle);
                ?>
                    <a href="review_view.php?id=<?php echo $t['id']; ?>"
                       class="pr-row"
                       data-lang="<?php echo htmlspecialchars($lc); ?>"
                       data-category="<?php echo htmlspecialchars($t['category']); ?>"
                       data-difficulty="<?php echo htmlspecialchars($t['difficulty']); ?>"
                       data-status="<?php echo $t['solved'] ? 'solved' : 'todo'; ?>"
                       data-search="<?php echo htmlspecialchars($searchText); ?>">

                        <div class="col-status">
                            <?php if ($t['solved']): ?>
                                <span class="pr-status-icon solved" title="Ревью пройдено">✓</span>
                            <?php else: ?>
                                <span class="pr-status-icon open" title="Ожидает проверки">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="18" r="3"></circle><circle cx="6" cy="6" r="3"></circle><path d="M13 6h3a2 2 0 0 1 2 2v7"></path><line x1="6" y1="9" x2="6" y2="21"></line></svg>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="col-title">
                            <div class="pr-title-text">
                                <span class="pr-num">#<?php echo str_pad($t['id'], 2, '0', STR_PAD_LEFT); ?></span>
                                <?php echo htmlspecialchars($t['title']); ?>
                            </div>
                            <span class="pr-cat-tag"><?php echo htmlspecialchars($t['category']); ?></span>
                        </div>

                        <div class="col-lang">
                            <span class="lang-pill lang-<?php echo htmlspecialchars($lc); ?>"><?php echo $langTitle; ?></span>
                        </div>

                        <div class="col-diff">
                            <span class="diff-pill diff-<?php echo $diffClass; ?>"><?php echo htmlspecialchars($t['difficulty']); ?></span>
                        </div>

                        <div class="col-acc">
                            <?php if ($t['solved']): ?>
                                <span class="acc-pill done"><?php echo $t['accuracy']; ?>%</span>
                            <?php else: ?>
                                <span class="acc-pill empty">—</span>
                            <?php endif; ?>
                        </div>

                        <div class="col-action">
                            <span class="rc-btn"><?php echo $t['solved'] ? 'Открыть' : 'Ревью →'; ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div id="empty-reviews" class="empty-reviews" style="display: none;">
                <p>По выбранным фильтрам кейсы Code Review не найдены.</p>
                <button type="button" class="reset-filters-btn" onclick="resetReviewFilters()">Сбросить фильтры</button>
            </div>
        </section>
    </div>
</main>

<script>
    const langTabs = document.querySelectorAll('.lang-tab');
    const searchInput = document.getElementById('review-search');
    const catSelect = document.getElementById('category-filter');
    const diffSelect = document.getElementById('difficulty-filter');
    const statusSelect = document.getElementById('status-filter');
    const rows = Array.from(document.querySelectorAll('.pr-row'));
    const emptyBox = document.getElementById('empty-reviews');

    let activeLang = 'all';

    function getFilteredReviewRows() {
        const q = searchInput.value.trim().toLowerCase();
        const cat = catSelect.value;
        const diff = diffSelect.value;
        const st = statusSelect.value;

        return rows.filter(row => {
            const mLang = (activeLang === 'all' || row.dataset.lang === activeLang);
            const mCat = (cat === 'all' || row.dataset.category === cat);
            const mDiff = (diff === 'all' || row.dataset.difficulty === diff);
            const mSt = (st === 'all' || row.dataset.status === st);
            const mQ = (!q || row.dataset.search.includes(q));
            return mLang && mCat && mDiff && mSt && mQ;
        });
    }

    function applyReviewFilters() {
        const filtered = new Set(getFilteredReviewRows());
        rows.forEach(row => {
            row.style.display = filtered.has(row) ? 'grid' : 'none';
        });
        emptyBox.style.display = (filtered.size === 0) ? 'block' : 'none';
    }

    function openRandomReview() {
        let pool = getFilteredReviewRows();
        if (pool.length === 0) pool = rows;
        const unsolved = pool.filter(r => r.dataset.status !== 'solved');
        const targetPool = unsolved.length > 0 ? unsolved : pool;
        const pick = targetPool[Math.floor(Math.random() * targetPool.length)];
        if (pick) window.location.href = pick.getAttribute('href');
    }

    langTabs.forEach(tab => {
        tab.addEventListener('click', () => {
            langTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            activeLang = tab.dataset.lang;
            applyReviewFilters();
        });
    });

    searchInput.addEventListener('input', applyReviewFilters);
    catSelect.addEventListener('change', applyReviewFilters);
    diffSelect.addEventListener('change', applyReviewFilters);
    statusSelect.addEventListener('change', applyReviewFilters);

    function resetReviewFilters() {
        activeLang = 'all';
        langTabs.forEach(t => t.classList.toggle('active', t.dataset.lang === 'all'));
        searchInput.value = '';
        catSelect.value = 'all';
        diffSelect.value = 'all';
        statusSelect.value = 'all';
        applyReviewFilters();
    }
</script>

<?php require_once "components/footer.php"; ?>