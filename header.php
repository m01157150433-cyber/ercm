<?php
require_once __DIR__ . '/config.php';
if (!is_logged_in()) { redirect('login.php'); }

$theme = $_SESSION['theme'] ?? 'light';
$currentLang = $_SESSION['lang'] ?? $_SESSION['current_lang'] ?? 'en';
$pageTitle = $pageTitle ?? t('dashboard');

function isActivePage($page) {
    return basename($_SERVER['PHP_SELF']) === $page;
}
?>
<!doctype html>
<html lang="<?php echo htmlspecialchars($currentLang); ?>" data-theme="<?php echo htmlspecialchars($theme); ?>">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo htmlspecialchars($pageTitle); ?> · <?php echo t('app_name_short'); ?></title>
  <link rel="stylesheet" href="assets/css/app.css" />
  <link rel="stylesheet" href="assets/css/pages.css" />
</head>
<body>
  <nav class="top-nav" aria-label="Main navigation">
    <div class="top-nav-left">
      <button type="button" class="mobile-menu-btn" onclick="toggleSidebar()" aria-label="Menu">☰</button>
      <a href="dashboard.php" class="brand" title="<?php echo htmlspecialchars(t('app_name')); ?>">
        <span class="brand-icon">📋</span>
        <span><strong><?php echo t('app_name_short'); ?></strong></span>
      </a>
    </div>
    <div class="top-nav-right">
      <span class="welcome-text"><?php echo t('welcome'); ?>, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></strong></span>
      <div class="language-selector">
        <select class="nav-select" onchange="switchLang(this.value)" aria-label="Language">
          <option value="en" <?php echo ($currentLang === 'en') ? 'selected' : ''; ?>>🌐 EN</option>
          <option value="zh" <?php echo ($currentLang === 'zh') ? 'selected' : ''; ?>>🇨🇳 中文</option>
          <option value="ms" <?php echo ($currentLang === 'ms') ? 'selected' : ''; ?>>🇲🇾 BM</option>
        </select>
      </div>
      <button type="button" class="theme-btn" onclick="switchTheme()" title="<?php echo t('theme'); ?>" aria-label="<?php echo t('theme'); ?>">🌓</button>
      <a class="logout-btn" href="logout.php"><span><?php echo t('logout'); ?></span></a>
    </div>
  </nav>

  <div class="sidebar-overlay" onclick="closeMobileSidebar()"></div>

  <div class="main-container">
    <aside class="sidebar" aria-label="Sidebar">
      <div class="sidebar-header">
        <div class="sidebar-logo">📋</div>
        <h3 class="sidebar-title"><?php echo t('app_name_short'); ?></h3>
        <p class="sidebar-subtitle"><?php echo strtoupper(htmlspecialchars($_SESSION['role'] ?? 'teacher')); ?></p>
      </div>
      <button type="button" class="sidebar-toggle" onclick="toggleSidebar()"
              data-expand-text="<?php echo htmlspecialchars(t('expand_sidebar')); ?>"
              data-collapse-text="<?php echo htmlspecialchars(t('collapse_sidebar')); ?>"
              title="<?php echo t('collapse_sidebar_title'); ?>">
        <span class="toggle-icon">✕</span>
        <span class="toggle-text"><?php echo t('collapse_sidebar'); ?></span>
      </button>
      <ul class="nav-menu">
        <li class="nav-item">
          <a href="dashboard.php" class="nav-link <?php echo isActivePage('dashboard.php') ? 'active' : ''; ?>">
            <span class="nav-icon">🏠</span>
            <span><?php echo t('dashboard'); ?></span>
          </a>
        </li>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <li class="nav-item">
          <a href="manage_users.php" class="nav-link <?php echo isActivePage('manage_users.php') ? 'active' : ''; ?>">
            <span class="nav-icon">👥</span>
            <span><?php echo t('manage_users'); ?></span>
          </a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
          <a href="teaching_records.php" class="nav-link <?php echo isActivePage('teaching_records.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span>
            <span><?php echo t('view_teaching_records'); ?></span>
          </a>
        </li>
        <li class="nav-item">
          <a href="reports.php" class="nav-link <?php echo isActivePage('reports.php') ? 'active' : ''; ?>">
            <span class="nav-icon">➕</span>
            <span><?php echo t('add_teaching_record'); ?></span>
          </a>
        </li>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
        <li class="nav-item">
          <a href="manage_class.php" class="nav-link <?php echo isActivePage('manage_class.php') ? 'active' : ''; ?>">
            <span class="nav-icon">🏫</span>
            <span><?php echo t('manage_class'); ?></span>
          </a>
        </li>
        <li class="nav-item">
          <a href="manage_subject.php" class="nav-link <?php echo isActivePage('manage_subject.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📚</span>
            <span><?php echo t('manage_subject'); ?></span>
          </a>
        </li>
        <li class="nav-item">
          <a href="manage_chapter.php" class="nav-link <?php echo isActivePage('manage_chapter.php') ? 'active' : ''; ?>">
            <span class="nav-icon">📑</span>
            <span><?php echo t('manage_chapter'); ?></span>
          </a>
        </li>
        <?php endif; ?>
        <li class="nav-item">
          <a href="profile.php" class="nav-link <?php echo isActivePage('profile.php') ? 'active' : ''; ?>">
            <span class="nav-icon">👤</span>
            <span><?php echo t('profile'); ?></span>
          </a>
        </li>
        <li class="nav-item">
          <a href="logout.php" class="nav-link logout-link">
            <span class="nav-icon">🚪</span>
            <span><?php echo t('logout'); ?></span>
          </a>
        </li>
      </ul>
    </aside>

    <main class="main-content">
