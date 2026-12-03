<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";
    $page_title = "CodePilot - Профиль";
    $extra_css = "profilestyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <div class="profile-wrapper">
        <aside class="profile-side card">
            <div class="avatar-block">
                <img id="p-avatar" src="images/avatars/1.png" alt="Avatar">
            </div>
            <h2 id="p-name">Загрузка...</h2>
            
            <div class="role-container">
                <div id="p-level" class="level-badge">Загрузка...</div>
                <div id="p-tech-list" class="tech-list"></div>
            </div>

            <a id="edit-profile-btn" href="settings.php" class="profile-link-btn" style="display: none;">
                Редактировать профиль
            </a>
            
            <button id="logout-btn" class="logout-btn-alt" onclick="globalLogout()" style="display: none;">
                Выйти из аккаунта
            </button>
        </aside>

        <div class="profile-content">
            <section class="profile-card card">
                <div class="card-header">
                    <img src="images/favicon.svg" alt="">
                    <h3>Личная информация</h3>
                </div>
                
                <div class="info-grid">
                    <div class="info-field">
                        <span>Логин</span>
                        <p id="p-login-val">-</p>
                    </div>
                    <div class="info-field">
                        <span>Email</span>
                        <p id="p-email-val">-</p>
                    </div>
                </div>

                <div class="info-grid" style="margin-top:20px;">
                    <div class="info-field">
                        <span>Страна</span>
                        <p id="p-country-val">Не указано</p>
                    </div>
                    <div class="info-field">
                        <span>Город</span>
                        <p id="p-city-val">Не указано</p>
                    </div>
                </div>
            </section>

            <section class="profile-card card">
                <div class="card-header">
                    <img src="images/favicon.svg" alt="">
                    <h3>О себе</h3>
                </div>
                <p id="p-bio">Загрузка...</p>
            </section>

            <section class="profile-card card">
                <div class="card-header">
                    <img src="images/favicon.svg" alt="">
                    <h3>Прогресс в решении задач (Кодинг)</h3>
                    <span class="card-header-right" id="coding-percent-label">0%</span>
                </div>

                <div class="coding-dash-top">
                    <div>
                        <div class="coding-big-stat"><span id="c-solved" style="font-size:inherit;color:inherit;">0</span> <span>/ <span id="c-total">0</span> решено</span></div>
                        <div class="coding-sub-meta">Всего отправлено решений: <b id="c-subs">0</b></div>
                    </div>
                </div>

                <div class="dash-progress-track">
                    <div class="dash-progress-fill" id="c-progress-bar" style="width: 0%;"></div>
                </div>

                <div class="diff-bars-grid">
                    <div class="diff-mini-card">
                        <div class="diff-mini-top"><span class="lbl-easy">Easy</span><span id="c-easy-txt">0 / 0</span></div>
                        <div class="diff-mini-bar"><div class="diff-mini-fill fill-easy" id="c-easy-bar" style="width:0%;"></div></div>
                    </div>
                    <div class="diff-mini-card">
                        <div class="diff-mini-top"><span class="lbl-medium">Medium</span><span id="c-med-txt">0 / 0</span></div>
                        <div class="diff-mini-bar"><div class="diff-mini-fill fill-medium" id="c-med-bar" style="width:0%;"></div></div>
                    </div>
                    <div class="diff-mini-card">
                        <div class="diff-mini-top"><span class="lbl-hard">Hard</span><span id="c-hard-txt">0 / 0</span></div>
                        <div class="diff-mini-bar"><div class="diff-mini-fill fill-hard" id="c-hard-bar" style="width:0%;"></div></div>
                    </div>
                </div>

                <div class="lang-solved-row" id="c-lang-row"></div>
            </section>

            <section class="profile-card card">
                <div class="card-header">
                    <img src="images/favicon.svg" alt="">
                    <h3>Code Review и Собеседования</h3>
                </div>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-reviews">0 / 0</span>
                            <span class="stat-lab">Кейсов Code Review</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-review-acc">0%</span>
                            <span class="stat-lab">Точность ревью</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-fav-lang">-</span>
                            <span class="stat-lab">Лучший стек</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-interviews">0</span>
                            <span class="stat-lab">Быстрых тестов</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-score">0%</span>
                            <span class="stat-lab">Успешность тестов</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-questions">0</span>
                            <span class="stat-lab">Верных ответов</span>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-mocks">0</span>
                            <span class="stat-lab">Полных собес.</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-mock-avg">0%</span>
                            <span class="stat-lab">Ср. балл (3 этапа)</span>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-info">
                            <span class="stat-num" id="stat-mock-best">0%</span>
                            <span class="stat-lab">Лучший балл (3 этапа)</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="profile-card card">
                <div class="card-header">
                    <img src="images/favicon.svg" alt="">
                    <h3>Последняя активность</h3>
                </div>
                <div class="activity-split">
                    <div class="activity-col">
                        <h4>Задачи (Кодинг)</h4>
                        <div class="activity-list" id="recent-coding-list"></div>
                    </div>
                    <div class="activity-col">
                        <h4>Code Review</h4>
                        <div class="activity-list" id="recent-review-list"></div>
                    </div>
                    <div class="activity-col">
                        <h4>Тех-собеседования</h4>
                        <div class="activity-list" id="recent-mock-list"></div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</main>

<script>
function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function pct(a, b) {
    return b > 0 ? Math.round((a / b) * 100) : 0;
}

async function loadProfile() {
    const userLogin = "<?php echo htmlspecialchars($_GET['u'] ?? '', ENT_QUOTES); ?>";
    const apiUrl = userLogin 
        ? `php/auth/get_user.php?login=${encodeURIComponent(userLogin)}` 
        : "php/auth/check_auth.php";

    try {
        const response = await fetch(apiUrl, { credentials: "include" });
        const data = await response.json();

        if (!data.success) {
            window.location.href = userLogin ? "index.php" : "auth.php";
            return;
        }

        const user = data.user;
        const isMine = data.is_mine ?? true;

        document.getElementById("p-avatar").src = `images/avatars/${user.image_id}.png`;
        document.getElementById("p-name").innerText = user.nickname || user.login;
        document.getElementById("p-level").innerText = user.level || "Стажер";
        
        const techContainer = document.getElementById("p-tech-list");
        techContainer.innerHTML = "";
        if (user.tech_stack && user.tech_stack.trim() !== "" && user.tech_stack !== "Не указано") {
            const tags = user.tech_stack.split(/[\s,;]+/); 
            tags.forEach(tag => {
                if (tag.trim() !== "") {
                    const span = document.createElement("span");
                    span.className = "tech-tag";
                    span.innerText = tag;
                    techContainer.appendChild(span);
                }
            });
        } else {
            const span = document.createElement("span");
            span.className = "tech-tag";
            span.innerText = "Разработчик";
            techContainer.appendChild(span);
        }

        document.getElementById("p-bio").innerText = user.bio || "Пользователь еще ничего не рассказал о себе.";
        document.getElementById("p-login-val").innerText = "@" + user.login;
        document.getElementById("p-email-val").innerText = isMine ? user.email : "••••@••••.••";
        document.getElementById("p-country-val").innerText = user.country || "Не указано";
        document.getElementById("p-city-val").innerText = user.city || "Не указано";

        document.getElementById("stat-interviews").innerText = user.interview_count || 0;
        document.getElementById("stat-score").innerText = Math.round(user.avg_score || 0) + "%";
        document.getElementById("stat-questions").innerText = user.total_correct || 0;
        document.getElementById("stat-fav-lang").innerText = user.fav_lang || "Нет данных";

        const cs = user.coding_stats;
        const cPct = pct(cs.solved_total, cs.total_tasks);
        document.getElementById("c-solved").innerText = cs.solved_total;
        document.getElementById("c-total").innerText = cs.total_tasks;
        document.getElementById("c-subs").innerText = cs.total_submissions;
        document.getElementById("coding-percent-label").innerText = cPct + "%";
        document.getElementById("c-progress-bar").style.width = cPct + "%";

        document.getElementById("c-easy-txt").innerText = `${cs.diff_solved.Easy} / ${cs.diff_totals.Easy}`;
        document.getElementById("c-easy-bar").style.width = pct(cs.diff_solved.Easy, cs.diff_totals.Easy) + "%";
        document.getElementById("c-med-txt").innerText = `${cs.diff_solved.Medium} / ${cs.diff_totals.Medium}`;
        document.getElementById("c-med-bar").style.width = pct(cs.diff_solved.Medium, cs.diff_totals.Medium) + "%";
        document.getElementById("c-hard-txt").innerText = `${cs.diff_solved.Hard} / ${cs.diff_totals.Hard}`;
        document.getElementById("c-hard-bar").style.width = pct(cs.diff_solved.Hard, cs.diff_totals.Hard) + "%";

        document.getElementById("c-lang-row").innerHTML = `
            <span class="lang-stat-pill">Python:<b>${cs.by_lang.python || 0}</b></span>
            <span class="lang-stat-pill">JavaScript:<b>${cs.by_lang.js || 0}</b></span>
            <span class="lang-stat-pill">SQL:<b>${cs.by_lang.sql || 0}</b></span>
            <span class="lang-stat-pill">HTML / CSS:<b>${cs.by_lang.web || 0}</b></span>
        `;

        const rs = user.review_stats;
        document.getElementById("stat-reviews").innerText = `${rs.completed_total} / ${rs.total_tasks}`;
        document.getElementById("stat-review-acc").innerText = rs.avg_accuracy + "%";

        const ms = user.mock_stats || { completed_total: 0, avg_score: 0, best_score: 0, recent: [] };
        document.getElementById("stat-mocks").innerText = ms.completed_total;
        document.getElementById("stat-mock-avg").innerText = ms.avg_score + "%";
        document.getElementById("stat-mock-best").innerText = ms.best_score + "%";

        const cList = document.getElementById("recent-coding-list");
        if (cs.recent.length === 0) {
            cList.innerHTML = '<div class="empty-act">Пока нет решённых задач.</div>';
        } else {
            cList.innerHTML = cs.recent.map(item => {
                const lName = item.language_code === 'web' ? 'HTML/CSS' : item.language_code.toUpperCase();
                const ok = item.status === 'Accepted';
                return `
                    <a href="task.php?id=${item.task_id}" class="activity-item">
                        <div class="act-main">
                            <div class="act-title">${escapeHtml(item.title)}</div>
                            <div class="act-meta">${escapeHtml(lName)} • ${escapeHtml(item.created_at)}</div>
                        </div>
                        <span class="act-badge ${ok ? 'ok' : 'bad'}">${escapeHtml(item.status)}</span>
                    </a>
                `;
            }).join('');
        }

        const rList = document.getElementById("recent-review-list");
        if (rs.recent.length === 0) {
            rList.innerHTML = '<div class="empty-act">Пока нет пройденных ревью.</div>';
        } else {
            rList.innerHTML = rs.recent.map(item => `
                <a href="review_view.php?id=${item.review_id}" class="activity-item">
                    <div class="act-main">
                        <div class="act-title">${escapeHtml(item.title)}</div>
                        <div class="act-meta">${escapeHtml(item.language_code.toUpperCase())} • ${escapeHtml(item.completed_at)}</div>
                    </div>
                    <span class="act-badge ok">${item.accuracy}%</span>
                </a>
            `).join('');
        }

        const mList = document.getElementById("recent-mock-list");
        if (!ms.recent || ms.recent.length === 0) {
            mList.innerHTML = '<div class="empty-act">Пока нет полных собеседований.</div>';
        } else {
            mList.innerHTML = ms.recent.map(item => {
                const isDone = item.status === 'completed';
                const badgeCls = isDone ? (item.total_score >= 70 ? 'ok' : 'bad') : 'info';
                const badgeTxt = isDone ? (item.total_score + '%') : (`Этап ${item.current_stage}/3`);
                const href = isDone ? `mock_results.php?id=${item.id}` : `mock_interview.php?id=${item.id}`;
                const inner = `
                    <div class="act-main">
                        <div class="act-title">${escapeHtml(item.route_title)} · ${escapeHtml(item.level_title)}</div>
                        <div class="act-meta">${escapeHtml(item.date_label)}</div>
                    </div>
                    <span class="act-badge ${badgeCls}">${badgeTxt}</span>
                `;
                return isMine
                    ? `<a href="${href}" class="activity-item">${inner}</a>`
                    : `<div class="activity-item">${inner}</div>`;
            }).join('');
        }

        if (isMine) {
            document.getElementById("logout-btn").style.display = "block";
            document.getElementById("edit-profile-btn").style.display = "block";
        }

    } catch (error) {
        console.error("Ошибка загрузки профиля:", error);
    }
}
loadProfile();
</script>

<?php require_once "components/footer.php"; ?>