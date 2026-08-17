<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

$message = '';
$error = '';

// 处理添加科目
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $subject_name = trim($_POST['subject_name'] ?? '');
        
        if ($subject_name) {
            // 检查是否已存在相同的科目名称
            $check_stmt = $mysqli->prepare('SELECT id FROM subjects WHERE subject_name = ?');
            if ($check_stmt) {
                $check_stmt->bind_param('s', $subject_name);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = t('subject_exists_error');
                } else {
                    $stmt = $mysqli->prepare('INSERT INTO subjects (subject_name) VALUES (?)');
                    if ($stmt) {
                        $stmt->bind_param('s', $subject_name);
                        if ($stmt->execute()) {
                            $message = t('subject_added_success');
                        } else {
                            $error = t('database_error') . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error = t('please_enter_subject_name');
        }
    }
    
    // 处理编辑科目
    elseif ($_POST['action'] === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $subject_name = trim($_POST['subject_name'] ?? '');
        
        if ($id && $subject_name) {
            // 检查是否已存在相同的科目名称（排除当前记录）
            $check_stmt = $mysqli->prepare('SELECT id FROM subjects WHERE subject_name = ? AND id != ?');
            if ($check_stmt) {
                $check_stmt->bind_param('si', $subject_name, $id);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = t('subject_exists_error');
                } else {
                    $stmt = $mysqli->prepare('UPDATE subjects SET subject_name = ? WHERE id = ?');
                    if ($stmt) {
                        $stmt->bind_param('si', $subject_name, $id);
                        if ($stmt->execute()) {
                            $message = t('subject_updated_success');
                        } else {
                            $error = t('database_error') . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error = t('please_enter_subject_name');
        }
    }
    
    // 处理删除科目
    elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $mysqli->prepare('DELETE FROM subjects WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $message = t('subject_deleted_success');
                } else {
                    $error = t('database_error') . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// 获取所有科目
$subjects = [];

// 检查 subject_usage 表是否存在
$table_exists = false;
$check_table = $mysqli->query("SHOW TABLES LIKE 'subject_usage'");
if ($check_table && $check_table->num_rows > 0) {
    $table_exists = true;
}

if ($table_exists) {
    // 如果表存在，使用完整的查询
    $stmt = $mysqli->prepare('SELECT s.id, s.subject_name, s.created_at, 
                             (SELECT COUNT(*) FROM subject_usage su WHERE su.subject_id = s.id) as usage_count 
                             FROM subjects s ORDER BY s.subject_name');
} else {
    // 如果表不存在，只查询基本信息，usage_count 设为 0
    $stmt = $mysqli->prepare('SELECT id, subject_name, created_at FROM subjects ORDER BY subject_name');
}

if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        // 如果表不存在，添加默认的 usage_count
        if (!$table_exists) {
            $row['usage_count'] = 0;
        }
        $subjects[] = $row;
    }
    $stmt->close();
}
$pageTitle = t('manage_subjects');
include __DIR__ . '/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>📚 <?php echo t('manage_subjects'); ?></h1>
        <p class="page-description"><?php echo t('add_edit_manage_subjects'); ?></p>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>


    <!-- 添加科目表单 -->
    <div class="card">
        <h2><?php echo t('add_new_subject'); ?></h2>
        <form method="post" action="">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label class="label" for="subject_name">📝 <?php echo t('subject_name'); ?></label>
                <input class="input" type="text" id="subject_name" name="subject_name" placeholder="<?php echo t('enter_subject_name'); ?>" required>
            </div>
            <button type="submit" class="btn"><?php echo t('add_subject'); ?></button>
        </form>
    </div>

    <!-- 科目列表 -->
    <div class="card">
        <h2><?php echo t('existing_subjects'); ?></h2>
        <?php if (empty($subjects)): ?>
            <div class="empty-state">
                <p>📚 <?php echo t('no_subjects_found'); ?></p>
                <p><?php echo t('start_adding_subject'); ?></p>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th><?php echo t('ID'); ?></th>
                        <th><?php echo t('subject_name'); ?></th>
                        <th><?php echo t('usage_count'); ?></th>
                        <th><?php echo t('created_at'); ?></th>
                        <th><?php echo t('actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><?php echo $subject['id']; ?></td>
                            <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
                            <td><?php echo $subject['usage_count'] ?? 0; ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($subject['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-secondary btn-sm" onclick="editSubject(<?php echo $subject['id']; ?>, '<?php echo htmlspecialchars($subject['subject_name']); ?>')">✏️ <?php echo t('edit'); ?></button>
                                    <button class="btn btn-danger btn-sm" onclick="deleteSubject(<?php echo $subject['id']; ?>)">🗑️ <?php echo t('delete'); ?></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

    <!-- 编辑科目模态框 -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">✏️ <?php echo t('edit_subject'); ?></h3>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <form method="post" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label class="label" for="edit_subject_name">📝 <?php echo t('subject_name'); ?></label>
                    <input class="input" type="text" id="edit_subject_name" name="subject_name" placeholder="<?php echo t('enter_subject_name_edit'); ?>" required>
                </div>
                <div class="row">
                    <div class="col">
                        <button type="submit" class="btn"><?php echo t('update'); ?></button>
                    </div>
                    <div class="col">
                        <button type="button" class="btn btn-secondary" onclick="closeModal()"><?php echo t('cancel'); ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 删除确认模态框 -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">⚠️ <?php echo t('confirm_delete'); ?></h3>
                <button class="close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <p style="color: #e53e3e; font-weight: 500; margin-bottom: 20px;"><?php echo t('delete_subject_warning'); ?></p>
            <form method="post" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" id="delete_id">
                <div class="row">
                    <div class="col">
                        <button type="submit" class="btn btn-danger"><?php echo t('delete'); ?></button>
                    </div>
                    <div class="col">
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()"><?php echo t('cancel'); ?></button>
                    </div>
                </div>
            </form>
        </div>
    </div>

<script>
    function editSubject(id, subjectName) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_subject_name').value = subjectName;
        document.getElementById('editModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('editModal').style.display = 'none';
    }

    function deleteSubject(id) {
        document.getElementById('delete_id').value = id;
        document.getElementById('deleteModal').style.display = 'block';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }

    // 点击模态框外部关闭
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

<?php include __DIR__ . '/footer.php'; ?>
