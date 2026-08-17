<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

// 获取记录ID
$record_id = (int)($_GET['id'] ?? 0);
if ($record_id <= 0) {
    redirect('teaching_records.php');
}

// 获取Teaching Record详细信息
$teaching_record = null;
$stmt = $mysqli->prepare('
    SELECT tr.*, c.class_name, c.form_type, s.subject_name, ch.textbook_name, ch.textbook_number, ch.chapter_title 
    FROM teaching_records tr 
    JOIN classes c ON tr.class_id = c.id 
    JOIN subjects s ON tr.subject_id = s.id 
    JOIN chapters ch ON tr.chapter_id = ch.id 
    WHERE tr.id = ?
');

if ($stmt) {
    $stmt->bind_param('i', $record_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $teaching_record = $result->fetch_assoc();
    $stmt->close();
}

if (!$teaching_record) {
    redirect('teaching_records.php');
}


// 周数计算函数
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

$pageTitle = t('teaching_record_details');
include __DIR__ . '/header.php';
?>
<div class="page-container">
        <a href="teaching_records.php" class="back-button">
            ← <?php echo t('back_to_records'); ?>
        </a>
        
        <div class="page-header">
            <h1>📊 <?php echo t('teaching_record_details'); ?></h1>
            <p><?php echo t('view_complete_information'); ?></p>
        </div>
        
        <div class="details-container">
            <div class="details-grid">
                <!-- 基本信息 -->
                <div class="detail-section">
                    <h3>🏫 <?php echo t('basic_information'); ?></h3>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('ID'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['id']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('class'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['class_name'] . ' (' . $teaching_record['form_type'] . ')'); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('subject'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['subject_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('topic'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['topic'] ?? t('no_topic_available')); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('publisher_name'); ?></span>
                        <div class="publisher-info">
                            <div class="user-info-display">
                                <div class="user-icon">👤</div>
                                <div class="user-text">
                                    <span class="user-name"><?php echo htmlspecialchars($teaching_record['publisher_name'] ?? 'Unknown'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('publisher_role'); ?></span>
                        <div class="publisher-info">
                            <?php 
                            $publisher_role = $teaching_record['publisher_role'] ?? 'teacher';
                            ?>
                            <div class="role-badge role-<?php echo strtolower($publisher_role); ?>">
                                <div class="role-icon"><?php echo (strtolower($publisher_role) === 'admin' ? '👨‍💼' : '👨‍🏫'); ?></div>
                                <div class="role-text">
                                    <span class="role-title"><?php echo t('role_' . strtolower($publisher_role)); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 教材信息 -->
                <div class="detail-section">
                    <h3>📚 <?php echo t('textbook_information'); ?></h3>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('textbook_name'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['textbook_name']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('textbook_number'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['textbook_number']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('chapter'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['chapter_title']); ?></span>
                    </div>
                </div>
                
                <!-- 时间信息 -->
                <div class="detail-section">
                    <h3>⏰ <?php echo t('time_information'); ?></h3>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('teaching_date'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars($teaching_record['teaching_date']); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('start_time'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars(substr($teaching_record['start_time'], 0, 5)); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('end_time'); ?></span>
                        <span class="detail-value"><?php echo htmlspecialchars(substr($teaching_record['end_time'], 0, 5)); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label"><?php echo t('week'); ?></span>
                        <span class="detail-value">
                            <span class="week-badge">
                                <?php echo t('week_' . calculateWeekOfMonth($teaching_record['teaching_date'])); ?>
                            </span>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- 备注信息 -->
            <?php if (!empty($teaching_record['notes'])): ?>
                <div class="notes-section">
                    <h3>📝 <?php echo t('notes'); ?></h3>
                    <p class="notes-content"><?php echo nl2br(htmlspecialchars($teaching_record['notes'])); ?></p>
                </div>
            <?php else: ?>
                <div class="notes-section">
                    <h3>📝 <?php echo t('notes'); ?></h3>
                    <p class="no-notes"><?php echo t('no_notes_available'); ?></p>
                </div>
            <?php endif; ?>
            
            <!-- 操作按钮 -->
            <div class="actions-section">
                <div class="action-buttons">
                    <button type="button" class="btn-delete" onclick="deleteRecord(<?php echo $teaching_record['id']; ?>, '<?php echo htmlspecialchars(addslashes($teaching_record['chapter_title'])); ?>')">
                        🗑️ <?php echo t('delete_record'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- 删除确认模态框 -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">⚠️ <?php echo t('confirm_delete'); ?></h3>
                <button class="close" onclick="closeDeleteModal()">&times;</button>
            </div>
            <div class="modal-body">
                <p style="color: #e53e3e; font-weight: 500; margin-bottom: 20px;">
                    <?php echo t('delete_teaching_record_warning'); ?> "<span id="recordTopic"></span>"?
                </p>
                <form method="post" action="teaching_records.php">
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
        function deleteRecord(id, chapterTitle) {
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
    </script>
</div>
<?php include __DIR__ . '/footer.php'; ?>
