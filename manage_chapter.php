<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}



$message = '';
$error = '';

// 处理添加章节
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $subject_id = (int)($_POST['subject_id'] ?? 0);
        $textbook_name = trim($_POST['textbook_name'] ?? '');
        $textbook_number = trim($_POST['textbook_number'] ?? '');
        $chapter_title = trim($_POST['chapter_title'] ?? '');
        
        if ($subject_id && $textbook_name && $textbook_number && $chapter_title) {
            // 检查是否已存在相同的章节（同一科目下的相同教材编号）
            $check_stmt = $mysqli->prepare('SELECT id FROM chapters WHERE subject_id = ? AND textbook_number = ?');
            if ($check_stmt) {
                $check_stmt->bind_param('is', $subject_id, $textbook_number);
                $check_stmt->execute();
                $result = $check_stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $error = t('chapter_exists_error');
                } else {
                    $stmt = $mysqli->prepare('INSERT INTO chapters (subject_id, textbook_name, textbook_number, chapter_title) VALUES (?, ?, ?, ?)');
                    if ($stmt) {
                        $stmt->bind_param('isss', $subject_id, $textbook_name, $textbook_number, $chapter_title);
                        if ($stmt->execute()) {
                            $message = t('chapter_added_success');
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
    
    // 处理删除章节
    elseif ($_POST['action'] === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id) {
            $stmt = $mysqli->prepare('DELETE FROM chapters WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $id);
                if ($stmt->execute()) {
                    $message = t('chapter_deleted_success');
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
$subjects_stmt = $mysqli->prepare('SELECT id, subject_name FROM subjects ORDER BY subject_name');
if ($subjects_stmt) {
    $subjects_stmt->execute();
    $result = $subjects_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    $subjects_stmt->close();
}

// 获取所有章节
$chapters = [];

// 检查 chapters 表是否存在
$table_exists = false;
$check_table = $mysqli->query("SHOW TABLES LIKE 'chapters'");
if ($check_table && $check_table->num_rows > 0) {
    $table_exists = true;
}

if ($table_exists) {
    $stmt = $mysqli->prepare('SELECT c.id, c.textbook_name, c.textbook_number, c.chapter_title, c.created_at, 
                             s.subject_name 
                             FROM chapters c 
                             JOIN subjects s ON c.subject_id = s.id 
                             ORDER BY s.subject_name, c.textbook_name, c.textbook_number');
    if ($stmt) {
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $chapters[] = $row;
        }
        $stmt->close();
    }
}
$pageTitle = t('manage_chapter');
include __DIR__ . '/header.php';
?>

<div class="container">
    <div class="page-header">
        <h1>📑 <?php echo t('manage_chapter'); ?></h1>
        <p class="page-description"><?php echo t('add_edit_manage_chapters'); ?></p>
    </div>

    <?php if ($message): ?>
        <div class="message success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>



    <!-- 添加章节表单 -->
    <div class="card">
        <h2><?php echo t('add_new_chapter'); ?></h2>
        <form method="post" action="">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label class="label" for="subject_id">📚 <?php echo t('subject'); ?></label>
                <select class="select" id="subject_id" name="subject_id" required>
                    <option value=""><?php echo t('select_subject'); ?></option>
                    <?php foreach ($subjects as $subject): ?>
                        <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['subject_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="label" for="textbook_name">📚 <?php echo t('textbook_name'); ?></label>
                <input class="input" type="text" id="textbook_name" name="textbook_name" 
                       placeholder="<?php echo t('enter_textbook_name'); ?>" required>
                <small class="form-help"><?php echo t('textbook_name_help'); ?></small>
            </div>
            <div class="form-group">
                <label class="label" for="textbook_number">📖 <?php echo t('textbook_number'); ?></label>
                <input class="input" type="text" id="textbook_number" name="textbook_number" 
                       placeholder="<?php echo t('enter_textbook_number'); ?>" required>
                <small class="form-help"><?php echo t('textbook_number_help'); ?></small>
            </div>
            <div class="form-group">
                <label class="label" for="chapter_title">📝 <?php echo t('chapter_title'); ?></label>
                <input class="input" type="text" id="chapter_title" name="chapter_title" 
                       placeholder="<?php echo t('enter_chapter_title'); ?>" required>
            </div>
            <button type="submit" class="btn"><?php echo t('add_chapter'); ?></button>
        </form>
    </div>

    <!-- 章节列表 -->
    <div class="card">
        <h2><?php echo t('existing_chapters'); ?></h2>
        <?php if (empty($chapters)): ?>
            <div class="empty-state">
                <p>📑 <?php echo t('no_chapters_found'); ?></p>
                <p><?php echo t('start_adding_chapter'); ?></p>
            </div>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th><?php echo t('ID'); ?></th>
                        <th><?php echo t('subject'); ?></th>
                        <th><?php echo t('textbook_name'); ?></th>
                        <th><?php echo t('textbook_number'); ?></th>
                        <th><?php echo t('chapter_title'); ?></th>
                        <th><?php echo t('created_at'); ?></th>
                        <th><?php echo t('actions'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($chapters as $chapter): ?>
                        <tr>
                            <td><?php echo $chapter['id']; ?></td>
                            <td><?php echo htmlspecialchars($chapter['subject_name']); ?></td>
                            <td><?php echo htmlspecialchars($chapter['textbook_name']); ?></td>
                            <td><span class="textbook-number"><?php echo htmlspecialchars($chapter['textbook_number']); ?></span></td>
                            <td><?php echo htmlspecialchars($chapter['chapter_title']); ?></td>
                            <td><?php echo date('Y-m-d H:i', strtotime($chapter['created_at'])); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn btn-danger btn-sm" onclick="deleteChapter(<?php echo $chapter['id']; ?>, '<?php echo htmlspecialchars($chapter['chapter_title']); ?>')">🗑️ <?php echo t('delete'); ?></button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<!-- 删除确认模态框 -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3 class="modal-title">⚠️ <?php echo t('confirm_delete'); ?></h3>
            <button class="close" onclick="closeDeleteModal()">&times;</button>
        </div>
        <p style="color: #e53e3e; font-weight: 500; margin-bottom: 20px;">
            <?php echo t('delete_chapter_warning'); ?>
        </p>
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
    function deleteChapter(id, chapterTitle) {
        document.getElementById('delete_id').value = id;
        document.getElementById('chapterTitle').textContent = chapterTitle;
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
