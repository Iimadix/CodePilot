<?php 
    require_once "php/config/connect.php";
    $cntQ = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM questions WHERE is_active = 1"))['c'] ?? 0);
    $cntC = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM coding_tasks WHERE is_active = 1"))['c'] ?? 0);
    $cntR = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM review_tasks WHERE is_active = 1"))['c'] ?? 0);

    $page_title = "CodePilot - Главная";
    $extra_css = "homepagestyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <section class="hero-section">
        <div class="hero-grid">
            <div class="hero-copy">
                <div class="hero-eyebrow">
                    <span class="status-dot"></span>
                    <span>Платформа подготовки к IT-интервью</span>
                </div>
                <h1>Готовься к собеседованию с CodePilot</h1>
                <p class="hero-lead">
                    Системная прокачка hard skills: задачи по программированию с автотестами в браузере, интерактивный Code Review, симулятор собеседований и база вопросов с разборами.
                </p>

                <div class="hero-actions">
                    <a href="coding.php" class="btn-primary">
                        Решать задачи
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                    </a>
                    <a href="interview.php" class="btn-secondary">Пройти собеседование</a>
                </div>

                <div class="hero-stack">
                    <span>Python 3</span>
                    <span>JavaScript</span>
                    <span>SQL</span>
                    <span>HTML / CSS</span>
                    <span>C++</span>
                    <span>C#</span>
                </div>
            </div>

            <div class="hero-terminal">
                <div class="term-bar">
                    <div class="term-dots">
                        <span></span><span></span><span></span>
                    </div>
                    <span class="term-title">workspace.status</span>
                    <span class="term-badge">ONLINE</span>
                </div>
                <div class="term-body">
                    <div class="term-metrics">
                        <div class="t-metric">
                            <span class="t-val"><?php echo $cntC; ?></span>
                            <span class="t-lab">Задач кодинга</span>
                        </div>
                        <div class="t-metric">
                            <span class="t-val"><?php echo $cntR; ?></span>
                            <span class="t-lab">Code Review</span>
                        </div>
                        <div class="t-metric">
                            <span class="t-val"><?php echo $cntQ; ?>+</span>
                            <span class="t-lab">Вопросов в базе</span>
                        </div>
                    </div>
                    <div class="term-code"><span class="t-kw">const</span> <span class="t-id">interviewPrep</span> = {
  <span class="t-prop">coding</span>: [<span class="t-str">"Python"</span>, <span class="t-str">"JS"</span>, <span class="t-str">"SQL"</span>, <span class="t-str">"HTML/CSS"</span>],
  <span class="t-prop">review</span>: <span class="t-str">"Memory, Security, Performance"</span>,
  <span class="t-prop">levels</span>: [<span class="t-str">"Trainee"</span>, <span class="t-str">"Junior"</span>, <span class="t-str">"Middle"</span>, <span class="t-str">"Senior"</span>],
  <span class="t-prop">readyForOffer</span>: <span class="t-kw">true</span>
};</div>
                </div>
            </div>
        </div>
    </section>

    <section class="modules-section">
        <div class="section-head">
            <span class="section-tag">НАПРАВЛЕНИЯ</span>
            <h2>Выбери свой трек подготовки</h2>
            <p>Четыре инструмента, которые закрывают практику кода, чтение чужих PR и теорию.</p>
        </div>

        <div class="modules-grid">
            <a href="coding.php" class="module-card">
                <div class="module-top">
                    <div class="module-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
                    </div>
                    <span class="module-num">01</span>
                </div>
                <h3>Решать задачи</h3>
                <p>Алгоритмы на Python и JS в изолированных Web Workers, SQL-запросы на SQLite и вёрстка с живым предпросмотром и проверкой DOM.</p>
                <div class="module-foot">
                    <span class="module-meta">Python · JS · SQL · HTML/CSS</span>
                    <span class="module-go">Перейти →</span>
                </div>
            </a>

            <a href="interview.php" class="module-card module-card--featured">
                <div class="module-top">
                    <div class="module-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"></rect><line x1="8" y1="10" x2="16" y2="10"></line><line x1="8" y1="14" x2="13" y2="14"></line></svg>
                    </div>
                    <span class="module-num">02</span>
                </div>
                <h3>Прохождение собеседования</h3>
                <p>Проверь свои знания по выбранному стеку и грейду. По итогам теста получишь оценку готовности и список тем для повторения.</p>
                <div class="module-foot">
                    <span class="module-meta">Trainee → Senior</span>
                    <span class="module-go">Начать →</span>
                </div>
            </a>

            <a href="code_review.php" class="module-card">
                <div class="module-top">
                    <div class="module-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="18" r="3"></circle><circle cx="6" cy="6" r="3"></circle><path d="M13 6h3a2 2 0 0 1 2 2v7"></path><line x1="6" y1="9" x2="6" y2="21"></line></svg>
                    </div>
                    <span class="module-num">03</span>
                </div>
                <h3>Code Review</h3>
                <p>Находи утечки памяти, XSS, SQL-инъекции и ошибки оптимизации в реальных фрагментах кода и сравнивай с эталонным исправлением.</p>
                <div class="module-foot">
                    <span class="module-meta">C++ · C# · Python · JS · SQL</span>
                    <span class="module-go">Проверить →</span>
                </div>
            </a>

            <a href="questions.php" class="module-card">
                <div class="module-top">
                    <div class="module-icon">
                        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                    </div>
                    <span class="module-num">04</span>
                </div>
                <h3>Вопросы на собеседованиях</h3>
                <p>Более 500 частых вопросов с подробными разборами, фильтрацией по уровням сложности, мгновенным поиском и закладками.</p>
                <div class="module-foot">
                    <span class="module-meta">Backend · Frontend · Database</span>
                    <span class="module-go">Смотреть →</span>
                </div>
            </a>
        </div>
    </section>

    <section class="reviews-section">
        <div class="section-head section-head--center">
            <span class="section-tag">ОПЫТ ПОЛЬЗОВАТЕЛЕЙ</span>
            <h2>Что говорят разработчики</h2>
            <p>Обратная связь от тех, кто готовился к техническим секциям на платформе.</p>
        </div>

        <div class="reviews-grid">
            <article class="review-card">
                <p class="review-text">«Подготовка к собеседованию стала намного проще. Задачи структурированы, а разборы помогают понять саму суть решения.»</p>
                <div class="review-author">
                    <img src="images/reviewsavatar.png" alt="Артём Иванов">
                    <div>
                        <strong>Артём Иванов</strong>
                        <span>Frontend Developer</span>
                    </div>
                </div>
            </article>

            <article class="review-card">
                <p class="review-text">«Симуляция собеседования — это киллер-фича. Перестала нервничать на реальных звонках и получила оффер через 2 недели.»</p>
                <div class="review-author">
                    <img src="images/reviewsavatar.png" alt="Надежда Кузнецова">
                    <div>
                        <strong>Надежда Кузнецова</strong>
                        <span>Python Developer</span>
                    </div>
                </div>
            </article>

            <article class="review-card">
                <p class="review-text">«Лучшая база вопросов. Всё в одном месте, не нужно гуглить десятки статей перед техническим интервью.»</p>
                <div class="review-author">
                    <img src="images/reviewsavatar.png" alt="Михаил Петров">
                    <div>
                        <strong>Михаил Петров</strong>
                        <span>Backend Engineer</span>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section class="faq-section">
        <div class="faq-layout">
            <div class="faq-info">
                <span class="section-tag">FAQ</span>
                <h2>Часто задаваемые вопросы</h2>
                <p>Узнайте больше о том, как CodePilot помогает в подготовке и возможностях платформы.</p>
            </div>

            <div class="faq-list">
                <details class="faq-item" open>
                    <summary class="faq-question">Что такое CodePilot и чем он отличается от других?</summary>
                    <div class="faq-answer">
                        CodePilot — это единая платформа для прокачки Hard Skills. Мы объединили тренажёр задач с автотестами, интерактивный Code Review, симуляцию интервью и базу вопросов с разборами.
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">Как работает симуляция собеседования?</summary>
                    <div class="faq-answer">
                        Вы выбираете направление, язык и свой грейд, после чего система формирует тест из актуальных вопросов и выдаёт детальный разбор каждого ответа со ссылками на слабые темы.
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">Нужно ли платить за использование платформы?</summary>
                    <div class="faq-answer">
                        Нет, не нужно — платформа полностью бесплатная. Все разделы доступны сразу после входа или даже в гостевом режиме.
                    </div>
                </details>

                <details class="faq-item">
                    <summary class="faq-question">Какие языки программирования поддерживаются?</summary>
                    <div class="faq-answer">
                        Мы поддерживаем Python, JavaScript, SQL, HTML, CSS, а также теоретические вопросы и кейсы Code Review по C++ и C#.
                    </div>
                </details>
            </div>
        </div>
    </section>
</main>

<?php require_once "components/footer.php"; ?>