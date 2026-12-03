<?php
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    $headerUser = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <base href="http://localhost/codepilot/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'CodePilot'; ?></title>

    <script>
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.setAttribute('data-theme', 'dark');
        }
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    
    <link rel="stylesheet" href="style.css?v=<?php echo @filemtime('style.css') ?: 1; ?>">

    <?php if (isset($extra_css)): ?>
        <link rel="stylesheet" href="<?php echo $extra_css; ?>?v=<?php echo @filemtime($extra_css) ?: 1; ?>">
    <?php endif; ?>
    
    <link rel="icon" href="images/favicon.svg" type="image/x-icon">
</head>
<body>
    <header class="header">
        <nav class="header__nav">
            <a href="index.php" class="logo">
                <img src="images/logo.svg" alt="лого">
            </a>

            <ul class="nav-links">
                <li><a href="coding.php">Кодинг</a></li>
                <li><a href="code_review.php">Code Review</a></li>
                <li><a href="interview.php">Собеседование</a></li>
                <li><a href="questions.php">Вопросы собеседований</a></li>
            </ul>

            <div class="header-right">
                <button class="theme-toggle" id="theme-toggle" type="button" aria-label="Переключить тему" title="Переключить тему">
                    <svg class="theme-icon theme-icon--moon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                    </svg>
                    <svg class="theme-icon theme-icon--sun" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="5"></circle>
                        <line x1="12" y1="1" x2="12" y2="3"></line>
                        <line x1="12" y1="21" x2="12" y2="23"></line>
                        <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                        <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                        <line x1="1" y1="12" x2="3" y2="12"></line>
                        <line x1="21" y1="12" x2="23" y2="12"></line>
                        <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                        <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                    </svg>
                </button>

                <div class="header_images" id="user-section">
                    <?php if (!empty($headerUser['id'])): 
                        $hLogin = $headerUser['login'] ?? '';
                        $hDisplay = !empty($headerUser['nickname']) ? $headerUser['nickname'] : $hLogin;
                        $hImg = intval($headerUser['image_id'] ?? 1);
                        $hRole = $headerUser['role'] ?? 'user';
                    ?>
                        <div class="user-menu-wrapper" id="user-menu-trigger">
                            <span class="user-display-name"><?php echo htmlspecialchars($hDisplay); ?></span>
                            <img src="images/avatars/<?php echo $hImg; ?>.png" alt="Avatar">
                            
                            <div class="user-dropdown" id="user-dropdown">
                                <a href="profile.php?u=<?php echo urlencode($hLogin); ?>">Мой профиль</a>
                                <a href="settings.php">Настройки</a>
                                <?php if ($hRole === 'admin'): ?>
                                    <a href="admin.php" style="color: var(--accent); font-weight: 700;">Админ-панель</a>
                                <?php endif; ?>
                                <hr>
                                <button class="logout-item" onclick="globalLogout()">Выйти с аккаунта</button>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="auth.php" class="header-login-link">Войти</a>
                    <?php endif; ?>
                </div>

                <button class="burger" id="burger-btn">
                    <span></span><span></span><span></span>
                </button>
            </div>

            <div class="mobile-menu" id="mobile-menu">
                <a href="coding.php">Кодинг</a>
                <a href="code_review.php">Code Review</a>
                <a href="interview.php">Собеседование</a>
                <a href="questions.php">Вопросы собеседований</a>
            </div>
        </nav>
    </header>