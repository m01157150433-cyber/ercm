<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

// 获取当前用户信息
$current_user = [];
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id) {
    $user_stmt = $mysqli->prepare('SELECT username, role FROM users WHERE id = ?');
    if ($user_stmt) {
        $user_stmt->bind_param('i', $user_id);
        $user_stmt->execute();
        $result = $user_stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $current_user = $result->fetch_assoc();
        }
        $user_stmt->close();
    }
}

// 调试信息 - 可以在开发时取消注释
// error_log("DEBUG: Current user info: " . print_r($current_user, true));

// 处理删除操作
if ($_POST['action'] ?? '' === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $delete_stmt = $mysqli->prepare('DELETE FROM teaching_records WHERE id = ?');
        if ($delete_stmt) {
            $delete_stmt->bind_param('i', $id);
            if ($delete_stmt->execute()) {
                $success_message = t('teaching_record_deleted_successfully');
            } else {
                $error_message = t('error_deleting_teaching_record');
            }
            $delete_stmt->close();
        }
    }
}

// 获取过滤参数
$filter_class = $_GET['filter_class'] ?? '';
$filter_subject = $_GET['filter_subject'] ?? '';
$filter_chapter = $_GET['filter_chapter'] ?? '';
$filter_start_time = $_GET['filter_start_time'] ?? '';
$filter_end_time = $_GET['filter_end_time'] ?? '';
$filter_topic = $_GET['filter_topic'] ?? '';


// 构建查询条件
$where_conditions = [];
$params = [];
$param_types = '';

if ($filter_class) {
    $where_conditions[] = 'c.class_name LIKE ?';
    $params[] = "%$filter_class%";
    $param_types .= 's';
}

if ($filter_subject) {
    $where_conditions[] = 's.subject_name LIKE ?';
    $params[] = "%$filter_subject%";
    $param_types .= 's';
}

if ($filter_chapter) {
    $where_conditions[] = 'ch.chapter_title LIKE ?';
    $params[] = "%$filter_chapter%";
    $param_types .= 's';
}

if ($filter_start_time) {
    $where_conditions[] = 'tr.start_time >= ?';
    $params[] = $filter_start_time;
    $param_types .= 's';
}

if ($filter_end_time) {
    $where_conditions[] = 'tr.end_time <= ?';
    $params[] = $filter_end_time;
    $param_types .= 's';
}

if ($filter_topic) {
    $where_conditions[] = 'tr.topic LIKE ?';
    $params[] = "%$filter_topic%";
    $param_types .= 's';
}



// 构建SQL查询 - 确保包含发布者信息
$sql = 'SELECT tr.*, c.class_name, c.form_type, s.subject_name, ch.textbook_name, ch.textbook_number, ch.chapter_title
        FROM teaching_records tr 
        JOIN classes c ON tr.class_id = c.id 
        JOIN subjects s ON tr.subject_id = s.id 
        JOIN chapters ch ON tr.chapter_id = ch.id';

if (!empty($where_conditions)) {
    $sql .= ' WHERE ' . implode(' AND ', $where_conditions);
}

$sql .= ' ORDER BY tr.teaching_date DESC, tr.start_time DESC';

// 执行查询
$teaching_records = [];
$stmt = $mysqli->prepare($sql);

if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($param_types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $teaching_records[] = $row;
    }
    $stmt->close();
}

// 获取所有班级、科目、章节用于过滤
$classes = [];
$subjects = [];
$chapters = [];

$classes_stmt = $mysqli->prepare('SELECT id, class_name, form_type FROM classes ORDER BY class_name');
if ($classes_stmt) {
    $classes_stmt->execute();
    $result = $classes_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    $classes_stmt->close();
}

$subjects_stmt = $mysqli->prepare('SELECT id, subject_name FROM subjects ORDER BY subject_name');
if ($subjects_stmt) {
    $subjects_stmt->execute();
    $result = $subjects_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
    $subjects_stmt->close();
}

$chapters_stmt = $mysqli->prepare('SELECT c.id, c.textbook_name, c.chapter_title, s.subject_name 
                                  FROM chapters c 
                                  JOIN subjects s ON c.subject_id = s.id 
                                  ORDER BY s.subject_name, c.textbook_name, c.chapter_title');
if ($chapters_stmt) {
    $chapters_stmt->execute();
    $result = $chapters_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $chapters[] = $row;
    }
    $chapters_stmt->close();
}

// 周数计算函数（与 reports.php 保持一致）
function calculateWeekOfMonth($dateString) {
    $date = new DateTime($dateString);
    $day = (int)$date->format('j');
    
    if ($day >= 1 && $day <= 7) return 1;
    if ($day >= 8 && $day <= 14) return 2;
    if ($day >= 15 && $day <= 21) return 3;
    if ($day >= 22 && $day <= 28) return 4;
    if ($day >= 29 && $day <= 31) return 5;
    
    return 0;
}

$active_filters = array_filter([
    'class' => $filter_class,
    'subject' => $filter_subject,
    'chapter' => $filter_chapter,
    'topic' => $filter_topic,
    'start' => $filter_start_time,
    'end' => $filter_end_time,
]);

$pageTitle = t('teaching_records');
include __DIR__ . '/header.php';
?>
<div class="page-container">
        <?php if (isset($success_message)): ?>
            <div class="message success">
                <div class="message-content">
                    <span>✅</span>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="message error">
                <div class="message-content">
                    <span>❌</span>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="records-page-header">
            <div class="page-header">
                <h1>📊 <?php echo t('teaching_records'); ?></h1>
                <p><?php echo t('view_and_filter_teaching_records'); ?></p>
            </div>
            <a href="reports.php" class="btn btn-large">➕ <?php echo t('add_teaching_record'); ?></a>
        </div>

        <div class="filters-container">
            <div class="filters-header">
                <h3>🔍 <?php echo t('apply_filters'); ?></h3>
                <?php if (!empty($active_filters)): ?>
                    <span class="section-badge"><?php echo count($active_filters); ?> active</span>
                <?php endif; ?>
            </div>
            <?php if (!empty($active_filters)): ?>
            <div class="filter-chips">
                <?php if ($filter_class): ?><span class="filter-chip">🏫 <?php echo htmlspecialchars($filter_class); ?></span><?php endif; ?>
                <?php if ($filter_subject): ?><span class="filter-chip">📚 <?php echo htmlspecialchars($filter_subject); ?></span><?php endif; ?>
                <?php if ($filter_chapter): ?><span class="filter-chip">📑 <?php echo htmlspecialchars($filter_chapter); ?></span><?php endif; ?>
                <?php if ($filter_topic): ?><span class="filter-chip">📝 <?php echo htmlspecialchars($filter_topic); ?></span><?php endif; ?>
                <?php if ($filter_start_time): ?><span class="filter-chip">⏰ ≥ <?php echo htmlspecialchars($filter_start_time); ?></span><?php endif; ?>
                <?php if ($filter_end_time): ?><span class="filter-chip">⏰ ≤ <?php echo htmlspecialchars($filter_end_time); ?></span><?php endif; ?>
                <a href="teaching_records.php" class="filter-chip" style="background:var(--error-bg);color:var(--error);">✕ <?php echo t('clear_filters'); ?></a>
            </div>
            <?php endif; ?>
            <form method="get" action="">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label for="filter_class">🏫 <?php echo t('class'); ?></label>
                        <select id="filter_class" name="filter_class">
                            <option value=""><?php echo t('all_classes'); ?></option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class['class_name']); ?>" 
                                        <?php echo $filter_class === $class['class_name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class['class_name'] . ' (' . $class['form_type'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_subject">📚 <?php echo t('subject'); ?></label>
                        <select id="filter_subject" name="filter_subject">
                            <option value=""><?php echo t('all_subjects'); ?></option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo htmlspecialchars($subject['subject_name']); ?>" 
                                        <?php echo $filter_subject === $subject['subject_name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($subject['subject_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_chapter">📑 <?php echo t('chapter'); ?></label>
                        <select id="filter_chapter" name="filter_chapter">
                            <option value=""><?php echo t('all_chapters'); ?></option>
                            <?php foreach ($chapters as $chapter): ?>
                                <option value="<?php echo htmlspecialchars($chapter['chapter_title']); ?>" 
                                        <?php echo $filter_chapter === $chapter['chapter_title'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($chapter['chapter_title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_start_time">⏰ <?php echo t('start_time'); ?></label>
                        <input type="time" id="filter_start_time" name="filter_start_time" 
                               value="<?php echo htmlspecialchars($filter_start_time); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_end_time">⏰ <?php echo t('end_time'); ?></label>
                        <input type="time" id="filter_end_time" name="filter_end_time" 
                               value="<?php echo htmlspecialchars($filter_end_time); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="filter_topic">📝 <?php echo t('topic'); ?></label>
                        <input type="text" id="filter_topic" name="filter_topic" 
                               placeholder="<?php echo t('enter_topic'); ?>" 
                               value="<?php echo htmlspecialchars($filter_topic); ?>">
                    </div>
                    
                    
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">🔍 <?php echo t('apply_filters'); ?></button>
                    <a href="teaching_records.php" class="btn-filter btn-clear">🗑️ <?php echo t('clear_filters'); ?></a>
                </div>
            </form>
        </div>
        
        <!-- 记录统计和导出 -->
        <div class="records-summary">
            <div class="summary-content">
                <div class="summary-info">
                    <h2><?php echo t('teaching_records_summary'); ?></h2>
                    <p class="records-count"><?php echo count($teaching_records); ?></p>
                    <p><?php echo t('records_found'); ?></p>
                </div>
                <div class="export-actions">
                    <div class="export-selection">
                        <label class="checkbox-label">
                            <input type="checkbox" id="select_all" onchange="toggleAllRecords()">
                            <span class="checkmark"></span>
                            <?php echo t('select_all'); ?>
                        </label>
                        <button type="button" class="btn-export" onclick="exportSelectedPDF()">
                            📄 <?php echo t('export_selected_pdf'); ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 教学记录列表 -->
        <div class="table-container table-scroll">
            <?php if (empty($teaching_records)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📊</div>
                    <p><?php echo t('no_teaching_records_found'); ?></p>
                    <p><?php echo t('try_adjusting_filters'); ?></p>
                    <a href="reports.php" class="btn">➕ <?php echo t('add_teaching_record'); ?></a>
                </div>
            <?php else: ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th class="checkbox-header">
                                <label class="checkbox-label">
                                    <input type="checkbox" id="select_all_header" onchange="toggleAllRecords()">
                                </label>
                            </th>
                            <th><?php echo t('class'); ?></th>
                            <th><?php echo t('subject'); ?></th>
                            <th><?php echo t('chapter'); ?></th>
                            <th><?php echo t('topic'); ?></th>
                            <th><?php echo t('publisher'); ?></th>
                            <th><?php echo t('teaching_date'); ?></th>
                            <th><?php echo t('week'); ?></th>
                            <th><?php echo t('actions'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teaching_records as $record): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <label class="checkbox-label">
                                        <input type="checkbox" class="record-checkbox" value="<?php echo $record['id']; ?>" onchange="updateSelectAllStatus()">
                                    </label>
                                </td>
                                <td><span class="badge badge-primary"><?php echo htmlspecialchars($record['class_name']); ?></span></td>
                                <td><?php echo htmlspecialchars($record['subject_name']); ?></td>
                                <td><?php echo htmlspecialchars($record['chapter_title']); ?></td>
                                <td class="topic-cell" title="<?php echo htmlspecialchars($record['topic'] ?? ''); ?>"><?php echo htmlspecialchars($record['topic'] ?? ''); ?></td>
                                <td>
                                    <div class="publisher-info">
                                        <?php
                                        $publisher_name = $record['publisher_name'] ?? 'Unknown';
                                        $publisher_role = $record['publisher_role'] ?? 'teacher';
                                        ?>
                                        <div class="publisher-name"><?php echo htmlspecialchars($publisher_name); ?></div>
                                        <div class="publisher-role"><?php echo htmlspecialchars($publisher_role); ?></div>
                                    </div>
                                </td>
                                <td class="date-cell"><span class="date-badge"><?php echo htmlspecialchars($record['teaching_date']); ?></span></td>
                                <td><span class="week-badge"><?php echo (int)calculateWeekOfMonth($record['teaching_date']); ?></span></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="view_teaching_record.php?id=<?php echo $record['id']; ?>"
                                           class="btn btn-view btn-sm" title="<?php echo t('view_details'); ?>">
                                            👁️ <?php echo t('view'); ?>
                                        </a>
                                        <button type="button" class="btn btn-danger btn-sm"
                                                onclick="deleteRecord(<?php echo $record['id']; ?>, '<?php echo htmlspecialchars(addslashes($record['chapter_title'])); ?>')"
                                                title="<?php echo t('delete_record'); ?>">
                                            🗑️
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    
    <!-- 删除确认模态框 -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">⚠️ <?php echo t('confirm_delete'); ?></h3>
                <button class="close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p><?php echo t('delete_teaching_record_warning'); ?> "<strong id="recordTopic"></strong>"?</p>
                <form method="post" action="">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" id="delete_id">
                    <div class="modal-actions">
                        <button type="submit" class="btn btn-danger"><?php echo t('delete'); ?></button>
                        <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()"><?php echo t('cancel'); ?></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // 添加加载状态
        function showLoading() {
            const overlay = document.createElement('div');
            overlay.id = 'loadingOverlay';
            overlay.className = 'loading-overlay';
            overlay.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p>...</p></div>';
            document.body.appendChild(overlay);
        }
        
        function hideLoading() {
            const loadingOverlay = document.getElementById('loadingOverlay');
            if (loadingOverlay) {
                loadingOverlay.remove();
            }
        }
        
        function deleteRecord(id, chapterTitle) {
            console.log('Delete function called for ID:', id, 'Chapter:', chapterTitle);
            document.getElementById('delete_id').value = id;
            document.getElementById('recordTopic').textContent = chapterTitle;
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
        
        // 动态过滤章节选项
        document.getElementById('filter_subject').addEventListener('change', function() {
            const subjectId = this.value;
            const chapterSelect = document.getElementById('filter_chapter');
            const chapters = <?php echo json_encode($chapters); ?>;
            
            // 清空现有选项
            chapterSelect.innerHTML = '<option value=""><?php echo t('all_chapters'); ?></option>';
            
            if (subjectId) {
                // 过滤属于选中科目的章节
                const filteredChapters = chapters.filter(chapter => chapter.subject_name === subjectId);
                
                filteredChapters.forEach(chapter => {
                    const option = document.createElement('option');
                    option.value = chapter.chapter_title;
                    option.textContent = chapter.chapter_title;
                    chapterSelect.appendChild(option);
                });
            }
        });
        
        // 全选/取消全选
        function toggleAllRecords() {
            const selectAll = document.getElementById('select_all');
            const selectAllHeader = document.getElementById('select_all_header');
            const checkboxes = document.querySelectorAll('.record-checkbox');
            
            const isChecked = selectAll.checked;
            selectAll.checked = isChecked;
            selectAllHeader.checked = isChecked;
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = isChecked;
            });
        }
        
        // 更新全选状态
        function updateSelectAllStatus() {
            const checkboxes = document.querySelectorAll('.record-checkbox');
            const selectAll = document.getElementById('select_all');
            const selectAllHeader = document.getElementById('select_all_header');
            
            const checkedCount = document.querySelectorAll('.record-checkbox:checked').length;
            const totalCount = checkboxes.length;
            
            if (checkedCount === 0) {
                selectAll.checked = false;
                selectAllHeader.checked = false;
            } else if (checkedCount === totalCount) {
                selectAll.checked = true;
                selectAllHeader.checked = true;
            } else {
                selectAll.checked = false;
                selectAllHeader.checked = false;
            }
        }
        
        // 导出选中的PDF
        function exportSelectedPDF() {
            const selectedCheckboxes = document.querySelectorAll('.record-checkbox:checked');
            
            if (selectedCheckboxes.length === 0) {
                // 使用更美观的提示
                showNotification('<?php echo t('please_select_records_to_export'); ?>', 'warning');
                return;
            }
            
            showLoading();
            
            const selectedIds = Array.from(selectedCheckboxes).map(cb => cb.value);
            
            let currentUrl = 'export_teaching_records_pdf_advanced.php';
            
            // 添加当前过滤参数
            const currentParams = new URLSearchParams(window.location.search);
            if (currentParams.toString()) {
                currentUrl += '?' + currentParams.toString();
            }
            
            // 添加选中的记录ID
            currentUrl += (currentParams.toString() ? '&' : '?') + 'selected_ids=' + selectedIds.join(',');
            
            // 创建隐藏的iframe来触发下载
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = currentUrl;
            document.body.appendChild(iframe);
            
            // 延迟隐藏加载状态
            setTimeout(() => {
                hideLoading();
                showNotification('导出已开始，请稍候...', 'success');
                document.body.removeChild(iframe);
            }, 2000);
        }
        
        // 通知系统
        function showNotification(message, type) {
            type = type || 'info';
            const notification = document.createElement('div');
            notification.className = 'notification notification-' + type;
            notification.innerHTML = '<div class="notification-content"><span>' +
                (type === 'success' ? '✅' : type === 'warning' ? '⚠️' : 'ℹ️') +
                '</span><span>' + message + '</span></div>';
            document.body.appendChild(notification);
            setTimeout(function() { notification.remove(); }, 3000);
        }
        
        // 原有的PDF导出函数（导出所有记录）
        function exportPDF() {
            let currentUrl = 'export_teaching_records_pdf_advanced.php';
            
            // 添加当前过滤参数
            const currentParams = new URLSearchParams(window.location.search);
            if (currentParams.toString()) {
                currentUrl += '?' + currentParams.toString();
            }
            
            // 在新窗口打开导出
            window.open(currentUrl, '_blank');
        }
    </script>

</div>

<?php include __DIR__ . '/footer.php'; ?>
