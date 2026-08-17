<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

$message = '';
$error = '';

// 处理添加班级
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $class_name = trim($_POST['class_name'] ?? '');
        $form_type = $_POST['form_type'] ?? '';
        
        if ($class_name && in_array($form_type, ['Lower Form', 'Upper Form'])) {
            // 检查是否已存在相同的班级名称和表单类型
            $check_stmt = $mysqli->prepare('SELECT id FROM classes WHERE class_name = ? AND form_type = ?');
            if ($check_stmt) {
                $check_stmt->bind_param('ss', $class_name, $form_type);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = t('class_exists_error');
                } else {
                    $stmt = $mysqli->prepare('INSERT INTO classes (class_name, form_type) VALUES (?, ?)');
                    if ($stmt) {
                        $stmt->bind_param('ss', $class_name, $form_type);
                        if ($stmt->execute()) {
                            $message = t('class_added_success');
                        } else {
                            $error = t('database_error') . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error = t('please_fill_all_fields');
        }
    }
    
    // 处理编辑班级
    elseif ($_POST['action'] === 'edit') {
        $id = (int)($_POST['id'] ?? 0);
        $class_name = trim($_POST['class_name'] ?? '');
        $form_type = $_POST['form_type'] ?? '';
        
        if ($id && $class_name && in_array($form_type, ['Lower Form', 'Upper Form'])) {
            // 检查是否已存在相同的班级名称和表单类型（排除当前记录）
            $check_stmt = $mysqli->prepare('SELECT id FROM classes WHERE class_name = ? AND form_type = ? AND id != ?');
            if ($check_stmt) {
                $check_stmt->bind_param('ssi', $class_name, $form_type, $id);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = t('class_exists_error');
                } else {
                    $stmt = $mysqli->prepare('UPDATE classes SET class_name = ?, form_type = ? WHERE id = ?');
                    if ($stmt) {
                        $stmt->bind_param('ssi', $class_name, $form_type, $id);
                        if ($stmt->execute()) {
                            $message = t('class_updated_success');
                        } else {
                            $error = t('database_error') . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
                $check_stmt->close();
            }
        } else {
            $error = t('please_fill_all_fields');
        }
    }
    
    // 处理删除班级
    elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $mysqli->prepare('DELETE FROM classes WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                                        if ($stmt->execute()) {
                            $message = t('class_deleted_success');
                        } else {
                            $error = t('database_error') . $stmt->error;
                        }
                $stmt->close();
            }
        }
    }
}

// 获取所有班级
$classes = [];
$stmt = $mysqli->prepare('SELECT id, class_name, form_type, created_at FROM classes ORDER BY form_type, class_name');
if ($stmt) {
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    $stmt->close();
}
$pageTitle = t('manage_classes');
include __DIR__ . '/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>🎓 <?php echo t('manage_classes'); ?></h1>
        <p class="page-description"><?php echo t('add_edit_manage_classes'); ?></p>
    </div>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>


        <!-- 添加班级表单 -->
        <div class="card">
            <h2><?php echo t('add_new_class'); ?></h2>
            <form method="post" action="">
                <input type="hidden" name="action" value="add">
                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label class="label" for="class_name">📝 <?php echo t('class_name'); ?></label>
                            <input class="input" type="text" id="class_name" name="class_name" placeholder="<?php echo t('enter_class_name'); ?>" required>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label class="label" for="form_type">🏫 <?php echo t('form_type'); ?></label>
                            <select class="select" id="form_type" name="form_type" required>
                                <option value=""><?php echo t('select_form_type'); ?></option>
                                <option value="Lower Form"><?php echo t('lower_form'); ?></option>
                                <option value="Upper Form"><?php echo t('upper_form'); ?></option>
                            </select>
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn"><?php echo t('add_class'); ?></button>
            </form>
        </div>

        <!-- 班级列表 -->
        <div class="card">
            <h2><?php echo t('existing_classes'); ?></h2>
            <?php if (empty($classes)): ?>
                <div class="empty-state">
                    <p>📚 <?php echo t('no_classes_found'); ?></p>
                    <p><?php echo t('start_adding_class'); ?></p>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th><?php echo t('class_name'); ?></th>
                            <th><?php echo t('form_type'); ?></th>
                            <th><?php echo t('created_at'); ?></th>
                            <th><?php echo t('actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classes as $class): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($class['class_name']); ?></td>
                                <td><?php echo htmlspecialchars($class['form_type']); ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($class['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-secondary btn-sm" onclick="editClass(<?php echo $class['id']; ?>, '<?php echo htmlspecialchars($class['class_name']); ?>', '<?php echo htmlspecialchars($class['form_type']); ?>')">✏️ <?php echo t('edit'); ?></button>
                                        <button class="btn btn-danger btn-sm" onclick="deleteClass(<?php echo $class['id']; ?>)">🗑️ <?php echo t('delete'); ?></button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <!-- 编辑班级模态框 -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">✏️ <?php echo t('edit_class'); ?></h3>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <form method="post" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label class="label" for="edit_class_name">📝 <?php echo t('class_name'); ?></label>
                    <input class="input" type="text" id="edit_class_name" name="class_name" placeholder="<?php echo t('enter_class_name_edit'); ?>" required>
                </div>
                <div class="form-group">
                    <label class="label" for="edit_form_type">🏫 <?php echo t('form_type'); ?></label>
                    <select class="select" id="edit_form_type" name="form_type" required>
                        <option value="Lower Form"><?php echo t('lower_form'); ?></option>
                        <option value="Upper Form"><?php echo t('upper_form'); ?></option>
                    </select>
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
            <p style="color: #e53e3e; font-weight: 500; margin-bottom: 20px;"><?php echo t('confirm_delete_class'); ?></p>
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
        function editClass(id, className, formType) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_class_name').value = className;
            document.getElementById('edit_form_type').value = formType;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteClass(id) {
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
