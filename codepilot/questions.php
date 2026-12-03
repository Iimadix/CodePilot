<?php 
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    require_once "php/config/connect.php"; 

    $userId = intval($_SESSION['user']['id'] ?? 0);

    $counts_query = "
        SELECT l.code, COUNT(q.id) as total 
        FROM languages l 
        LEFT JOIN questions q ON l.id = q.language_id AND q.is_active = 1 
        GROUP BY l.id
    ";
    $counts_result = mysqli_query($conn, $counts_query);
    $q_counts = [];
    while ($row = mysqli_fetch_assoc($counts_result)) {
        $q_counts[$row['code']] = $row['total'];
    }

    $bookmarksCount = 0;
    if ($userId > 0) {
        $stmtB = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM saved_questions WHERE user_id = ?");
        mysqli_stmt_bind_param($stmtB, "i", $userId);
        mysqli_stmt_execute($stmtB);
        $bookmarksCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($stmtB))['cnt'] ?? 0);
    }

    function getCount($code, $q_counts) {
        return $q_counts[$code] ?? 0;
    }

    $page_title = "CodePilot - База вопросов";
    $extra_css = "questionsstyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
  <div class="main">
    
    <section class="sectionOne">
        <div class="page-eyebrow">
            <span class="status-dot"></span>
            <span>База знаний с разборами ответов</span>
        </div>
        <div class="text">
            <h1>Вопросы с собеседований</h1>
            <h4>Изучайте теорию, разбирайте сложные темы и готовьтесь к каверзным вопросам по технологиям.</h4>
        </div>
    </section>

    <div class="q-search-panel">
        <div class="q-search-box">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="11" cy="11" r="8"></circle>
                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="text" id="global-q-search" placeholder="Поиск по всем вопросам (например: GIL, JOIN, замыкания, Flexbox)...">
        </div>

        <button type="button" class="bookmarks-toggle-btn" id="btn-show-bookmarks" onclick="toggleBookmarksView()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
            </svg>
            Мои закладки <span id="global-bm-count"><?php echo $bookmarksCount; ?></span>
        </button>
    </div>

    <section class="search-results-section" id="search-results-box" style="display: none;">
        <div class="sr-header">
            <h3 id="sr-title">Результаты поиска</h3>
            <button type="button" class="sr-close-btn" onclick="closeSearchBox()">Закрыть</button>
        </div>
        <div class="sr-list" id="sr-list"></div>
    </section>

    <section class="category-section">
        <div class="category-head">
            <span class="cat-index">01 / BACKEND</span>
            <h2 class="category-title">Backend-разработка</h2>
        </div>
        <div class="cards-wrapper">
            <a href="language_view.php?id=python" class="card">
                <div class="card__bg" style="background-image: url('images/pythoncardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/python.svg" alt="Python">
                        <h3>Python</h3>
                    </div>
                    <p>ООП, декораторы, многопоточность и работа с GIL. Всё для Backend-разработчика.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('python', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>

            <a href="language_view.php?id=cpp" class="card">
                <div class="card__bg" style="background-image: url('images/c++cardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/c++.svg" alt="C++">
                        <h3>C++</h3>
                    </div>
                    <p>Управление памятью, шаблоны, STL и стандарты C++17/20.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('cpp', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>

            <a href="language_view.php?id=csharp" class="card">
                <div class="card__bg" style="background-image: url('images/сsharpcardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/csharp.svg" alt="C#">
                        <h3>C#</h3>
                    </div>
                    <p>ООП, .NET, LINQ, асинхронность и разработка корпоративных приложений.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('csharp', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <section class="category-section">
        <div class="category-head">
            <span class="cat-index">02 / FRONTEND</span>
            <h2 class="category-title">Frontend-разработка</h2>
        </div>
        <div class="cards-wrapper">
            <a href="language_view.php?id=js" class="card">
                <div class="card__bg" style="background-image: url('images/jscardbg.png');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/javascript.png" alt="JS">
                        <h3>JavaScript</h3>
                    </div>
                    <p>Замыкания, Event Loop, асинхронность и современные стандарты ES6+.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('js', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>

            <a href="language_view.php?id=html" class="card">
                <div class="card__bg" style="background-image: url('images/htmlcardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/html.svg" alt="HTML">
                        <h3>HTML</h3>
                    </div>
                    <p>Семантика, структура документа, формы и основы доступности (A11y).</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('html', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>

            <a href="language_view.php?id=css" class="card">
                <div class="card__bg" style="background-image: url('images/csscardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/css.svg" alt="CSS">
                        <h3>CSS</h3>
                    </div>
                    <p>Flexbox, Grid, анимации, препроцессоры и методологии верстки.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('css', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <section class="category-section">
        <div class="category-head">
            <span class="cat-index">03 / DATABASE</span>
            <h2 class="category-title">Базы данных</h2>
        </div>
        <div class="cards-wrapper">
            <a href="language_view.php?id=sql" class="card">
                <div class="card__bg" style="background-image: url('images/sqlcardbg.jpg');"></div>
                <div class="card__content">
                    <div class="card__header">
                        <img src="images/sql.png" alt="SQL">
                        <h3>SQL</h3>
                    </div>
                    <p>Проектирование БД, JOIN-ы, индексы, транзакции и оптимизация запросов.</p>
                    <div class="card__footer">
                        <span class="q-badge"><?php echo getCount('sql', $q_counts); ?> вопросов</span>
                        <span class="q-open">Открыть →</span>
                    </div>
                </div>
            </a>
        </div>
    </section>

  </div>
</main>

<script>
const searchInput = document.getElementById('global-q-search');
const resultsBox = document.getElementById('search-results-box');
const resultsList = document.getElementById('sr-list');
const srTitle = document.getElementById('sr-title');
const bmBtn = document.getElementById('btn-show-bookmarks');
let showingBookmarks = false;
let searchTimer = null;

function escapeHtml(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function bmSvg(filled) {
    return `<svg width="16" height="16" viewBox="0 0 24 24" fill="${filled ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>`;
}

function renderSearchItems(items, emptyText) {
    if (!items || items.length === 0) {
        resultsList.innerHTML = `<p style="color: var(--text-muted); font-size: 14px;">${escapeHtml(emptyText)}</p>`;
        return;
    }

    resultsList.innerHTML = '';
    items.forEach(item => {
        const card = document.createElement('div');
        card.className = 'sr-card';
        card.innerHTML = `
            <div class="sr-card-top">
                <div class="sr-badges">
                    <span class="sr-lang">${escapeHtml(item.lang_title)}</span>
                    <span class="sr-topic">${escapeHtml(item.topic_title)}</span>
                </div>
                <div class="sr-actions">
                    <a href="language_view.php?id=${encodeURIComponent(item.lang_code)}&topic=${item.topic_hash}" class="sr-topic-link">К теме →</a>
                    <button type="button" class="bookmark-btn ${item.is_saved ? 'saved' : ''}" title="В закладки">${bmSvg(item.is_saved)}</button>
                </div>
            </div>
            <div class="sr-question">${escapeHtml(item.question)}</div>
            <div class="sr-answer" style="display: none;">${escapeHtml(item.explanation).replace(/\n/g, '<br>')}</div>
        `;

        const qEl = card.querySelector('.sr-question');
        const aEl = card.querySelector('.sr-answer');
        qEl.onclick = () => {
            aEl.style.display = aEl.style.display === 'none' ? 'block' : 'none';
        };

        const bBtn = card.querySelector('.bookmark-btn');
        bBtn.onclick = async () => {
            const resp = await fetch('php/questions/toggle_bookmark.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'include',
                body: JSON.stringify({ question_id: item.id })
            });
            const res = await resp.json();
            if (!res.success) {
                alert(res.message);
                return;
            }
            bBtn.classList.toggle('saved', res.saved);
            bBtn.innerHTML = bmSvg(res.saved);
            document.getElementById('global-bm-count').innerText = res.total;
            if (showingBookmarks && !res.saved) {
                card.remove();
                if (resultsList.children.length === 0) {
                    renderSearchItems([], 'У вас пока нет сохранённых вопросов.');
                }
            }
        };

        resultsList.appendChild(card);
    });
}

searchInput.addEventListener('input', () => {
    showingBookmarks = false;
    bmBtn.classList.remove('active');
    clearTimeout(searchTimer);
    const val = searchInput.value.trim();
    if (val.length < 2) {
        resultsBox.style.display = 'none';
        return;
    }
    searchTimer = setTimeout(async () => {
        resultsBox.style.display = 'block';
        srTitle.innerText = `Поиск: «${val}»`;
        resultsList.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">Поиск...</p>';
        const resp = await fetch(`php/questions/search_questions.php?q=${encodeURIComponent(val)}`, { credentials: 'include' });
        const data = await resp.json();
        renderSearchItems(data.items, 'По вашему запросу ничего не найдено.');
    }, 250);
});

async function toggleBookmarksView() {
    if (showingBookmarks) {
        closeSearchBox();
        return;
    }
    showingBookmarks = true;
    bmBtn.classList.add('active');
    searchInput.value = '';
    resultsBox.style.display = 'block';
    srTitle.innerText = 'Мои сохранённые вопросы';
    resultsList.innerHTML = '<p style="color: var(--text-muted); font-size: 14px;">Загрузка закладок...</p>';

    const resp = await fetch('php/questions/search_questions.php?bookmarks=1', { credentials: 'include' });
    const data = await resp.json();
    if (!data.success) {
        renderSearchItems([], data.message || 'Войдите в аккаунт.');
        return;
    }
    renderSearchItems(data.items, 'У вас пока нет сохранённых вопросов. Нажмите на иконку закладки рядом с любым вопросом.');
}

function closeSearchBox() {
    showingBookmarks = false;
    bmBtn.classList.remove('active');
    searchInput.value = '';
    resultsBox.style.display = 'none';
}
</script>

<?php require_once "components/footer.php"; ?>