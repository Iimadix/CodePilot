<?php 
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    require_once "php/config/connect.php";
    require_once "php/mock/mock_helper.php";

    ensureMockTable($conn);
    
    $routesRes = mysqli_query($conn, "SELECT * FROM routes");
    $routesList = mysqli_fetch_all($routesRes, MYSQLI_ASSOC);

    $levelsRes = mysqli_query($conn, "SELECT * FROM experience_levels ORDER BY level_value ASC");
    $levelsList = mysqli_fetch_all($levelsRes, MYSQLI_ASSOC);

    function getRouteSvg($slug) {
        if ($slug === 'frontend') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"></rect><line x1="3" y1="9" x2="21" y2="9"></line><line x1="9" y1="21" x2="9" y2="9"></line></svg>';
        }
        if ($slug === 'database') {
            return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"></ellipse><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"></path><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"></path></svg>';
        }
        return '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="8" rx="2"></rect><rect x="2" y="13" width="20" height="8" rx="2"></rect><line x1="6" y1="7" x2="6.01" y2="7"></line><line x1="6" y1="17" x2="6.01" y2="17"></line></svg>';
    }

    function getLevelSvg($val) {
        $bars = max(1, min(4, intval($val)));
        $svg = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">';
        $heights = [16, 12, 8, 4];
        $xs = [5, 10, 15, 20];
        for ($i = 0; $i < 4; $i++) {
            $opacity = ($i < $bars) ? '1' : '0.25';
            $svg .= '<line x1="' . $xs[$i] . '" y1="20" x2="' . $xs[$i] . '" y2="' . $heights[$i] . '" opacity="' . $opacity . '"></line>';
        }
        $svg .= '</svg>';
        return $svg;
    }

    $activeMode = ($_GET['mode'] ?? '') === 'mock' ? 'mock' : 'quick';

    $userId = intval($_SESSION['user']['id'] ?? 0);
    $historyItems = [];
    $mockItems = [];
    if ($userId > 0) {
        $historyQuery = "SELECT i.*, l.title as lang, r.title as route, el.title as level 
                        FROM interviews i 
                        JOIN languages l ON i.language_id = l.id 
                        JOIN routes r ON i.route_id = r.id
                        JOIN experience_levels el ON i.experience_level_id = el.id
                        WHERE i.user_id = ? 
                        ORDER BY i.created_at DESC LIMIT 10";
        $stmtH = mysqli_prepare($conn, $historyQuery);
        mysqli_stmt_bind_param($stmtH, "i", $userId);
        mysqli_stmt_execute($stmtH);
        $historyItems = mysqli_fetch_all(mysqli_stmt_get_result($stmtH), MYSQLI_ASSOC);

        $mockQuery = "SELECT m.*, r.title AS route, el.title AS level
                      FROM mock_interviews m
                      JOIN routes r ON m.route_id = r.id
                      JOIN experience_levels el ON m.experience_level_id = el.id
                      WHERE m.user_id = ?
                      ORDER BY m.started_at DESC LIMIT 10";
        $stmtM = mysqli_prepare($conn, $mockQuery);
        mysqli_stmt_bind_param($stmtM, "i", $userId);
        mysqli_stmt_execute($stmtM);
        $mockItems = mysqli_fetch_all(mysqli_stmt_get_result($stmtM), MYSQLI_ASSOC);
    }
    $historyCount = count($historyItems);
    $mockCount = count($mockItems);

    $page_title = "CodePilot - Тренажер собеседований";
    $extra_css = "interviewstyle.css";
    require_once "components/header.php"; 
?>

<main class="container">
    <div class="main">
        
        <section class="setup-section">
            <div class="text-center">
                <div class="page-eyebrow">
                    <span class="status-dot"></span>
                    <span>Симулятор технического интервью</span>
                </div>
                <h1>Тренажёр собеседований</h1>
                <p>Выберите формат: быстрый тест по конкретной технологии или полноценное 3-этапное тех-собеседование</p>

                <div class="mode-switcher">
                    <button type="button" class="mode-btn <?php echo $activeMode === 'quick' ? 'active' : ''; ?>" onclick="switchInterviewMode('quick', this)">
                        Быстрый тест (10 вопросов)
                    </button>
                    <button type="button" class="mode-btn <?php echo $activeMode === 'mock' ? 'active' : ''; ?>" onclick="switchInterviewMode('mock', this)">
                        Полное тех-собеседование (3 этапа)
                    </button>
                </div>
            </div>

            <!-- РЕЖИМ 1: БЫСТРЫЙ ТЕСТ -->
            <div id="pane-quick" style="<?php echo $activeMode === 'quick' ? '' : 'display:none;'; ?>">
                <div class="step-container" id="step-1">
                    <div class="step-head">
                        <span class="step-num">01</span>
                        <h2 class="step-title">Направление</h2>
                    </div>
                    <div class="setup-cards">
                        <?php foreach ($routesList as $r): ?>
                            <div class="setup-card" data-type="route" data-id="<?php echo $r['id']; ?>">
                                <div class="card-icon"><?php echo getRouteSvg($r['slug'] ?? ''); ?></div>
                                <h3><?php echo htmlspecialchars($r['title']); ?></h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="step-container hidden" id="step-2">
                    <div class="step-head">
                        <span class="step-num">02</span>
                        <h2 class="step-title">Язык или технология</h2>
                    </div>
                    <div class="setup-cards" id="language-list"></div>
                </div>

                <div class="step-container hidden" id="step-3">
                    <div class="step-head">
                        <span class="step-num">03</span>
                        <h2 class="step-title">Уровень (Грейд)</h2>
                    </div>
                    <div class="setup-cards">
                        <?php foreach ($levelsList as $l): ?>
                            <div class="setup-card" data-type="level" data-id="<?php echo $l['id']; ?>">
                                <div class="card-icon"><?php echo getLevelSvg($l['level_value']); ?></div>
                                <h3><?php echo htmlspecialchars($l['title']); ?></h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="start-container hidden" id="start-block">
                    <div id="setup-error-box" class="error-message" style="display: none; margin-bottom: 20px;"></div>
                    <button class="start-btn" onclick="startInterview()">Начать тест →</button>
                </div>
            </div>

            <!-- РЕЖИМ 2: ПОЛНОЕ ТЕХ-СОБЕСЕДОВАНИЕ (3 ЭТАПА) -->
            <div id="pane-mock" style="<?php echo $activeMode === 'mock' ? '' : 'display:none;'; ?>">
                <div class="mock-roadmap">
                    <div class="mr-step"><span>01</span><b>Теория</b><small>5 вопросов (40%)</small></div>
                    <div class="mr-arrow">→</div>
                    <div class="mr-step"><span>02</span><b>Лайвкодинг</b><small>1 задача, 5 попыток (35%)</small></div>
                    <div class="mr-arrow">→</div>
                    <div class="mr-step"><span>03</span><b>Code Review</b><small>Поиск багов в PR (25%)</small></div>
                </div>

                <div class="step-container">
                    <div class="step-head">
                        <span class="step-num">01</span>
                        <h2 class="step-title">Направление</h2>
                    </div>
                    <div class="setup-cards" id="mock-routes">
                        <?php foreach ($routesList as $r): ?>
                            <div class="setup-card mock-card" data-mtype="route" data-id="<?php echo $r['id']; ?>" onclick="pickMockOption(this, 'route')">
                                <div class="card-icon"><?php echo getRouteSvg($r['slug'] ?? ''); ?></div>
                                <h3><?php echo htmlspecialchars($r['title']); ?></h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="step-container hidden" id="mock-step-2">
                    <div class="step-head">
                        <span class="step-num">02</span>
                        <h2 class="step-title">Целевой грейд</h2>
                    </div>
                    <div class="setup-cards" id="mock-levels">
                        <?php foreach ($levelsList as $l): ?>
                            <div class="setup-card mock-card" data-mtype="level" data-id="<?php echo $l['id']; ?>" onclick="pickMockOption(this, 'level')">
                                <div class="card-icon"><?php echo getLevelSvg($l['level_value']); ?></div>
                                <h3><?php echo htmlspecialchars($l['title']); ?></h3>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="start-container hidden" id="mock-start-block">
                    <button class="start-btn" onclick="startMockInterview()">Запустить полное собеседование →</button>
                </div>
            </div>
        </section>

        <!-- ИСТОРИЯ -->
        <section class="history-section">
            <?php if (isset($_GET['error']) && $_GET['error'] === 'limit'): ?>
                <div class="error-message" style="margin-bottom: 24px;">
                    Вы достигли лимита в 10 быстрых тестов. Удалите старые, чтобы начать новый.
                </div>
            <?php elseif (isset($_GET['error']) && $_GET['error'] === 'mock_limit'): ?>
                <div class="error-message" style="margin-bottom: 24px;">
                    Вы достигли лимита в 10 полных собеседований. Удалите старые, чтобы начать новое.
                </div>
            <?php elseif (isset($_GET['error']) && $_GET['error'] === 'empty'): ?>
                <div class="error-message" style="margin-bottom: 24px;">
                    К сожалению, в этой категории пока нет вопросов. Попробуйте выбрать другой уровень или язык!
                </div>
            <?php endif; ?>

            <div id="history-quick" style="<?php echo $activeMode === 'quick' ? '' : 'display:none;'; ?>">
                <div class="section-header">
                    <h3>История быстрых тестов</h3>
                    <span class="count-badge"><?php echo $historyCount; ?> / 10</span>
                </div>

                <div class="history-list">
                    <?php if ($historyCount > 0): ?>
                        <?php foreach ($historyItems as $item): ?>
                            <div class="history-item">
                                <div class="history-info">
                                    <div class="history-main">
                                        <strong><?php echo htmlspecialchars($item['lang']); ?></strong>
                                        <span><?php echo htmlspecialchars($item['route']); ?> · <?php echo htmlspecialchars($item['level']); ?></span>
                                    </div>
                                    <div class="history-date">
                                        <?php echo date('d.m.Y', strtotime($item['created_at'])); ?>
                                    </div>
                                </div>

                                <div class="history-status">
                                    <?php if ($item['status'] === 'completed'): ?>
                                        <span class="status-done"><?php echo round($item['score']); ?>%</span>
                                    <?php else: ?>
                                        <span class="status-process">В процессе</span>
                                    <?php endif; ?>
                                </div>

                                <div class="history-actions">
                                    <?php if ($item['status'] === 'completed'): ?>
                                        <a href="results.php?id=<?php echo $item['id']; ?>" class="action-btn view">Результат</a>
                                    <?php else: ?>
                                        <a href="take_interview.php?id=<?php echo $item['id']; ?>" class="action-btn continue">Продолжить</a>
                                    <?php endif; ?>
                                    
                                    <button onclick="deleteInterview(<?php echo $item['id']; ?>)" class="action-btn delete" title="Удалить">
                                        <img src="images/trash.svg" alt="Удалить" style="width:16px; height:16px;">
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-history">
                            <img src="images/empty.svg" alt="" style="width: 54px; opacity: 0.15; margin-bottom: 14px;">
                            <p>У вас еще нет пройденных тестов. Начните своё первое испытание выше!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="history-mock" style="<?php echo $activeMode === 'mock' ? '' : 'display:none;'; ?>">
                <div class="section-header">
                    <h3>История полных тех-собеседований</h3>
                    <span class="count-badge"><?php echo $mockCount; ?> / 10</span>
                </div>

                <div class="history-list">
                    <?php if ($mockCount > 0): ?>
                        <?php foreach ($mockItems as $m): ?>
                            <div class="history-item">
                                <div class="history-info">
                                    <div class="history-main">
                                        <strong><?php echo htmlspecialchars($m['route']); ?> · <?php echo htmlspecialchars($m['level']); ?></strong>
                                        <span>Теория: <?php echo $m['theory_correct']; ?>/<?php echo $m['theory_total']; ?> · Кодинг: <?php echo htmlspecialchars(formatMockCodingStatus($m['coding_status'])); ?> · Ревью: <?php echo $m['review_accuracy'] !== null ? ($m['review_accuracy'] . '%') : 'Пропущен'; ?></span>
                                    </div>
                                    <div class="history-date">
                                        <?php echo date('d.m.Y', strtotime($m['started_at'])); ?>
                                    </div>
                                </div>

                                <div class="history-status">
                                    <?php if ($m['status'] === 'completed'): ?>
                                        <span class="status-done"><?php echo intval($m['total_score']); ?>%</span>
                                    <?php else: ?>
                                        <span class="status-process">Этап <?php echo intval($m['current_stage']); ?>/3</span>
                                    <?php endif; ?>
                                </div>

                                <div class="history-actions">
                                    <?php if ($m['status'] === 'completed'): ?>
                                        <a href="mock_results.php?id=<?php echo $m['id']; ?>" class="action-btn view">Отчёт</a>
                                    <?php else: ?>
                                        <a href="mock_interview.php?id=<?php echo $m['id']; ?>" class="action-btn continue">Продолжить</a>
                                    <?php endif; ?>

                                    <button onclick="deleteMockInterview(<?php echo $m['id']; ?>)" class="action-btn delete" title="Удалить">
                                        <img src="images/trash.svg" alt="Удалить" style="width:16px; height:16px;">
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-history">
                            <img src="images/empty.svg" alt="" style="width: 54px; opacity: 0.15; margin-bottom: 14px;">
                            <p>Вы ещё не проходили комплексное тех-собеседование из 3 этапов.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>
</main>

<div id="delete-modal" class="modal-overlay">
    <div class="modal-card">
        <div class="modal-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path></svg>
        </div>
        <h3>Удалить запись?</h3>
        <p>Вы уверены, что хотите удалить результат этого собеседования? Это действие нельзя будет отменить.</p>
        
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="closeDeleteModal()">Отмена</button>
            <button class="modal-btn confirm" id="confirm-delete-btn">Да, удалить</button>
        </div>
    </div>
</div>

<script src="js/interview.js"></script>
<script>
const mockSelection = { route_id: null, level_id: null };

function switchInterviewMode(mode, btn) {
    document.querySelectorAll('.mode-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    document.getElementById('pane-quick').style.display = mode === 'quick' ? 'block' : 'none';
    document.getElementById('pane-mock').style.display = mode === 'mock' ? 'block' : 'none';
    document.getElementById('history-quick').style.display = mode === 'quick' ? 'block' : 'none';
    document.getElementById('history-mock').style.display = mode === 'mock' ? 'block' : 'none';

    const url = mode === 'mock' ? 'interview.php?mode=mock' : 'interview.php';
    history.replaceState(null, '', url);
}

function pickMockOption(card, kind) {
    const parent = card.parentElement;
    parent.querySelectorAll('.setup-card').forEach(c => c.classList.remove('selected'));
    parent.classList.add('has-selected');
    card.classList.add('selected');

    if (kind === 'route') {
        mockSelection.route_id = card.dataset.id;
        mockSelection.level_id = null;
        const lvBox = document.getElementById('mock-levels');
        lvBox.classList.remove('has-selected');
        lvBox.querySelectorAll('.setup-card').forEach(c => c.classList.remove('selected'));
        document.getElementById('mock-step-2').classList.remove('hidden');
        document.getElementById('mock-start-block').classList.add('hidden');
    } else {
        mockSelection.level_id = card.dataset.id;
        document.getElementById('mock-start-block').classList.remove('hidden');
    }
}

function startMockInterview() {
    if (!mockSelection.route_id || !mockSelection.level_id) return;
    window.location.href = `mock_start.php?r=${mockSelection.route_id}&lv=${mockSelection.level_id}`;
}

async function deleteMockInterview(id) {
    if (!confirm('Удалить запись комплексного собеседования #' + id + '?')) return;
    const resp = await fetch('php/mock/mock_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'include',
        body: JSON.stringify({ action: 'delete_mock', mock_id: id })
    });
    const data = await resp.json();
    if (data.success) location.reload();
}
</script>
<?php require_once "components/footer.php"; ?>