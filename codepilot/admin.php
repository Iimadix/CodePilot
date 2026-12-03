<?php
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    if (!isset($_SESSION['user']['id'])) {
        header("Location: auth.php");
        exit;
    }

    $currentUserId = intval($_SESSION['user']['id']);
    $stmtRole = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmtRole, "i", $currentUserId);
    mysqli_stmt_execute($stmtRole);
    $roleData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRole));

    if (!$roleData || $roleData['role'] !== 'admin') {
        header("Location: index.php");
        exit;
    }
    $_SESSION['user']['role'] = 'admin';

    $cntUsers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM users"))['c'];
    $cntQuestions = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM questions"))['c'];
    $cntCoding = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM coding_tasks"))['c'];
    $cntReviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM review_tasks"))['c'];
    $cntSubs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM coding_submissions"))['c'];

    $langs = mysqli_fetch_all(mysqli_query($conn, "SELECT id, title FROM languages ORDER BY id ASC"), MYSQLI_ASSOC);
    $topics = mysqli_fetch_all(mysqli_query($conn, "
        SELECT t.id, t.language_id, t.title, l.title AS lang_title,
               (SELECT COUNT(*) FROM questions q WHERE q.topic_id = t.id) AS q_cnt
        FROM topics t
        JOIN languages l ON t.language_id = l.id
        ORDER BY t.language_id ASC, t.id ASC
    "), MYSQLI_ASSOC);

    $questionsList = mysqli_fetch_all(mysqli_query($conn, "
        SELECT q.id, q.question, q.difficulty, q.multiple_answers, q.is_active, q.language_id, l.title AS lang_title, t.title AS topic_title
        FROM questions q
        LEFT JOIN languages l ON q.language_id = l.id
        LEFT JOIN topics t ON q.topic_id = t.id
        ORDER BY q.id DESC
    "), MYSQLI_ASSOC);

    $codingList = mysqli_fetch_all(mysqli_query($conn, "
        SELECT id, title, task_type, difficulty, category, is_active
        FROM coding_tasks
        ORDER BY id DESC
    "), MYSQLI_ASSOC);

    $reviewList = mysqli_fetch_all(mysqli_query($conn, "
        SELECT id, title, language_code, difficulty, category, is_active
        FROM review_tasks
        ORDER BY id DESC
    "), MYSQLI_ASSOC);

    $usersList = mysqli_fetch_all(mysqli_query($conn, "
        SELECT u.id, u.login, u.nickname, u.email, u.level, u.role,
               (SELECT COUNT(*) FROM interviews i WHERE i.user_id = u.id AND i.status = 'completed') AS interviews_cnt,
               (SELECT COUNT(DISTINCT task_id) FROM coding_submissions cs WHERE cs.user_id = u.id AND cs.status = 'Accepted') AS coding_cnt
        FROM users u
        ORDER BY u.id ASC
    "), MYSQLI_ASSOC);

    // Аналитика: сложные вопросы, сложные задачи кодинга, Code Review и интервью по стекам
    $hardQuestions = mysqli_fetch_all(mysqli_query($conn, "
        SELECT q.id, q.question, l.title AS lang_title,
               COUNT(ia.id) AS total_ans,
               SUM(CASE WHEN ia.is_correct = 0 THEN 1 ELSE 0 END) AS wrong_ans,
               ROUND(AVG(CASE WHEN ia.is_correct = 0 THEN 1 ELSE 0 END) * 100) AS fail_pct
        FROM interview_answers ia
        JOIN questions q ON ia.question_id = q.id
        LEFT JOIN languages l ON q.language_id = l.id
        GROUP BY q.id, q.question, l.title
        HAVING total_ans >= 1
        ORDER BY fail_pct DESC, wrong_ans DESC
        LIMIT 12
    "), MYSQLI_ASSOC);

    $hardCoding = mysqli_fetch_all(mysqli_query($conn, "
        SELECT ct.id, ct.title, ct.difficulty, ct.task_type,
               COUNT(cs.id) AS total_subs,
               SUM(CASE WHEN cs.status = 'Accepted' THEN 1 ELSE 0 END) AS acc_cnt,
               ROUND(AVG(CASE WHEN cs.status = 'Accepted' THEN 1 ELSE 0 END) * 100) AS acc_pct
        FROM coding_submissions cs
        JOIN coding_tasks ct ON cs.task_id = ct.id
        GROUP BY ct.id, ct.title, ct.difficulty, ct.task_type
        ORDER BY acc_pct ASC, total_subs DESC
        LIMIT 12
    "), MYSQLI_ASSOC);

    $reviewAnalytics = mysqli_fetch_all(mysqli_query($conn, "
        SELECT rt.id, rt.title, rt.language_code, rt.difficulty,
               COUNT(rp.id) AS completions,
               COALESCE(ROUND(AVG(rp.accuracy)), 0) AS avg_acc,
               COALESCE(ROUND(AVG(rp.mistakes_count), 1), 0) AS avg_mistakes
        FROM review_tasks rt
        LEFT JOIN review_progress rp ON rt.id = rp.review_id
        GROUP BY rt.id, rt.title, rt.language_code, rt.difficulty
        ORDER BY completions DESC, avg_acc ASC
    "), MYSQLI_ASSOC);

    $langInterviewStats = mysqli_fetch_all(mysqli_query($conn, "
        SELECT l.title AS lang_title,
               COUNT(i.id) AS total_interviews,
               ROUND(AVG(i.score)) AS avg_score
        FROM interviews i
        JOIN languages l ON i.language_id = l.id
        WHERE i.status = 'completed'
        GROUP BY l.id, l.title
        ORDER BY total_interviews DESC
    "), MYSQLI_ASSOC);

    $page_title = "CodePilot - Админ-панель";
    $extra_css = "adminstyle.css";
    require_once "components/header.php";
?>

<main class="container">
    <div class="admin-page">
        <div class="admin-header">
            <div>
                <div class="admin-eyebrow"><span class="status-dot"></span><span>CONTROL PANEL</span></div>
                <h1>Панель администратора</h1>
                <p>Полное управление вопросами, задачами кодинга, Code Review, темами и аналитикой</p>
            </div>
        </div>

        <div class="admin-stats-row">
            <div class="astat-card"><div class="astat-num"><?php echo $cntUsers; ?></div><div class="astat-lab">Пользователей</div></div>
            <div class="astat-card"><div class="astat-num"><?php echo $cntQuestions; ?></div><div class="astat-lab">Вопросов в базе</div></div>
            <div class="astat-card"><div class="astat-num"><?php echo $cntCoding; ?></div><div class="astat-lab">Задач Кодинга</div></div>
            <div class="astat-card"><div class="astat-num"><?php echo $cntReviews; ?></div><div class="astat-lab">Code Review</div></div>
            <div class="astat-card"><div class="astat-num"><?php echo $cntSubs; ?></div><div class="astat-lab">Посылок кода</div></div>
        </div>

        <div class="admin-tabs">
            <button type="button" class="admin-tab active" onclick="switchAdminTab('questions', this)">Вопросы</button>
            <button type="button" class="admin-tab" onclick="switchAdminTab('coding', this)">Задачи (Кодинг)</button>
            <button type="button" class="admin-tab" onclick="switchAdminTab('reviews', this)">Code Review</button>
            <button type="button" class="admin-tab" onclick="switchAdminTab('topics', this)">Темы</button>
            <button type="button" class="admin-tab" onclick="switchAdminTab('analytics', this)">Аналитика</button>
            <button type="button" class="admin-tab" onclick="switchAdminTab('users', this)">Пользователи</button>
        </div>

        <div id="admin-msg" class="admin-msg"></div>

        <!-- ВКЛАДКА 1: ВОПРОСЫ -->
        <section id="pane-questions" class="admin-pane">
            <div class="admin-card">
                <h3>Добавить новый вопрос</h3>
                <form onsubmit="submitQuestion(event)">
                    <div class="form-grid-4">
                        <div class="f-field">
                            <label>Язык / Технология</label>
                            <select id="q-lang" class="f-select" onchange="syncTopicOptions('q-lang', 'q-topic')">
                                <?php foreach ($langs as $l): ?>
                                    <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Тема</label>
                            <select id="q-topic" class="f-select"></select>
                        </div>
                        <div class="f-field">
                            <label>Уровень (для собеседований)</label>
                            <select id="q-exp" class="f-select">
                                <option value="1">Trainee</option>
                                <option value="2" selected>Junior</option>
                                <option value="3">Middle</option>
                                <option value="4">Senior</option>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Сложность (в базе)</label>
                            <select id="q-diff" class="f-select">
                                <option value="1">Легкий (Trainee)</option>
                                <option value="2" selected>Средний (Junior/Middle)</option>
                                <option value="3">Сложный (Senior)</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="f-field">
                            <label>Текст вопроса</label>
                            <textarea id="q-text" class="f-textarea" required placeholder="Например: В чём разница между..."></textarea>
                        </div>
                        <div class="f-field">
                            <label>Разбор ответа (для Базы знаний)</label>
                            <textarea id="q-expl" class="f-textarea" required placeholder="Подробное объяснение..."></textarea>
                        </div>
                    </div>

                    <div class="f-field" style="margin-bottom: 14px;">
                        <label>Варианты ответов (отметьте галочкой правильные; если 2+, включится мультивыбор)</label>
                        <div class="ans-row"><input type="checkbox" name="q-corr" value="0" checked><input type="text" class="f-input q-ans-input" required placeholder="Вариант 1"></div>
                        <div class="ans-row"><input type="checkbox" name="q-corr" value="1"><input type="text" class="f-input q-ans-input" required placeholder="Вариант 2"></div>
                        <div class="ans-row"><input type="checkbox" name="q-corr" value="2"><input type="text" class="f-input q-ans-input" required placeholder="Вариант 3"></div>
                        <div class="ans-row"><input type="checkbox" name="q-corr" value="3"><input type="text" class="f-input q-ans-input" required placeholder="Вариант 4"></div>
                    </div>

                    <button type="submit" class="admin-btn-primary">Добавить вопрос</button>
                </form>
            </div>

            <div class="admin-card">
                <h3>Все вопросы (<?php echo count($questionsList); ?>)</h3>
                <div class="filter-strip">
                    <input type="text" id="aq-search" class="f-input" style="max-width: 340px;" placeholder="Поиск по ID (#530 или 530) или тексту..." oninput="filterAdminQuestions()">
                    <select id="aq-lang-filter" class="f-select" style="max-width: 220px;" onchange="filterAdminQuestions()">
                        <option value="all">Все языки</option>
                        <?php foreach ($langs as $l): ?>
                            <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table" id="aq-table">
                        <thead>
                            <tr><th>ID</th><th>Язык / Тема</th><th>Вопрос</th><th>Статус</th><th>Действия</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($questionsList as $q): ?>
                                <tr class="aq-row" data-id="<?php echo $q['id']; ?>" data-lang="<?php echo $q['language_id']; ?>" data-text="<?php echo htmlspecialchars(mb_strtolower($q['question'])); ?>">
                                    <td>#<?php echo $q['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($q['lang_title'] ?? ''); ?></strong>
                                        <?php if (!empty($q['multiple_answers'])): ?>
                                            <span class="tbl-pill pill-admin" style="margin-left:4px;">Мульти</span>
                                        <?php endif; ?>
                                        <br><span style="font-size:12px;color:var(--text-muted);"><?php echo htmlspecialchars($q['topic_title'] ?: 'Разное'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($q['question']); ?></td>
                                    <td><span class="tbl-pill <?php echo $q['is_active'] ? 'pill-on' : 'pill-off'; ?>"><?php echo $q['is_active'] ? 'Активен' : 'Скрыт'; ?></span></td>
                                    <td>
                                        <div class="tbl-actions">
                                            <button type="button" class="tbl-btn edit" onclick="openEditQuestion(<?php echo $q['id']; ?>)">Изменить</button>
                                            <button type="button" class="tbl-btn" onclick="apiAction({action:'toggle_question', id:<?php echo $q['id']; ?>})"><?php echo $q['is_active'] ? 'Скрыть' : 'Включить'; ?></button>
                                            <button type="button" class="tbl-btn del" onclick="deleteItem('delete_question', <?php echo $q['id']; ?>)">Удалить</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ВКЛАДКА 2: КОДИНГ -->
        <section id="pane-coding" class="admin-pane" style="display: none;">
            <div class="admin-card">
                <h3>Добавить задачу в Кодинг</h3>
                <form onsubmit="submitCodingTask(event)">
                    <div class="form-grid-4">
                        <div class="f-field">
                            <label>Тип задачи</label>
                            <select id="ct-type" class="f-select" onchange="toggleCodingFields()">
                                <option value="algorithm">Алгоритмы (Python + JS)</option>
                                <option value="sql">Базы данных (SQL)</option>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Название</label>
                            <input type="text" id="ct-title" class="f-input" required placeholder="Например: Сумма массива">
                        </div>
                        <div class="f-field">
                            <label>Сложность</label>
                            <select id="ct-diff" class="f-select">
                                <option value="Easy">Easy</option>
                                <option value="Medium">Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Категория</label>
                            <input type="text" id="ct-cat" class="f-input" required placeholder="Массивы / SQL: SELECT">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="f-field">
                            <label>Условие задачи</label>
                            <textarea id="ct-desc" class="f-textarea" required></textarea>
                        </div>
                        <div class="f-field">
                            <label>Подсказка (необязательно)</label>
                            <textarea id="ct-hint" class="f-textarea" placeholder="Наводящая подсказка..."></textarea>
                        </div>
                    </div>

                    <div id="ct-algo-fields">
                        <div class="form-grid-2">
                            <div class="f-field"><label>Имя функции (Python)</label><input type="text" id="ct-fn-py" class="f-input mono" value="solve"></div>
                            <div class="f-field"><label>Имя функции (JS)</label><input type="text" id="ct-fn-js" class="f-input mono" value="solve"></div>
                        </div>
                        <div class="form-grid-2">
                            <div class="f-field"><label>Стартовый код (Python)</label><textarea id="ct-st-py" class="f-textarea mono">def solve(nums):
    pass</textarea></div>
                            <div class="f-field"><label>Стартовый код (JS)</label><textarea id="ct-st-js" class="f-textarea mono">function solve(nums) {
    
}</textarea></div>
                        </div>
                        <div class="form-grid-2">
                            <div class="f-field"><label>Тест-кейс: Вход (JSON-массив аргументов)</label><input type="text" id="ct-in" class="f-input mono" value="[[1, 2, 3]]"></div>
                            <div class="f-field"><label>Тест-кейс: Ожидаемый вывод (JSON)</label><input type="text" id="ct-out" class="f-input mono" value="6"></div>
                        </div>
                    </div>

                    <div id="ct-sql-fields" style="display: none;">
                        <div class="form-grid-2">
                            <div class="f-field"><label>SQL Схема (CREATE TABLE)</label><textarea id="ct-sql-schema" class="f-textarea mono">CREATE TABLE items (id INTEGER, price INTEGER);</textarea></div>
                            <div class="f-field"><label>SQL Данные (INSERT INTO)</label><textarea id="ct-sql-seed" class="f-textarea mono">INSERT INTO items VALUES (1, 100), (2, 200);</textarea></div>
                        </div>
                        <div class="form-grid-2">
                            <div class="f-field"><label>Стартовый SQL</label><textarea id="ct-sql-st" class="f-textarea mono">SELECT * FROM items;</textarea></div>
                            <div class="f-field"><label>Ожидаемые строки (JSON)</label><textarea id="ct-sql-exp" class="f-textarea mono">[{"id":1,"price":100},{"id":2,"price":200}]</textarea></div>
                        </div>
                    </div>

                    <button type="submit" class="admin-btn-primary">Добавить задачу</button>
                </form>
            </div>

            <div class="admin-card">
                <h3>Все задачи Кодинга (<?php echo count($codingList); ?>)</h3>
                <div class="filter-strip">
                    <input type="text" id="ac-search" class="f-input" style="max-width: 340px;" placeholder="Поиск по ID (#12 или 12) или названию..." oninput="filterSimpleTable('ac-search', '#ac-table .ac-row')">
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="ac-table">
                        <thead><tr><th>ID</th><th>Название</th><th>Тип</th><th>Сложность</th><th>Статус</th><th>Действия</th></tr></thead>
                        <tbody>
                            <?php foreach ($codingList as $c): ?>
                                <tr class="ac-row" data-id="<?php echo $c['id']; ?>" data-text="<?php echo htmlspecialchars(mb_strtolower($c['title'] . ' ' . $c['category'])); ?>">
                                    <td>#<?php echo $c['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($c['title']); ?></strong><br><span style="font-size:12px;color:var(--text-muted);"><?php echo htmlspecialchars($c['category']); ?></span></td>
                                    <td><?php echo strtoupper($c['task_type']); ?></td>
                                    <td><?php echo htmlspecialchars($c['difficulty']); ?></td>
                                    <td><span class="tbl-pill <?php echo $c['is_active'] ? 'pill-on' : 'pill-off'; ?>"><?php echo $c['is_active'] ? 'Активна' : 'Скрыта'; ?></span></td>
                                    <td>
                                        <div class="tbl-actions">
                                            <button type="button" class="tbl-btn edit" onclick="openEditCoding(<?php echo $c['id']; ?>)">Изменить</button>
                                            <button type="button" class="tbl-btn" onclick="apiAction({action:'toggle_coding', id:<?php echo $c['id']; ?>})"><?php echo $c['is_active'] ? 'Скрыть' : 'Включить'; ?></button>
                                            <button type="button" class="tbl-btn del" onclick="deleteItem('delete_coding', <?php echo $c['id']; ?>)">Удалить</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ВКЛАДКА 3: CODE REVIEW -->
        <section id="pane-reviews" class="admin-pane" style="display: none;">
            <div class="admin-card">
                <h3>Добавить кейс Code Review</h3>
                <form onsubmit="submitReviewForm(event, 'add')">
                    <div class="form-grid-4">
                        <div class="f-field">
                            <label>Название кейса</label>
                            <input type="text" id="rv-add-title" class="f-input" required placeholder="Например: Утечка памяти в кэше">
                        </div>
                        <div class="f-field">
                            <label>Язык</label>
                            <select id="rv-add-lang" class="f-select">
                                <option value="cpp">C++</option>
                                <option value="csharp">C#</option>
                                <option value="python">Python</option>
                                <option value="js">JavaScript</option>
                                <option value="sql">SQL</option>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Сложность</label>
                            <select id="rv-add-diff" class="f-select">
                                <option value="Easy">Easy</option>
                                <option value="Medium">Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Категория</label>
                            <input type="text" id="rv-add-cat" class="f-input" required placeholder="Безопасность / Память">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="f-field">
                            <label>Описание задачи для ревью</label>
                            <textarea id="rv-add-desc" class="f-textarea" required placeholder="Короткий контекст: что делает этот код и сколько проблем нужно найти..."></textarea>
                        </div>
                        <div class="f-field">
                            <label>Итоговый разбор (откроется после прохождения)</label>
                            <textarea id="rv-add-expl" class="f-textarea" required placeholder="Почему это было ошибкой и как правильно..."></textarea>
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="f-field">
                            <label>Код с ошибками (строки нумеруются с 1)</label>
                            <textarea id="rv-add-buggy" class="f-textarea mono" style="min-height:150px;" required placeholder="Вставьте код на проверку..."></textarea>
                        </div>
                        <div class="f-field">
                            <label>Исправленный эталонный код</label>
                            <textarea id="rv-add-fixed" class="f-textarea mono" style="min-height:150px;" required placeholder="Вставьте исправленный вариант..."></textarea>
                        </div>
                    </div>

                    <div class="f-field" style="margin-bottom: 14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <label style="margin:0;">Проблемы в коде (минимум 1)</label>
                            <button type="button" class="admin-btn-secondary" onclick="addReviewIssueRow('rv-add-issues')">+ Добавить проблему</button>
                        </div>
                        <div id="rv-add-issues"></div>
                    </div>

                    <button type="submit" class="admin-btn-primary">Добавить Code Review</button>
                </form>
            </div>

            <div class="admin-card">
                <h3>Кейсы Code Review (<?php echo count($reviewList); ?>)</h3>
                <div class="filter-strip">
                    <input type="text" id="ar-search" class="f-input" style="max-width: 340px;" placeholder="Поиск по ID (#5 или 5) или названию..." oninput="filterSimpleTable('ar-search', '#ar-table .ar-row')">
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="ar-table">
                        <thead><tr><th>ID</th><th>Название</th><th>Язык</th><th>Сложность</th><th>Статус</th><th>Действия</th></tr></thead>
                        <tbody>
                            <?php foreach ($reviewList as $rv): ?>
                                <tr class="ar-row" data-id="<?php echo $rv['id']; ?>" data-text="<?php echo htmlspecialchars(mb_strtolower($rv['title'] . ' ' . $rv['category'] . ' ' . $rv['language_code'])); ?>">
                                    <td>#<?php echo $rv['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($rv['title']); ?></strong><br><span style="font-size:12px;color:var(--text-muted);"><?php echo htmlspecialchars($rv['category']); ?></span></td>
                                    <td><?php echo strtoupper($rv['language_code']); ?></td>
                                    <td><?php echo htmlspecialchars($rv['difficulty']); ?></td>
                                    <td><span class="tbl-pill <?php echo $rv['is_active'] ? 'pill-on' : 'pill-off'; ?>"><?php echo $rv['is_active'] ? 'Активен' : 'Скрыт'; ?></span></td>
                                    <td>
                                        <div class="tbl-actions">
                                            <button type="button" class="tbl-btn edit" onclick="openEditReview(<?php echo $rv['id']; ?>)">Изменить</button>
                                            <button type="button" class="tbl-btn" onclick="apiAction({action:'toggle_review', id:<?php echo $rv['id']; ?>})"><?php echo $rv['is_active'] ? 'Скрыть' : 'Включить'; ?></button>
                                            <button type="button" class="tbl-btn del" onclick="deleteItem('delete_review', <?php echo $rv['id']; ?>)">Удалить</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ВКЛАДКА 4: ТЕМЫ (TOPICS) -->
        <section id="pane-topics" class="admin-pane" style="display: none;">
            <div class="admin-card">
                <h3>Добавить новую тему</h3>
                <form onsubmit="submitAddTopic(event)">
                    <div class="form-grid-3" style="align-items: end;">
                        <div class="f-field">
                            <label>Язык / Технология</label>
                            <select id="tp-add-lang" class="f-select">
                                <?php foreach ($langs as $l): ?>
                                    <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['title']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="f-field">
                            <label>Название темы</label>
                            <input type="text" id="tp-add-title" class="f-input" required placeholder="Например: Генераторы и декораторы">
                        </div>
                        <div>
                            <button type="submit" class="admin-btn-primary" style="width:100%;">Добавить тему</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="admin-card">
                <h3>Все темы базы знаний (<?php echo count($topics); ?>)</h3>
                <div class="filter-strip">
                    <select id="tp-lang-filter" class="f-select" style="max-width:240px;" onchange="filterTopicsTable()">
                        <option value="all">Все языки</option>
                        <?php foreach ($langs as $l): ?>
                            <option value="<?php echo $l['id']; ?>"><?php echo htmlspecialchars($l['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="tp-table">
                        <thead><tr><th>ID</th><th>Язык</th><th>Название темы</th><th>Вопросов</th><th>Действия</th></tr></thead>
                        <tbody>
                            <?php foreach ($topics as $tp): ?>
                                <tr class="tp-row" data-lang="<?php echo $tp['language_id']; ?>">
                                    <td>#<?php echo $tp['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($tp['lang_title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($tp['title']); ?></td>
                                    <td><span class="tbl-pill pill-user"><?php echo $tp['q_cnt']; ?></span></td>
                                    <td>
                                        <div class="tbl-actions">
                                            <button type="button" class="tbl-btn edit" onclick='openEditTopic(<?php echo $tp["id"]; ?>, <?php echo $tp["language_id"]; ?>, <?php echo json_encode($tp["title"]); ?>)'>Изменить</button>
                                            <button type="button" class="tbl-btn del" onclick="deleteItem('delete_topic', <?php echo $tp['id']; ?>)">Удалить</button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ВКЛАДКА 5: АНАЛИТИКА -->
        <section id="pane-analytics" class="admin-pane" style="display: none;">
            <div class="analytics-grid">
                <div class="admin-card">
                    <h3>Топ сложных вопросов (по % ошибок)</h3>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Вопрос</th><th>Стек</th><th>Ошибок</th></tr></thead>
                            <tbody>
                                <?php if (empty($hardQuestions)): ?>
                                    <tr><td colspan="4" style="text-align:center;color:var(--text-muted);">Пока недостаточно ответов</td></tr>
                                <?php else: foreach ($hardQuestions as $hq): ?>
                                    <tr>
                                        <td>#<?php echo $hq['id']; ?></td>
                                        <td><?php echo htmlspecialchars($hq['question']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($hq['lang_title'] ?? ''); ?></strong></td>
                                        <td style="white-space:nowrap;">
                                            <span class="an-bar-wrap"><span class="an-bar-fill an-fill-bad" style="width:<?php echo $hq['fail_pct']; ?>%;"></span></span>
                                            <span class="tbl-pill <?php echo $hq['fail_pct'] >= 60 ? 'pill-off' : 'pill-warn'; ?>"><?php echo $hq['fail_pct']; ?>% (<?php echo $hq['wrong_ans']; ?>/<?php echo $hq['total_ans']; ?>)</span>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-card">
                    <h3>Топ сложных задач кодинга (по % Accepted)</h3>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Задача</th><th>Сложн.</th><th>Успех</th></tr></thead>
                            <tbody>
                                <?php if (empty($hardCoding)): ?>
                                    <tr><td colspan="4" style="text-align:center;color:var(--text-muted);">Пока нет отправок кода</td></tr>
                                <?php else: foreach ($hardCoding as $hc): ?>
                                    <tr>
                                        <td>#<?php echo $hc['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($hc['title']); ?></strong><br><span style="font-size:11.5px;color:var(--text-muted);"><?php echo strtoupper($hc['task_type']); ?></span></td>
                                        <td><?php echo htmlspecialchars($hc['difficulty']); ?></td>
                                        <td style="white-space:nowrap;">
                                            <span class="an-bar-wrap"><span class="an-bar-fill an-fill-ok" style="width:<?php echo $hc['acc_pct']; ?>%;"></span></span>
                                            <span class="tbl-pill <?php echo $hc['acc_pct'] >= 50 ? 'pill-on' : 'pill-off'; ?>"><?php echo $hc['acc_pct']; ?>% (<?php echo $hc['acc_cnt']; ?>/<?php echo $hc['total_subs']; ?>)</span>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-card">
                    <h3>Статистика Code Review</h3>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Кейс</th><th>Язык</th><th>Решений</th><th>Ср. точность</th></tr></thead>
                            <tbody>
                                <?php foreach ($reviewAnalytics as $ra): ?>
                                    <tr>
                                        <td><strong>#<?php echo $ra['id']; ?> <?php echo htmlspecialchars($ra['title']); ?></strong></td>
                                        <td><?php echo strtoupper($ra['language_code']); ?></td>
                                        <td><?php echo $ra['completions']; ?></td>
                                        <td>
                                            <?php if ($ra['completions'] > 0): ?>
                                                <span class="tbl-pill <?php echo $ra['avg_acc'] >= 70 ? 'pill-on' : 'pill-warn'; ?>"><?php echo $ra['avg_acc']; ?>% (ош. <?php echo $ra['avg_mistakes']; ?>)</span>
                                            <?php else: ?>
                                                <span style="color:var(--text-faint);">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="admin-card">
                    <h3>Завершённые интервью по технологиям</h3>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Технология</th><th>Прохождений</th><th>Средний балл</th></tr></thead>
                            <tbody>
                                <?php if (empty($langInterviewStats)): ?>
                                    <tr><td colspan="3" style="text-align:center;color:var(--text-muted);">Нет завершённых интервью</td></tr>
                                <?php else: foreach ($langInterviewStats as $ls): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($ls['lang_title']); ?></strong></td>
                                        <td><?php echo $ls['total_interviews']; ?></td>
                                        <td><span class="tbl-pill <?php echo $ls['avg_score'] >= 70 ? 'pill-on' : 'pill-warn'; ?>"><?php echo $ls['avg_score']; ?>%</span></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- ВКЛАДКА 6: ПОЛЬЗОВАТЕЛИ -->
        <section id="pane-users" class="admin-pane" style="display: none;">
            <div class="admin-card">
                <h3>Пользователи платформы (<?php echo count($usersList); ?>)</h3>
                <div class="filter-strip">
                    <input type="text" id="au-search" class="f-input" style="max-width: 340px;" placeholder="Поиск по ID (#2) или логину/почте..." oninput="filterSimpleTable('au-search', '#au-table .au-row')">
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table" id="au-table">
                        <thead><tr><th>ID</th><th>Логин / Ник</th><th>Email</th><th>Уровень</th><th>Активность</th><th>Роль</th><th>Действия</th></tr></thead>
                        <tbody>
                            <?php foreach ($usersList as $u): ?>
                                <tr class="au-row" data-id="<?php echo $u['id']; ?>" data-text="<?php echo htmlspecialchars(mb_strtolower($u['login'] . ' ' . ($u['nickname'] ?? '') . ' ' . $u['email'])); ?>">
                                    <td>#<?php echo $u['id']; ?></td>
                                    <td><strong>@<?php echo htmlspecialchars($u['login']); ?></strong><br><span style="font-size:12px;color:var(--text-muted);"><?php echo htmlspecialchars($u['nickname'] ?: $u['login']); ?></span></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><?php echo htmlspecialchars($u['level']); ?></td>
                                    <td>Интервью: <?php echo $u['interviews_cnt']; ?> • Задач: <?php echo $u['coding_cnt']; ?></td>
                                    <td><span class="tbl-pill <?php echo $u['role'] === 'admin' ? 'pill-admin' : 'pill-user'; ?>"><?php echo $u['role']; ?></span></td>
                                    <td>
                                        <?php if ($u['id'] != $currentUserId): ?>
                                            <button type="button" class="tbl-btn" onclick="apiAction({action:'toggle_user_role', id:<?php echo $u['id']; ?>})">
                                                <?php echo $u['role'] === 'admin' ? 'Сделать user' : 'Сделать admin'; ?>
                                            </button>
                                        <?php else: ?>
                                            <span style="font-size:12px;color:var(--text-subtle);">Вы</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</main>

<!-- УНИВЕРСАЛЬНАЯ МОДАЛКА РЕДАКТИРОВАНИЯ -->
<div class="admin-modal-overlay" id="edit-modal">
    <div class="admin-modal-card">
        <div class="admin-modal-head">
            <h3 id="edit-modal-title">Редактирование</h3>
            <button type="button" class="admin-modal-close" onclick="closeEditModal()">×</button>
        </div>
        <div class="admin-modal-body" id="edit-modal-body"></div>
        <div class="admin-modal-foot">
            <button type="button" class="admin-btn-secondary" onclick="closeEditModal()">Отмена</button>
            <button type="button" class="admin-btn-primary" id="edit-modal-save">Сохранить</button>
        </div>
    </div>
</div>

<script>
const ALL_LANGS = <?php echo json_encode($langs, JSON_UNESCAPED_UNICODE); ?>;
const ALL_TOPICS = <?php echo json_encode($topics, JSON_UNESCAPED_UNICODE); ?>;

function esc(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function showAdminMsg(text, isOk = true) {
    const el = document.getElementById('admin-msg');
    el.className = 'admin-msg ' + (isOk ? 'ok' : 'err');
    el.innerText = text;
    el.style.display = 'block';
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function switchAdminTab(tab, btn) {
    document.querySelectorAll('.admin-tab').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.admin-pane').forEach(p => p.style.display = 'none');
    document.getElementById('pane-' + tab).style.display = 'block';
    document.getElementById('admin-msg').style.display = 'none';
    sessionStorage.setItem('cp_admin_tab', tab);
}

const savedTab = sessionStorage.getItem('cp_admin_tab');
if (savedTab && document.getElementById('pane-' + savedTab)) {
    const btn = Array.from(document.querySelectorAll('.admin-tab')).find(b => b.getAttribute('onclick').includes("'" + savedTab + "'"));
    if (btn) switchAdminTab(savedTab, btn);
}

function syncTopicOptions(langSelectId, topicSelectId, selectedTopicId = 0) {
    const langId = parseInt(document.getElementById(langSelectId).value, 10);
    const sel = document.getElementById(topicSelectId);
    const filtered = ALL_TOPICS.filter(t => parseInt(t.language_id, 10) === langId);
    sel.innerHTML = '<option value="0">Разное</option>';
    filtered.forEach(t => {
        const opt = document.createElement('option');
        opt.value = t.id;
        opt.innerText = t.title;
        if (parseInt(t.id, 10) === parseInt(selectedTopicId || 0, 10)) opt.selected = true;
sel.appendChild(opt);
    });
}
syncTopicOptions('q-lang', 'q-topic');

function toggleCodingFields() {
    const t = document.getElementById('ct-type').value;
    document.getElementById('ct-algo-fields').style.display = (t === 'algorithm') ? 'block' : 'none';
    document.getElementById('ct-sql-fields').style.display = (t === 'sql') ? 'block' : 'none';
}

function matchesSearchByIdOrText(row, rawQuery) {
    const q = rawQuery.trim().toLowerCase();
    if (!q) return true;
    const idStr = String(row.dataset.id || '');
    if (q.startsWith('#')) {
        const cleanId = q.slice(1).trim();
        return cleanId === '' || idStr === cleanId || idStr.startsWith(cleanId);
    }
    if (/^\d+$/.test(q)) {
        return idStr === q || idStr.includes(q) || (row.dataset.text || '').includes(q);
    }
    return (row.dataset.text || '').includes(q);
}

function filterAdminQuestions() {
    const q = document.getElementById('aq-search').value;
    const lang = document.getElementById('aq-lang-filter').value;
    document.querySelectorAll('#aq-table .aq-row').forEach(row => {
        const mLang = (lang === 'all' || row.dataset.lang === lang);
        const mQ = matchesSearchByIdOrText(row, q);
        row.style.display = (mLang && mQ) ? '' : 'none';
    });
}

function filterSimpleTable(inputId, rowSelector) {
    const q = document.getElementById(inputId).value;
    document.querySelectorAll(rowSelector).forEach(row => {
        row.style.display = matchesSearchByIdOrText(row, q) ? '' : 'none';
    });
}

function filterTopicsTable() {
    const lang = document.getElementById('tp-lang-filter').value;
    document.querySelectorAll('#tp-table .tp-row').forEach(row => {
        row.style.display = (lang === 'all' || row.dataset.lang === lang) ? '' : 'none';
    });
}

async function apiAction(payload, onErrorEl = null) {
    try {
        const resp = await fetch('php/admin/admin_api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify(payload)
        });
        const data = await resp.json();
        if (data.success) {
            location.reload();
        } else if (onErrorEl) {
            onErrorEl.innerText = data.message || 'Ошибка выполнения';
            onErrorEl.style.display = 'block';
        } else {
            showAdminMsg(data.message || 'Ошибка выполнения', false);
        }
    } catch (e) {
        if (onErrorEl) {
            onErrorEl.innerText = 'Ошибка сети';
            onErrorEl.style.display = 'block';
        } else {
            showAdminMsg('Ошибка сети', false);
        }
    }
}

function deleteItem(action, id) {
    if (!confirm('Точно удалить запись #' + id + '?')) return;
    apiAction({ action, id });
}

async function submitQuestion(e) {
    e.preventDefault();
    const answers = Array.from(document.querySelectorAll('.q-ans-input')).map(el => el.value.trim());
    const correct_indexes = Array.from(document.querySelectorAll('input[name="q-corr"]:checked')).map(el => parseInt(el.value, 10));

    await apiAction({
        action: 'add_question',
        language_id: parseInt(document.getElementById('q-lang').value, 10),
        topic_id: parseInt(document.getElementById('q-topic').value, 10),
        experience_level_id: parseInt(document.getElementById('q-exp').value, 10),
        difficulty: parseInt(document.getElementById('q-diff').value, 10),
        question: document.getElementById('q-text').value,
        explanation: document.getElementById('q-expl').value,
        answers,
        correct_indexes
    });
}

async function submitCodingTask(e) {
    e.preventDefault();
    await apiAction({
        action: 'add_coding_task',
        task_type: document.getElementById('ct-type').value,
        title: document.getElementById('ct-title').value,
        difficulty: document.getElementById('ct-diff').value,
        category: document.getElementById('ct-cat').value,
        description: document.getElementById('ct-desc').value,
        hint: document.getElementById('ct-hint').value,
        fn_python: document.getElementById('ct-fn-py').value,
        fn_js: document.getElementById('ct-fn-js').value,
        starter_python: document.getElementById('ct-st-py').value,
        starter_js: document.getElementById('ct-st-js').value,
        test_input: document.getElementById('ct-in').value,
        test_output: document.getElementById('ct-out').value,
        sql_schema: document.getElementById('ct-sql-schema').value,
        sql_seed: document.getElementById('ct-sql-seed').value,
        starter_sql: document.getElementById('ct-sql-st').value,
        sql_expected: document.getElementById('ct-sql-exp').value
    });
}

async function submitAddTopic(e) {
    e.preventDefault();
    await apiAction({
        action: 'add_topic',
        language_id: parseInt(document.getElementById('tp-add-lang').value, 10),
        title: document.getElementById('tp-add-title').value
    });
}

// ==========================================
// БИЛДЕР ПРОБЛЕМ ДЛЯ CODE REVIEW
// ==========================================
let rvIssueUid = 0;

function addReviewIssueRow(containerId, init = null) {
    const box = document.getElementById(containerId);
    const uid = ++rvIssueUid;
    const card = document.createElement('div');
    card.className = 'rv-issue-card';

    const linesVal = init && Array.isArray(init.lines) ? init.lines.join(', ') : '';
    const titleVal = init?.title ?? '';
    const qVal = init?.question ?? '';
    const hintVal = init?.hint ?? '';
    const opts = init?.options ?? ['', '', '', ''];
    const corrIdx = Number.isInteger(init?.correct_index) ? init.correct_index : 0;

    card.innerHTML = `
        <div class="rv-issue-head">
            <strong class="rv-issue-num">Проблема</strong>
            <button type="button" class="tbl-btn del" onclick="removeReviewIssueRow(this, '${containerId}')">Удалить</button>
        </div>
        <div class="form-grid-3">
            <div class="f-field">
                <label>Строки (через запятую)</label>
                <input type="text" class="f-input mono rv-i-lines" required placeholder="Например: 4 или 12, 13" value="${esc(linesVal)}">
            </div>
            <div class="f-field">
                <label>Короткий заголовок проблемы</label>
                <input type="text" class="f-input rv-i-title" required placeholder="Например: Утечка памяти" value="${esc(titleVal)}">
            </div>
            <div class="f-field">
                <label>Подсказка</label>
                <input type="text" class="f-input rv-i-hint" placeholder="Наводящий совет..." value="${esc(hintVal)}">
            </div>
        </div>
        <div class="f-field" style="margin-bottom:10px;">
            <label>Вопрос к пользователю</label>
            <input type="text" class="f-input rv-i-question" required placeholder="Что не так в этой строке?" value="${esc(qVal)}">
        </div>
        <div class="f-field">
            <label>Варианты ответа (отметьте правильный)</label>
            ${[0, 1, 2, 3].map(idx => `
                <div class="ans-row">
                    <input type="radio" name="rv-corr-${uid}" value="${idx}" ${idx === corrIdx ? 'checked' : ''}>
                    <input type="text" class="f-input rv-i-opt" required placeholder="Вариант ${idx + 1}" value="${esc(opts[idx] ?? '')}">
                </div>
            `).join('')}
        </div>
    `;
    box.appendChild(card);
    renumberReviewIssues(containerId);
}

function removeReviewIssueRow(btn, containerId) {
    const box = document.getElementById(containerId);
    if (box.children.length <= 1) {
        alert('В кейсе должна быть минимум 1 проблема.');
        return;
    }
    btn.closest('.rv-issue-card').remove();
    renumberReviewIssues(containerId);
}

function renumberReviewIssues(containerId) {
    const cards = document.querySelectorAll(`#${containerId} .rv-issue-card`);
    cards.forEach((c, idx) => {
        c.querySelector('.rv-issue-num').innerText = `Проблема #${idx + 1}`;
    });
}

function collectReviewIssues(containerId) {
    return Array.from(document.querySelectorAll(`#${containerId} .rv-issue-card`)).map(card => {
        const checkedRadio = card.querySelector('input[type="radio"]:checked');
        return {
            lines: card.querySelector('.rv-i-lines').value,
            title: card.querySelector('.rv-i-title').value,
            hint: card.querySelector('.rv-i-hint').value,
            question: card.querySelector('.rv-i-question').value,
            options: Array.from(card.querySelectorAll('.rv-i-opt')).map(el => el.value),
            correct_index: checkedRadio ? parseInt(checkedRadio.value, 10) : 0
        };
    });
}

addReviewIssueRow('rv-add-issues');

async function submitReviewForm(e, mode) {
    e.preventDefault();
    await apiAction({
        action: 'add_review',
        title: document.getElementById('rv-add-title').value,
        language_code: document.getElementById('rv-add-lang').value,
        difficulty: document.getElementById('rv-add-diff').value,
        category: document.getElementById('rv-add-cat').value,
        description: document.getElementById('rv-add-desc').value,
        explanation: document.getElementById('rv-add-expl').value,
        buggy_code: document.getElementById('rv-add-buggy').value,
        fixed_code: document.getElementById('rv-add-fixed').value,
        issues: collectReviewIssues('rv-add-issues')
    });
}

// ==========================================
// МОДАЛЬНОЕ ОКНО РЕДАКТИРОВАНИЯ
// ==========================================
function openEditModal(title, bodyHtml, onSave) {
    document.getElementById('edit-modal-title').innerText = title;
    document.getElementById('edit-modal-body').innerHTML = `<div id="modal-err" class="admin-msg err"></div>` + bodyHtml;
    document.getElementById('edit-modal').classList.add('active');
    document.body.style.overflow = 'hidden';

    const saveBtn = document.getElementById('edit-modal-save');
    saveBtn.onclick = () => onSave(document.getElementById('modal-err'));
}

function closeEditModal() {
    document.getElementById('edit-modal').classList.remove('active');
    document.body.style.overflow = '';
}

document.getElementById('edit-modal').addEventListener('click', (e) => {
    if (e.target.id === 'edit-modal') closeEditModal();
});

async function openEditQuestion(id) {
    const resp = await fetch(`php/admin/admin_api.php?action=get_question_detail&id=${id}`, { credentials: 'include' });
    const data = await resp.json();
    if (!data.success) return showAdminMsg(data.message || 'Ошибка загрузки', false);

    const q = data.item;
    const langOpts = ALL_LANGS.map(l => `<option value="${l.id}" ${l.id == q.language_id ? 'selected' : ''}>${esc(l.title)}</option>`).join('');
    const ansHtml = (q.answers || []).map(a => `
        <div class="ans-row eq-ans-row" data-ans-id="${a.id}">
            <input type="checkbox" class="eq-ans-corr" ${a.is_correct == 1 ? 'checked' : ''}>
            <input type="text" class="f-input eq-ans-text" value="${esc(a.answer)}">
        </div>
    `).join('');

    openEditModal(`Редактировать вопрос #${id}`, `
        <div class="form-grid-4">
            <div class="f-field"><label>Язык</label><select id="eq-lang" class="f-select" onchange="syncTopicOptions('eq-lang','eq-topic')">${langOpts}</select></div>
            <div class="f-field"><label>Тема</label><select id="eq-topic" class="f-select"></select></div>
            <div class="f-field"><label>Уровень</label>
                <select id="eq-exp" class="f-select">
                    <option value="1" ${q.experience_level_id == 1 ? 'selected' : ''}>Trainee</option>
                    <option value="2" ${q.experience_level_id == 2 ? 'selected' : ''}>Junior</option>
                    <option value="3" ${q.experience_level_id == 3 ? 'selected' : ''}>Middle</option>
                    <option value="4" ${q.experience_level_id == 4 ? 'selected' : ''}>Senior</option>
                </select>
            </div>
            <div class="f-field"><label>Сложность</label>
                <select id="eq-diff" class="f-select">
                    <option value="1" ${q.difficulty == 1 ? 'selected' : ''}>Легкий</option>
                    <option value="2" ${q.difficulty == 2 ? 'selected' : ''}>Средний</option>
                    <option value="3" ${q.difficulty == 3 ? 'selected' : ''}>Сложный</option>
                </select>
            </div>
        </div>
        <div class="f-field" style="margin-bottom:12px;"><label>Текст вопроса</label><textarea id="eq-text" class="f-textarea">${esc(q.question)}</textarea></div>
        <div class="f-field" style="margin-bottom:12px;"><label>Разбор ответа</label><textarea id="eq-expl" class="f-textarea">${esc(q.explanation)}</textarea></div>
        <div class="f-field"><label>Варианты ответов</label>${ansHtml}</div>
    `, (errEl) => {
        const answers = Array.from(document.querySelectorAll('.eq-ans-row')).map(row => ({
            id: parseInt(row.dataset.ansId, 10),
            text: row.querySelector('.eq-ans-text').value,
            is_correct: row.querySelector('.eq-ans-corr').checked ? 1 : 0
        }));
        apiAction({
            action: 'edit_question',
            id,
            language_id: parseInt(document.getElementById('eq-lang').value, 10),
            topic_id: parseInt(document.getElementById('eq-topic').value, 10),
            experience_level_id: parseInt(document.getElementById('eq-exp').value, 10),
            difficulty: parseInt(document.getElementById('eq-diff').value, 10),
            question: document.getElementById('eq-text').value,
            explanation: document.getElementById('eq-expl').value,
            answers
        }, errEl);
    });

    syncTopicOptions('eq-lang', 'eq-topic', q.topic_id || 0);
}

async function openEditCoding(id) {
    const resp = await fetch(`php/admin/admin_api.php?action=get_coding_detail&id=${id}`, { credentials: 'include' });
    const data = await resp.json();
    if (!data.success) return showAdminMsg(data.message || 'Ошибка загрузки', false);

    const t = data.item;
    const tpls = t.templates || {};
    let tplFields = '';

    if (t.task_type === 'algorithm') {
        tplFields = `
            <div class="form-grid-2">
                <div class="f-field"><label>Функция Python</label><input type="text" id="ec-fn-py" class="f-input mono" value="${esc(tpls.python?.function_name || 'solve')}"></div>
                <div class="f-field"><label>Функция JS</label><input type="text" id="ec-fn-js" class="f-input mono" value="${esc(tpls.js?.function_name || 'solve')}"></div>
            </div>
            <div class="form-grid-2">
                <div class="f-field"><label>Стартовый код (Python)</label><textarea id="ec-st-py" class="f-textarea mono">${esc(tpls.python?.starter_code || '')}</textarea></div>
                <div class="f-field"><label>Стартовый код (JS)</label><textarea id="ec-st-js" class="f-textarea mono">${esc(tpls.js?.starter_code || '')}</textarea></div>
            </div>
        `;
    } else if (t.task_type === 'sql') {
        tplFields = `
            <div class="form-grid-2">
                <div class="f-field"><label>SQL Схема</label><textarea id="ec-sql-schema" class="f-textarea mono">${esc(t.sql_schema || '')}</textarea></div>
                <div class="f-field"><label>SQL Seed (INSERT)</label><textarea id="ec-sql-seed" class="f-textarea mono">${esc(t.sql_seed || '')}</textarea></div>
            </div>
            <div class="f-field" style="margin-bottom:12px;"><label>Стартовый SQL</label><textarea id="ec-st-sql" class="f-textarea mono">${esc(tpls.sql?.starter_code || '')}</textarea></div>
        `;
    } else {
        tplFields = `
            <div class="f-field" style="margin-bottom:12px;"><label>Стартовый шаблон Web (JSON {html, css})</label><textarea id="ec-st-web" class="f-textarea mono">${esc(tpls.web?.starter_code || '')}</textarea></div>
        `;
    }

    openEditModal(`Редактировать задачу #${id} (${t.task_type.toUpperCase()})`, `
        <div class="form-grid-3">
            <div class="f-field"><label>Название</label><input type="text" id="ec-title" class="f-input" value="${esc(t.title)}"></div>
            <div class="f-field"><label>Сложность</label>
                <select id="ec-diff" class="f-select">
                    <option value="Easy" ${t.difficulty === 'Easy' ? 'selected' : ''}>Easy</option>
                    <option value="Medium" ${t.difficulty === 'Medium' ? 'selected' : ''}>Medium</option>
                    <option value="Hard" ${t.difficulty === 'Hard' ? 'selected' : ''}>Hard</option>
                </select>
            </div>
            <div class="f-field"><label>Категория</label><input type="text" id="ec-cat" class="f-input" value="${esc(t.category)}"></div>
        </div>
        <div class="f-field" style="margin-bottom:12px;"><label>Условие</label><textarea id="ec-desc" class="f-textarea">${esc(t.description)}</textarea></div>
        <div class="form-grid-2">
            <div class="f-field"><label>Ограничения / заметка</label><input type="text" id="ec-constraints" class="f-input" value="${esc(t.constraints_text || '')}"></div>
            <div class="f-field"><label>Подсказки (JSON-массив)</label><input type="text" id="ec-hints" class="f-input mono" value="${esc(t.hints_json || '')}"></div>
        </div>
        <div class="f-field" style="margin-bottom:12px;"><label>Примеры (JSON)</label><textarea id="ec-examples" class="f-textarea mono">${esc(t.examples_json || '')}</textarea></div>
        ${tplFields}
        <div class="f-field"><label>Тест-кейсы (JSON)</label><textarea id="ec-tcs" class="f-textarea mono" style="min-height:110px;">${esc(JSON.stringify(t.test_cases || [], null, 2))}</textarea></div>
    `, (errEl) => {
        const templates = {};
        if (t.task_type === 'algorithm') {
            templates.python = { function_name: document.getElementById('ec-fn-py').value, starter_code: document.getElementById('ec-st-py').value };
            templates.js = { function_name: document.getElementById('ec-fn-js').value, starter_code: document.getElementById('ec-st-js').value };
        } else if (t.task_type === 'sql') {
            templates.sql = { function_name: null, starter_code: document.getElementById('ec-st-sql').value };
        } else {
            templates.web = { function_name: null, starter_code: document.getElementById('ec-st-web').value };
        }

        apiAction({
            action: 'edit_coding_task',
            id,
            title: document.getElementById('ec-title').value,
            difficulty: document.getElementById('ec-diff').value,
            category: document.getElementById('ec-cat').value,
            description: document.getElementById('ec-desc').value,
            constraints_text: document.getElementById('ec-constraints').value,
            hints_json: document.getElementById('ec-hints').value,
            examples_json: document.getElementById('ec-examples').value,
            sql_schema: t.task_type === 'sql' ? document.getElementById('ec-sql-schema').value : null,
            sql_seed: t.task_type === 'sql' ? document.getElementById('ec-sql-seed').value : null,
            templates,
            test_cases_json: document.getElementById('ec-tcs').value
        }, errEl);
    });
}

async function openEditReview(id) {
    const resp = await fetch(`php/admin/admin_api.php?action=get_review_detail&id=${id}`, { credentials: 'include' });
    const data = await resp.json();
    if (!data.success) return showAdminMsg(data.message || 'Ошибка загрузки', false);

    const rv = data.item;
    openEditModal(`Редактировать Code Review #${id}`, `
        <div class="form-grid-4">
            <div class="f-field"><label>Название</label><input type="text" id="erv-title" class="f-input" value="${esc(rv.title)}"></div>
            <div class="f-field"><label>Язык</label>
                <select id="erv-lang" class="f-select">
                    <option value="cpp" ${rv.language_code === 'cpp' ? 'selected' : ''}>C++</option>
                    <option value="csharp" ${rv.language_code === 'csharp' ? 'selected' : ''}>C#</option>
                    <option value="python" ${rv.language_code === 'python' ? 'selected' : ''}>Python</option>
                    <option value="js" ${rv.language_code === 'js' ? 'selected' : ''}>JavaScript</option>
                    <option value="sql" ${rv.language_code === 'sql' ? 'selected' : ''}>SQL</option>
                </select>
            </div>
            <div class="f-field"><label>Сложность</label>
                <select id="erv-diff" class="f-select">
                    <option value="Easy" ${rv.difficulty === 'Easy' ? 'selected' : ''}>Easy</option>
                    <option value="Medium" ${rv.difficulty === 'Medium' ? 'selected' : ''}>Medium</option>
                    <option value="Hard" ${rv.difficulty === 'Hard' ? 'selected' : ''}>Hard</option>
                </select>
            </div>
            <div class="f-field"><label>Категория</label><input type="text" id="erv-cat" class="f-input" value="${esc(rv.category)}"></div>
        </div>
        <div class="form-grid-2">
            <div class="f-field"><label>Описание</label><textarea id="erv-desc" class="f-textarea">${esc(rv.description)}</textarea></div>
            <div class="f-field"><label>Итоговый разбор</label><textarea id="erv-expl" class="f-textarea">${esc(rv.explanation)}</textarea></div>
        </div>
        <div class="form-grid-2">
            <div class="f-field"><label>Код с ошибками</label><textarea id="erv-buggy" class="f-textarea mono" style="min-height:140px;">${esc(rv.buggy_code)}</textarea></div>
            <div class="f-field"><label>Исправленный код</label><textarea id="erv-fixed" class="f-textarea mono" style="min-height:140px;">${esc(rv.fixed_code)}</textarea></div>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
            <label style="font-size:12px;font-weight:600;color:var(--text-subtle);">Проблемы в коде</label>
            <button type="button" class="admin-btn-secondary" onclick="addReviewIssueRow('erv-issues-box')">+ Добавить проблему</button>
        </div>
        <div id="erv-issues-box"></div>
    `, (errEl) => {
        apiAction({
            action: 'edit_review',
            id,
            title: document.getElementById('erv-title').value,
            language_code: document.getElementById('erv-lang').value,
            difficulty: document.getElementById('erv-diff').value,
            category: document.getElementById('erv-cat').value,
            description: document.getElementById('erv-desc').value,
            explanation: document.getElementById('erv-expl').value,
            buggy_code: document.getElementById('erv-buggy').value,
            fixed_code: document.getElementById('erv-fixed').value,
            issues: collectReviewIssues('erv-issues-box')
        }, errEl);
    });

    (rv.issues || []).forEach(iss => addReviewIssueRow('erv-issues-box', iss));
    if (!rv.issues || rv.issues.length === 0) addReviewIssueRow('erv-issues-box');
}

function openEditTopic(id, langId, title) {
    const langOpts = ALL_LANGS.map(l => `<option value="${l.id}" ${l.id == langId ? 'selected' : ''}>${esc(l.title)}</option>`).join('');
    openEditModal(`Редактировать тему #${id}`, `
        <div class="form-grid-2">
            <div class="f-field"><label>Язык</label><select id="et-lang" class="f-select">${langOpts}</select></div>
            <div class="f-field"><label>Название темы</label><input type="text" id="et-title" class="f-input" value="${esc(title)}"></div>
        </div>
    `, (errEl) => {
        apiAction({
            action: 'edit_topic',
            id,
            language_id: parseInt(document.getElementById('et-lang').value, 10),
            title: document.getElementById('et-title').value
        }, errEl);
    });
}
</script>

<?php require_once "components/footer.php"; ?>