<?php
require_once __DIR__ . '/config.php';
if (!is_logged_in()) { redirect('login.php'); }

// 检查是否为管理员
if ($_SESSION['role'] !== 'admin') {
    redirect('dashboard.php');
}

$messages = [];
$errors = [];

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_user':
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'teacher';
                
                if (empty($username) || empty($password)) {
                    $errors[] = t('username_empty') . ' & ' . t('password_empty');
                } elseif (strlen($username) < 3) {
                    $errors[] = t('username_too_short');
                } elseif (strlen($password) < 6) {
                    $errors[] = t('password_too_short');
                } elseif (!in_array($role, ['admin', 'teacher'])) {
                    $errors[] = t('invalid_role');
                } else {
                    // 检查用户名是否已存在
                    $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ?');
                    if ($stmt) {
                        $stmt->bind_param('s', $username);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = t('username_exists');
                        } else {
                            // 创建新用户
                            $password_hash = password_hash($password, PASSWORD_DEFAULT);
                            $create_stmt = $mysqli->prepare('INSERT INTO users (username, password_hash, role, created_at, updated_at) VALUES (?, ?, ?, NOW(), NOW())');
                            if ($create_stmt) {
                                $create_stmt->bind_param('sss', $username, $password_hash, $role);
                                if ($create_stmt->execute()) {
                                    $messages[] = t('user_created');
                                } else {
                                    $errors[] = t('create_failed') . ': ' . $create_stmt->error;
                                }
                                $create_stmt->close();
                            }
                        }
                        $stmt->close();
                    }
                }
                break;

            case 'update_user':
                $user_id = $_POST['user_id'] ?? '';
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $role = $_POST['role'] ?? 'teacher';
                
                if (empty($user_id) || empty($username)) {
                    $errors[] = t('user_id_required') . ' & ' . t('username_empty');
                } elseif (strlen($username) < 3) {
                    $errors[] = t('username_too_short');
                } elseif (!in_array($role, ['admin', 'teacher'])) {
                    $errors[] = t('invalid_role');
                } else {
                    // 检查用户名是否已被其他用户使用
                    $stmt = $mysqli->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
                    if ($stmt) {
                        $stmt->bind_param('si', $username, $user_id);
                        $stmt->execute();
                        if ($stmt->get_result()->num_rows > 0) {
                            $errors[] = t('username_exists');
                        } else {
                            // 更新用户信息
                            if (!empty($password)) {
                                // 如果提供了新密码，更新密码
                                if (strlen($password) < 6) {
                                    $errors[] = t('password_too_short');
                                } else {
                                    $password_hash = password_hash($password, PASSWORD_DEFAULT);
                                    $update_stmt = $mysqli->prepare('UPDATE users SET username = ?, password_hash = ?, role = ?, updated_at = NOW() WHERE id = ?');
                                    if ($update_stmt) {
                                        $update_stmt->bind_param('sssi', $username, $password_hash, $role, $user_id);
                                        if ($update_stmt->execute()) {
                                            $messages[] = t('user_updated');
                                        } else {
                                            $errors[] = t('update_failed') . ': ' . $update_stmt->error;
                                        }
                                        $update_stmt->close();
                                    }
                                }
                            } else {
                                // 只更新用户名和身份
                                $update_stmt = $mysqli->prepare('UPDATE users SET username = ?, role = ?, updated_at = NOW() WHERE id = ?');
                                if ($update_stmt) {
                                    $update_stmt->bind_param('ssi', $username, $role, $user_id);
                                    if ($update_stmt->execute()) {
                                        $messages[] = t('user_updated');
                                    } else {
                                        $errors[] = t('update_failed') . ': ' . $update_stmt->error;
                                    }
                                    $update_stmt->close();
                                }
                            }
                        }
                        $stmt->close();
                    }
                }
                break;

            case 'delete_user':
                $user_id = $_POST['user_id'] ?? '';
                
                if (empty($user_id)) {
                    $errors[] = t('user_id_required');
                } elseif ($user_id == $_SESSION['user_id']) {
                    $errors[] = t('cannot_delete_self');
                } else {
                    // 删除用户
                    $delete_stmt = $mysqli->prepare('DELETE FROM users WHERE id = ?');
                    if ($delete_stmt) {
                        $delete_stmt->bind_param('i', $user_id);
                        if ($delete_stmt->execute()) {
                            $messages[] = t('user_deleted');
                        } else {
                            $errors[] = t('delete_failed') . ': ' . $delete_stmt->error;
                        }
                        $delete_stmt->close();
                    }
                }
                break;
        }
    }
}

// 获取用户列表
$users = [];
$stmt = $mysqli->prepare('SELECT id, username, role, created_at, last_login FROM users ORDER BY created_at DESC');
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
    }
    $stmt->close();
}

$total_users = count($users);
$admin_count = 0;
foreach ($users as $u) {
    if (isset($u['role']) && $u['role'] === 'admin') {
        $admin_count++;
    }
}
$teacher_count = $total_users - $admin_count;

function userInitials(string $username): string {
    $parts = preg_split('/[\s._-]+/', trim($username));
    if (count($parts) >= 2) {
        return strtoupper(substr($parts[0], 0, 1) . substr($parts[1], 0, 1));
    }
    return strtoupper(substr($username, 0, 2));
}

$pageTitle = t('user_management');
include __DIR__ . '/header.php';
?>

<div class="user-management-content">
  <div class="page-header">
    <h1>👥 <?php echo t('user_management'); ?></h1>
    <p><?php echo t('manage_users'); ?></p>
  </div>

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

  <div class="mini-stats">
    <div class="mini-stat">
      <div class="mini-stat-value"><?php echo $total_users; ?></div>
      <div class="mini-stat-label"><?php echo t('total_users'); ?></div>
    </div>
    <div class="mini-stat">
      <div class="mini-stat-value"><?php echo $admin_count; ?></div>
      <div class="mini-stat-label"><?php echo t('role_admin'); ?></div>
    </div>
    <div class="mini-stat">
      <div class="mini-stat-value"><?php echo $teacher_count; ?></div>
      <div class="mini-stat-label"><?php echo t('role_teacher'); ?></div>
    </div>
  </div>

  <div class="page-toolbar">
    <div class="search-box">
      <input type="search" id="userSearch" placeholder="<?php echo t('username'); ?>..." aria-label="Search users" />
    </div>
    <div class="page-toolbar-actions">
      <button type="button" class="btn btn-large" onclick="toggleCreateUserForm()" id="createUserBtn">
        ➕ <?php echo t('create_new_user'); ?>
      </button>
    </div>
  </div>

  <div class="create-user-section" id="createUserSection">
    <div class="section-panel">
      <div class="section-header">
        <h2>➕ <?php echo t('create_new_user'); ?></h2>
        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleCreateUserForm()">✕ <?php echo t('close'); ?></button>
      </div>
      <div class="section-body">
        <form method="POST" class="create-user-form">
          <input type="hidden" name="action" value="create_user">
          <div class="form-row">
            <div class="form-group">
              <label for="new_username"><?php echo t('username'); ?></label>
              <input type="text" id="new_username" name="username" required minlength="3" maxlength="50" placeholder="<?php echo t('enter_username'); ?>">
            </div>
            <div class="form-group">
              <label for="new_password"><?php echo t('password'); ?></label>
              <input type="password" id="new_password" name="password" required minlength="6" placeholder="<?php echo t('enter_password'); ?>">
            </div>
            <div class="form-group role-selection-group">
              <label for="new_role"><?php echo t('user_role'); ?></label>
              <div class="role-selector" id="create_role_selector">
                <div class="role-option active" data-value="teacher">
                  <div class="role-icon">👨‍🏫</div>
                  <div class="role-text">
                    <span class="role-title"><?php echo t('role_teacher'); ?></span>
                    <span class="role-desc"><?php echo t('role_teacher_desc'); ?></span>
                  </div>
                  <div class="role-check">✓</div>
                </div>
                <div class="role-option" data-value="admin">
                  <div class="role-icon">👨‍💼</div>
                  <div class="role-text">
                    <span class="role-title"><?php echo t('role_admin'); ?></span>
                    <span class="role-desc"><?php echo t('role_admin_desc'); ?></span>
                  </div>
                  <div class="role-check">✓</div>
                </div>
                <input type="hidden" id="new_role" name="role" value="teacher" required>
              </div>
            </div>
            <div class="form-group">
              <button type="submit" class="btn"><?php echo t('create'); ?></button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="section-panel user-list-section">
    <div class="section-header">
      <h2>📋 <?php echo t('user_list'); ?></h2>
      <span class="section-badge"><?php echo $total_users; ?> <?php echo t('users'); ?></span>
    </div>
    <div class="section-body" style="padding:0;">
    <?php if (empty($users)): ?>
      <div class="no-users">
        <div class="empty-state-icon">👥</div>
        <p><?php echo t('no_users'); ?></p>
      </div>
    <?php else: ?>
      <div class="user-table-container table-scroll">
        <table class="table user-table" id="userTable">
          <thead>
            <tr>
              <th><?php echo t('username'); ?></th>
              <th><?php echo t('user_role'); ?></th>
              <th><?php echo t('registration_date'); ?></th>
              <th><?php echo t('last_login'); ?></th>
              <th><?php echo t('actions'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $user): ?>
              <tr data-search="<?php echo htmlspecialchars(strtolower($user['username'])); ?>">
                <td>
                  <div class="user-cell">
                    <div class="user-avatar <?php echo strtolower($user['role']); ?>"><?php echo htmlspecialchars(userInitials($user['username'])); ?></div>
                    <div>
                      <div class="user-name"><?php echo htmlspecialchars($user['username']); ?></div>
                      <div style="font-size:0.75rem;color:var(--text-muted);">ID #<?php echo (int)$user['id']; ?></div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="role-badge role-<?php echo strtolower($user['role']); ?>">
                    <?php echo t('role_' . strtolower($user['role'])); ?>
                  </span>
                </td>
                <td class="date-cell"><?php echo $user['created_at'] ? date('Y-m-d H:i', strtotime($user['created_at'])) : t('time_na'); ?></td>
                <td class="date-cell"><?php echo $user['last_login'] ? date('Y-m-d H:i', strtotime($user['last_login'])) : t('time_never'); ?></td>
                <td class="actions-cell">
                  <div class="action-buttons">
                    <button type="button" class="btn btn-edit btn-sm" onclick="editUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($user['role'], ENT_QUOTES); ?>')">
                      ✏️ <?php echo t('edit'); ?>
                    </button>
                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                      <button type="button" class="btn btn-delete btn-sm" onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>')">
                        🗑️ <?php echo t('delete'); ?>
                      </button>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    </div>
  </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>✏️ <?php echo t('edit_user'); ?></h3>
      <span class="close" onclick="closeModal()">&times;</span>
    </div>
    <form method="POST" class="edit-user-form">
      <input type="hidden" name="action" value="update_user">
      <input type="hidden" id="edit_user_id" name="user_id">
      <div class="form-group">
        <label for="edit_username"><?php echo t('username'); ?></label>
        <input type="text" id="edit_username" name="username" required minlength="3" maxlength="50">
      </div>
      <div class="form-group">
        <label for="edit_password"><?php echo t('password'); ?> (<?php echo t('leave_blank_to_keep'); ?>)</label>
        <input type="password" id="edit_password" name="password" minlength="6">
      </div>
             <div class="form-group">
         <label for="edit_role"><?php echo t('user_role'); ?></label>
         <div class="role-selector" id="edit_role_selector">
           <div class="role-option" data-value="teacher">
             <div class="role-icon">👨‍🏫</div>
                            <div class="role-text">
                 <span class="role-title"><?php echo t('role_teacher'); ?></span>
                 <span class="role-desc"><?php echo t('role_teacher_desc'); ?></span>
               </div>
             <div class="role-check">✓</div>
           </div>
           <div class="role-option" data-value="admin">
             <div class="role-icon">👨‍💼</div>
             <div class="role-text">
               <span class="role-title"><?php echo t('role_admin'); ?></span>
               <span class="role-desc"><?php echo t('role_admin_desc'); ?></span>
             </div>
             <div class="role-check">✓</div>
           </div>
           <input type="hidden" id="edit_role" name="role" required>
         </div>
       </div>
      <div class="modal-actions">
        <button type="submit" class="btn btn-primary"><?php echo t('save_user'); ?></button>
        <button type="button" class="btn btn-secondary" onclick="closeModal()"><?php echo t('cancel'); ?></button>
      </div>
    </form>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>🗑️ <?php echo t('delete_user'); ?></h3>
      <span class="close" onclick="closeDeleteModal()">&times;</span>
    </div>
    <div class="modal-body">
      <p><?php echo t('confirm_delete'); ?> <strong id="delete_username"></strong>?</p>
      <p class="warning-text">⚠️ <?php echo t('delete_warning'); ?></p>
    </div>
    <form method="POST" class="delete-user-form">
      <input type="hidden" name="action" value="delete_user">
      <input type="hidden" id="delete_user_id" name="user_id">
      <div class="modal-actions">
        <button type="submit" class="btn btn-danger"><?php echo t('delete'); ?></button>
        <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()"><?php echo t('cancel'); ?></button>
      </div>
    </form>
  </div>
</div>

<script>
// 切换创建用户表单显示/隐藏
function toggleCreateUserForm() {
  const section = document.getElementById('createUserSection');
  const btn = document.getElementById('createUserBtn');
  section.classList.toggle('is-open');
  if (section.classList.contains('is-open')) {
    section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    btn.textContent = '✕ <?php echo t('close'); ?>';
  } else {
    btn.innerHTML = '➕ <?php echo t('create_new_user'); ?>';
  }
}

 // 编辑用户
 function editUser(userId, username, role) {
   document.getElementById('edit_user_id').value = userId;
   document.getElementById('edit_username').value = username;
   document.getElementById('edit_role').value = role;
   
   // 更新身份选择器的状态
   updateRoleSelector('edit_role_selector', role);
   
   document.getElementById('editModal').style.display = 'block';
 }

 // 更新身份选择器状态
 function updateRoleSelector(selectorId, selectedRole) {
   const selector = document.getElementById(selectorId);
   if (selector) {
     const options = selector.querySelectorAll('.role-option');
     options.forEach(option => {
       option.classList.remove('active');
       if (option.dataset.value === selectedRole) {
         option.classList.add('active');
       }
     });
   }
 }

 // 初始化身份选择器
 function initRoleSelectors() {
   // 创建用户表单的身份选择器
   const createRoleSelector = document.getElementById('create_role_selector');
   if (createRoleSelector) {
     const options = createRoleSelector.querySelectorAll('.role-option');
     options.forEach(option => {
       option.addEventListener('click', function() {
         // 移除其他选项的active状态
         options.forEach(opt => opt.classList.remove('active'));
         // 添加当前选项的active状态
         this.classList.add('active');
         // 更新隐藏的input值
         const hiddenInput = createRoleSelector.querySelector('input[type="hidden"]');
         if (hiddenInput) {
           hiddenInput.value = this.dataset.value;
         }
         
         // 添加点击反馈动画
         this.style.transform = 'scale(0.98)';
         setTimeout(() => {
           this.style.transform = '';
         }, 150);
       });
     });
   }

   // 编辑用户模态框的身份选择器
   const editRoleSelector = document.getElementById('edit_role_selector');
   if (editRoleSelector) {
     const options = editRoleSelector.querySelectorAll('.role-option');
     options.forEach(option => {
       option.addEventListener('click', function() {
         // 移除其他选项的active状态
         options.forEach(opt => opt.classList.remove('active'));
         // 添加当前选项的active状态
         this.classList.add('active');
         // 更新隐藏的input值
         const hiddenInput = editRoleSelector.querySelector('input[type="hidden"]');
         if (hiddenInput) {
           hiddenInput.value = this.dataset.value;
         }
         
         // 添加点击反馈动画
         this.style.transform = 'scale(0.98)';
         setTimeout(() => {
           this.style.transform = '';
         }, 150);
       });
     });
   }
 }

// 删除用户
function deleteUser(userId, username) {
  document.getElementById('delete_user_id').value = userId;
  document.getElementById('delete_username').textContent = username;
  document.getElementById('deleteModal').style.display = 'block';
}

// 关闭编辑模态框
function closeModal() {
  document.getElementById('editModal').style.display = 'none';
}

// 关闭删除模态框
function closeDeleteModal() {
  document.getElementById('deleteModal').style.display = 'none';
}

// 点击模态框外部关闭
window.onclick = function(event) {
  const editModal = document.getElementById('editModal');
  const deleteModal = document.getElementById('deleteModal');
  
  if (event.target === editModal) {
    editModal.style.display = 'none';
  }
  if (event.target === deleteModal) {
    deleteModal.style.display = 'none';
  }
}

 // ESC键关闭模态框
 document.addEventListener('keydown', function(event) {
   if (event.key === 'Escape') {
     closeModal();
     closeDeleteModal();
   }
 });

 // 页面加载完成后初始化身份选择器
 document.addEventListener('DOMContentLoaded', function() {
   initRoleSelectors();
   const search = document.getElementById('userSearch');
   const table = document.getElementById('userTable');
   if (search && table) {
     search.addEventListener('input', function() {
       const q = this.value.toLowerCase().trim();
       table.querySelectorAll('tbody tr').forEach(function(row) {
         const text = row.getAttribute('data-search') || '';
         row.style.display = !q || text.includes(q) ? '' : 'none';
       });
     });
   }
 });
</script>

<?php
// Include footer
include __DIR__ . '/footer.php';
?>
