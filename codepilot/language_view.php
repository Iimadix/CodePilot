<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";

    $userId = intval($_SESSION['user']['id'] ?? 0);
    $lang_code = $_GET['id'] ?? '';
    $targetTopicHash = $_GET['topic'] ?? '';

    $stmt = mysqli_prepare($conn, "SELECT id, title FROM languages WHERE code = ?");
    mysqli_stmt_bind_param($stmt, "s", $lang_code);
    mysqli_stmt_execute($stmt);
    $lang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$lang) { header("Location: questions.php"); exit; }

    $query = "
        SELECT q.*, t.title as topic_title, t.id as t_id
        FROM questions q
        LEFT JOIN topics t ON q.topic_id = t.id
        WHERE q.language_id = ? AND q.is_active = 1
        ORDER BY t.id ASC, q.difficulty ASC
    ";
    $stmt_q = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt_q, "i", $lang['id']);
    mysqli_stmt_execute($stmt_q);
    $all_questions = mysqli_fetch_all(mysqli_stmt_get_result($stmt_q), MYSQLI_ASSOC);

    $savedSet = [];
    if ($userId > 0) {
        $stmtS = mysqli_prepare($conn, "SELECT question_id FROM saved_questions WHERE user_id = ?");
        mysqli_stmt_bind_param($stmtS, "i", $userId);
        mysqli_stmt_execute($stmtS);
        $resS = mysqli_stmt_get_result($stmtS);
        while ($rs = mysqli_fetch_assoc($resS)) {
            $savedSet[(int)$rs['question_id']] = true;
        }
    }

    $grouped_questions = [];
    $langBookmarksCount = 0;
    foreach ($all_questions as $q) {
        $t_name = $q['topic_title'] ?: 'Разное';
        $q['is_saved'] = isset($savedSet[(int)$q['id']]);
        if ($q['is_saved']) $langBookmarksCount++;
        $grouped_questions[$t_name][] = $q;
    }

    $activeTopicHash = '';
    foreach ($grouped_questions as $t_name => $qs) {
        if ($targetTopicHash !== '' && md5($t_name) === $targetTopicHash) {
            $activeTopicHash = $targetTopicHash;
            break;
        }
    }
    if ($activeTopicHash === '' && !empty($grouped_questions)) {
        $firstKey = array_key_first($grouped_questions);
        $activeTopicHash = md5($firstKey);
    }

    $page_title = "Вопросы по " . $lang['title'];
    $extra_css = "viewstyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <div class="view-wrapper">
        
        <aside class="sidebar">
            <a href="questions.php" class="back-link">← Назад</a>
            <div class="sidebar-box">
                <h3>Темы</h3>
                <nav class="topic-nav" id="topic-menu">
                    <?php foreach ($grouped_questions as $t_name => $qs): 
                        $hash = md5($t_name);
                    ?>
                        <a href="javascript:void(0)" 
                           class="topic-link <?php echo ($hash === $activeTopicHash) ? 'active' : ''; ?>" 
                           data-topic-id="topic-<?php echo $hash; ?>"
                           onclick="switchTopic(this, 'topic-<?php echo $hash; ?>')">
                            <?php echo htmlspecialchars($t_name); ?> 
                            <span><?php echo count($qs); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
        </aside>

        <div class="content-area">
            <header class="content-header">
                <div class="header-info">
                    <h1><?php echo htmlspecialchars($lang['title']); ?></h1>
                    <p>Выберите уровень сложности, ищите по ключевым словам или сохраняйте вопросы в закладки:</p>
                </div>
                
                <div class="lv-controls-row">
                    <div class="difficulty-tabs">
                        <button class="diff-tab active" data-diff="all" onclick="setDiffFilter(this, 'all')">Все</button>
                        <button class="diff-tab" data-diff="1" onclick="setDiffFilter(this, '1')">Trainee</button>
                        <button class="diff-tab" data-diff="2" onclick="setDiffFilter(this, '2')">Junior/Middle</button>
                        <button class="diff-tab" data-diff="3" onclick="setDiffFilter(this, '3')">Senior</button>
                        <button class="diff-tab" data-diff="saved" onclick="setDiffFilter(this, 'saved')">Закладки (<span id="lv-bm-count"><?php echo $langBookmarksCount; ?></span>)</button>
                    </div>

                    <div class="lv-search-box">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                        <input type="text" id="lv-search" placeholder="Поиск по вопросам...">
                    </div>
                </div>
            </header>

            <div id="questions-viewport">
                <?php foreach ($grouped_questions as $t_name => $qs): 
                    $hash = md5($t_name);
                ?>
                    <div class="topic-content <?php echo ($hash === $activeTopicHash) ? 'active' : ''; ?>" id="topic-<?php echo $hash; ?>">
                        <h2 class="topic-title"><?php echo htmlspecialchars($t_name); ?></h2>
                        <div class="questions-list">
                            <?php foreach ($qs as $q): 
                                $searchData = mb_strtolower($q['question'] . ' ' . $q['explanation']);
                            ?>
                                <div class="q-card"
                                     data-id="<?php echo $q['id']; ?>"
                                     data-difficulty="<?php echo $q['difficulty']; ?>"
                                     data-saved="<?php echo $q['is_saved'] ? '1' : '0'; ?>"
                                     data-search="<?php echo htmlspecialchars($searchData); ?>">
                                    <div class="q-card__header" onclick="toggleAccordion(this)">
                                        <div class="q-main-info">
                                            <span class="difficulty-dot diff-<?php echo $q['difficulty']; ?>"></span>
                                            <h3><?php echo htmlspecialchars($q['question']); ?></h3>
                                        </div>
                                        <div class="q-header-actions">
                                            <button type="button"
                                                    class="lv-bookmark-btn <?php echo $q['is_saved'] ? 'saved' : ''; ?>"
                                                    title="Сохранить в закладки"
                                                    onclick="toggleBookmark(event, <?php echo $q['id']; ?>, this)">
                                                <svg width="16" height="16" viewBox="0 0 24 24" fill="<?php echo $q['is_saved'] ? 'currentColor' : 'none'; ?>" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                                                </svg>
                                            </button>
                                            <div class="q-icon">▼</div>
                                        </div>
                                    </div>
                                    <div class="q-card__body">
                                        <div class="explanation-box">
                                            <strong>Разбор ответа:</strong>
                                            <p><?php echo nl2br(htmlspecialchars($q['explanation'])); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="lv-empty-msg" id="lv-empty" style="display: none;">
                    Вопросы по выбранным условиям не найдены.
                </div>
            </div>
        </div>

    </div>
</main>

<script>
let selectedTopicId = 'topic-<?php echo $activeTopicHash; ?>';
let activeDiff = 'all';
const lvSearch = document.getElementById('lv-search');

function applyViewFilters() {
    const query = lvSearch.value.trim().toLowerCase();
    const isGlobalScan = (query !== '' || activeDiff === 'saved');
    const topicBlocks = document.querySelectorAll('.topic-content');
    let totalVisible = 0;

    topicBlocks.forEach(block => {
        const isCurrentTopic = (block.id === selectedTopicId);
        if (!isGlobalScan && !isCurrentTopic) {
            block.classList.remove('active');
            return;
        }

        const cards = block.querySelectorAll('.q-card');
        let visibleInBlock = 0;

        cards.forEach(card => {
            const matchDiff = (activeDiff === 'all') ||
                              (activeDiff === 'saved' && card.dataset.saved === '1') ||
                              (card.dataset.difficulty === String(activeDiff));
            const matchSearch = (!query || card.dataset.search.includes(query));

            if (matchDiff && matchSearch) {
                card.style.display = 'block';
                visibleInBlock++;
                totalVisible++;
            } else {
                card.style.display = 'none';
            }
        });

        if (isGlobalScan) {
            block.classList.toggle('active', visibleInBlock > 0);
        } else {
            block.classList.toggle('active', isCurrentTopic);
        }
    });

    document.getElementById('lv-empty').style.display = (totalVisible === 0) ? 'block' : 'none';
}

function switchTopic(element, topicId) {
    document.querySelectorAll('.topic-link').forEach(link => link.classList.remove('active'));
    element.classList.add('active');
    selectedTopicId = topicId;

    lvSearch.value = '';
    if (activeDiff === 'saved') {
        activeDiff = 'all';
        document.querySelectorAll('.diff-tab').forEach(t => t.classList.toggle('active', t.dataset.diff === 'all'));
    }
    applyViewFilters();

    if (window.innerWidth < 1000) {
        document.getElementById(topicId).scrollIntoView({ behavior: 'smooth' });
    }
}

function setDiffFilter(element, diffValue) {
    document.querySelectorAll('.diff-tab').forEach(tab => tab.classList.remove('active'));
    element.classList.add('active');
    activeDiff = diffValue;
    applyViewFilters();
}

lvSearch.addEventListener('input', applyViewFilters);

function toggleAccordion(header) {
    const card = header.parentElement;
    const body = header.nextElementSibling;

    if (card.classList.contains('open')) {
        body.style.maxHeight = null;
        card.classList.remove('open');
    } else {       
        body.style.maxHeight = body.scrollHeight + "px";
        card.classList.add('open');
    }
}

async function toggleBookmark(e, questionId, btn) {
    e.stopPropagation();
    try {
        const resp = await fetch('php/questions/toggle_bookmark.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ question_id: questionId })
        });
        const data = await resp.json();
        if (!data.success) {
            alert(data.message);
            return;
        }

        const card = btn.closest('.q-card');
        card.dataset.saved = data.saved ? '1' : '0';
        btn.classList.toggle('saved', data.saved);
        btn.querySelector('svg').setAttribute('fill', data.saved ? 'currentColor' : 'none');

        const langBmCnt = document.querySelectorAll('.q-card[data-saved="1"]').length;
        document.getElementById('lv-bm-count').innerText = langBmCnt;

        if (activeDiff === 'saved') {
            applyViewFilters();
        }
    } catch (err) {
        console.error(err);
    }
}
</script>

<?php require_once "components/footer.php"; ?>