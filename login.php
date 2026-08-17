<?php
require_once __DIR__ . '/config.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $displayMode = $_POST['display_mode'] ?? 'desktop';
    $_SESSION['display_mode'] = in_array($displayMode, ['desktop', 'mobile']) ? $displayMode : 'desktop';

    if ($username !== '' && $password !== '') {
        $stmt = $mysqli->prepare('SELECT id, username, password_hash, role FROM users WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result && $result->num_rows > 0) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password_hash'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];

                    $update_stmt = $mysqli->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                    if ($update_stmt) {
                        $update_stmt->bind_param('i', $user['id']);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }

                    $stmt->close();
                    redirect('dashboard.php');
                } else {
                    $error = t('login_failed');
                }
            } else {
                $error = t('login_failed');
            }
            $stmt->close();
        } else {
            $error = 'DB Error';
        }
    } else {
        $error = t('login_failed');
    }
}

$prefUsername = $_POST['username'] ?? 'admin';
$prefPassword = $_POST['password'] ?? 'admin123';
$theme = $_SESSION['theme'] ?? 'light';
?>
<!doctype html>
<html lang="<?php echo htmlspecialchars($currentLang); ?>" data-theme="<?php echo htmlspecialchars($theme); ?>">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title><?php echo t('app_title'); ?></title>
  <link rel="stylesheet" href="assets/css/auth.css" />
  <script>
    function switchTheme() {
      var html = document.documentElement;
      var next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      html.setAttribute('data-theme', next);
      try { localStorage.setItem('theme', next); } catch (e) {}
    }
    function restoreTheme() {
      try {
        var v = localStorage.getItem('theme');
        if (v) document.documentElement.setAttribute('data-theme', v);
      } catch (e) {}
    }
    function switchLang(code) {
      location.href = location.pathname + '?lang=' + code;
    }
    function togglePassword() {
      var p = document.getElementById('password');
      var icon = document.getElementById('eye_icon');
      if (!p) return;
      if (p.type === 'password') { p.type = 'text'; if (icon) icon.textContent = '🙈'; }
      else { p.type = 'password'; if (icon) icon.textContent = '👁️'; }
    }
    document.addEventListener('DOMContentLoaded', restoreTheme);
  </script>
</head>
<body>
  <div class="auth-bg" aria-hidden="true">
    <div class="orb one"></div>
    <div class="orb two"></div>
    <div class="orb three"></div>
  </div>

  <div class="auth-topbar">
    <select class="auth-select" onchange="switchLang(this.value)" aria-label="Language">
      <option value="en" <?php echo $currentLang === 'en' ? 'selected' : ''; ?>>🌐 EN</option>
      <option value="zh" <?php echo $currentLang === 'zh' ? 'selected' : ''; ?>>🇨🇳 中文</option>
      <option value="ms" <?php echo $currentLang === 'ms' ? 'selected' : ''; ?>>🇲🇾 BM</option>
    </select>
    <button type="button" class="auth-icon-btn" onclick="switchTheme()" title="Theme" aria-label="Theme">🌓</button>
  </div>

  <div class="auth-container">
    <form class="auth-card" method="post" action="">
      <div class="auth-logo">📋</div>
      <h1 class="auth-title"><?php echo t('welcome'); ?></h1>
      <p class="auth-subtitle"><?php echo t('login'); ?> · <?php echo t('app_name'); ?></p>

      <div class="auth-field">
        <label class="auth-label" for="username"><?php echo t('username'); ?></label>
        <input class="auth-input" id="username" name="username" type="text" autocomplete="username"
               value="<?php echo htmlspecialchars($prefUsername); ?>" required />
      </div>

      <div class="auth-field">
        <label class="auth-label" for="password"><?php echo t('password'); ?></label>
        <div class="auth-input-wrap">
          <input class="auth-input" id="password" name="password" type="password" autocomplete="current-password"
                 value="<?php echo htmlspecialchars($prefPassword); ?>" required />
          <button class="auth-eye" type="button" aria-label="Toggle password" onclick="togglePassword()">
            <span id="eye_icon">👁️</span>
          </button>
        </div>
      </div>

      <?php if ($error): ?>
        <div class="auth-error"><?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>

      <button class="auth-btn" type="submit"><?php echo t('sign_in'); ?></button>

      <div class="auth-footer">© <?php echo date('Y'); ?> · <?php echo t('app_name_short'); ?> · <?php echo t('copyright'); ?></div>
    </form>
  </div>
</body>
</html>
