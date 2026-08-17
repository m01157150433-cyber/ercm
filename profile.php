<?php
require_once __DIR__ . '/config.php';
if (!is_logged_in()) { redirect('login.php'); }

$user_id = $_SESSION['user_id'];
$messages = [];
$errors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_username':
                $new_username = trim($_POST['new_username'] ?? '');
                if (empty($new_username)) {
                    $errors[] = t('username_empty');
                } elseif (strlen($new_username) < 3) {
                    $errors[] = t('username_too_short');
                } else {
                    // Check if username already exists
                    $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
                    if ($stmt) {
                        $stmt->bind_param('si', $new_username, $user_id);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = t('username_exists');
                        } else {
                            // Update username
                            $update_stmt = $mysqli->prepare('UPDATE users SET username = ?, updated_at = NOW() WHERE id = ?');
                            if ($update_stmt) {
                                $update_stmt->bind_param('si', $new_username, $user_id);
                                if ($update_stmt->execute()) {
                                    $_SESSION['username'] = $new_username;
                                    $messages[] = t('username_updated');
                                } else {
                                    $errors[] = t('update_failed') . ': ' . $update_stmt->error;
                                }
                                $update_stmt->close();
                            }
                        }
                        $stmt->close();
                    }
                }
                break;

            case 'change_password':
                $current_password = $_POST['current_password'] ?? '';
                $new_password = $_POST['new_password'] ?? '';
                $confirm_password = $_POST['confirm_password'] ?? '';

                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    $errors[] = t('all_fields_required');
                } elseif ($new_password !== $confirm_password) {
                    $errors[] = t('password_mismatch');
                } elseif (strlen($new_password) < 6) {
                    $errors[] = t('password_too_short');
                } else {
                    // Verify current password
                    $stmt = $mysqli->prepare('SELECT password_hash FROM users WHERE id = ?');
                    if ($stmt) {
                        $stmt->bind_param('i', $user_id);
                        $stmt->execute();
                        $stmt->bind_result($password_hash);
                        if ($stmt->fetch() && password_verify($current_password, $password_hash)) {
                            // Update password
                            $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                            $update_stmt = $mysqli->prepare('UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?');
                            if ($update_stmt) {
                                $update_stmt->bind_param('si', $new_hash, $user_id);
                                if ($update_stmt->execute()) {
                                    $messages[] = t('password_changed');
                                } else {
                                    $errors[] = t('update_failed') . ': ' . $update_stmt->error;
                                }
                                $update_stmt->close();
                            }
                        } else {
                            $errors[] = t('current_password_incorrect');
                        }
                        $stmt->close();
                    }
                }
                break;
        }
    }
}

// Get current user information
$user_info = [];
$stmt = $mysqli->prepare('SELECT username, role, created_at, last_login FROM users WHERE id = ?');
if ($stmt) {
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $stmt->bind_result($username, $role, $created_at, $last_login);
    if ($stmt->fetch()) {
        $user_info = [
            'username' => $username,
            'role' => $role,
            'created_at' => $created_at,
            'last_login' => $last_login
        ];
    }
    $stmt->close();
}

function profileInitials(string $username): string {
    $parts = preg_split('/[\s._-]+/', trim($username));
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($username, 0, 2));
}

$pageTitle = t('profile');
include __DIR__ . '/header.php';
$roleKey = strtolower($user_info['role'] ?? 'teacher');
?>

<div class="profile-content">
  <?php if (!empty($messages)): ?>
    <div class="message-container success">
      <?php foreach ($messages as $msg): ?>
        <div class="message"><span class="message-content"><span>✅</span> <?php echo htmlspecialchars($msg); ?></span></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="message-container error">
      <?php foreach ($errors as $err): ?>
        <div class="message"><span class="message-content"><span>❌</span> <?php echo htmlspecialchars($err); ?></span></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="profile-hero">
    <div class="profile-avatar-lg"><?php echo htmlspecialchars(profileInitials($user_info['username'] ?? 'U')); ?></div>
    <div class="profile-hero-info">
      <h1><?php echo htmlspecialchars($user_info['username'] ?? ''); ?></h1>
      <p><?php echo t('profile_management'); ?></p>
      <span class="role-badge role-<?php echo $roleKey; ?>">
        <?php echo ($roleKey === 'admin' ? '👨‍💼' : '👨‍🏫'); ?>
        <?php echo t('role_' . $roleKey); ?>
      </span>
      <div class="profile-meta">
        <div class="profile-meta-item">
          <?php echo t('registration_date'); ?>
          <strong><?php echo $user_info['created_at'] ? date('Y-m-d', strtotime($user_info['created_at'])) : t('time_na'); ?></strong>
        </div>
        <div class="profile-meta-item">
          <?php echo t('last_login'); ?>
          <strong><?php echo $user_info['last_login'] ? date('Y-m-d H:i', strtotime($user_info['last_login'])) : t('time_never'); ?></strong>
        </div>
      </div>
    </div>
  </div>

  <div class="profile-grid">
    <div class="profile-card">
      <div class="card-header">
        <h2>✏️ <?php echo t('edit_profile'); ?></h2>
      </div>
      <div class="card-content">
        <form method="POST" class="profile-form">
          <input type="hidden" name="action" value="update_username">
          <div class="form-group">
            <label for="new_username"><?php echo t('new_username'); ?></label>
            <input type="text" id="new_username" name="new_username"
                   value="<?php echo htmlspecialchars($user_info['username'] ?? ''); ?>"
                   required minlength="3" maxlength="50">
          </div>
          <button type="submit" class="btn"><?php echo t('update_username'); ?></button>
        </form>
      </div>
    </div>

    <div class="profile-card">
      <div class="card-header">
        <h2>🔒 <?php echo t('change_password'); ?></h2>
      </div>
      <div class="card-content">
        <form method="POST" class="profile-form">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group">
            <label for="current_password"><?php echo t('current_password'); ?></label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
          </div>
          <div class="form-group">
            <label for="new_password"><?php echo t('new_password'); ?></label>
            <input type="password" id="new_password" name="new_password"
                   required minlength="6" autocomplete="new-password">
            <small class="form-help"><?php echo t('password_requirements'); ?></small>
          </div>
          <div class="form-group">
            <label for="confirm_password"><?php echo t('confirm_password'); ?></label>
            <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
          </div>
          <button type="submit" class="btn"><?php echo t('change_password'); ?></button>
        </form>
      </div>
    </div>

    <div class="profile-card">
      <div class="card-header">
        <h2>📋 <?php echo t('account_information'); ?></h2>
      </div>
      <div class="card-content">
        <div class="info-item">
          <span class="info-label"><?php echo t('username'); ?></span>
          <span class="info-value"><?php echo htmlspecialchars($user_info['username'] ?? ''); ?></span>
        </div>
        <div class="info-item">
          <span class="info-label"><?php echo t('user_role'); ?></span>
          <div class="role-display">
            <div class="role-badge role-<?php echo $roleKey; ?>">
              <div class="role-icon"><?php echo ($roleKey === 'admin' ? '👨‍💼' : '👨‍🏫'); ?></div>
              <div class="role-text">
                <span class="role-title"><?php echo t('role_' . $roleKey); ?></span>
                <span class="role-desc"><?php echo t('role_' . $roleKey . '_desc'); ?></span>
              </div>
            </div>
          </div>
        </div>
        <div class="info-item">
          <span class="info-label"><?php echo t('registration_date'); ?></span>
          <span class="info-value"><?php echo $user_info['created_at'] ? date('Y-m-d H:i', strtotime($user_info['created_at'])) : t('time_na'); ?></span>
        </div>
        <div class="info-item">
          <span class="info-label"><?php echo t('last_login'); ?></span>
          <span class="info-value"><?php echo $user_info['last_login'] ? date('Y-m-d H:i', strtotime($user_info['last_login'])) : t('time_never'); ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php
// Include footer
include __DIR__ . '/footer.php';
?>
