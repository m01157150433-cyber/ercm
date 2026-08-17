<?php
require_once __DIR__ . '/config.php';

// 检查关键PHP函数是否存在
if (!function_exists('trim')) {
    function trim($str) {
        return ltrim(rtrim($str));
    }
}

if (!function_exists('strlen')) {
    function strlen($str) {
        return mb_strlen($str);
    }
}

// 创建安全的empty检查函数
if (!function_exists('safe_empty')) {
    function safe_empty($var) {
        return $var == false;
    }
}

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

$message = '';
$error = '';

// 处理添加教学记录
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        // 调试输出
        error_log("DEBUG: POST data received: " . print_r($_POST, true));
        
        $class_id = (int)($_POST['class_id'] ?? 0);
        $subject_id = (int)($_POST['subject_id'] ?? 0);
        $textbook_name = trim($_POST['textbook_name'] ?? '');
        $chapter_id = (int)($_POST['chapter_id'] ?? 0);
        $topic = trim($_POST['topic'] ?? '');
        $teaching_date = $_POST['teaching_date'] ?? '';
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';
        $notes = trim($_POST['notes'] ?? '');
        // 使用当前用户信息作为发布者信息
        $publisher_name = $current_user['username'] ?? 'admin';
        $publisher_role = $current_user['role'] ?? 'admin';
        
        // 调试输出
        error_log("DEBUG: Processed data - topic: '$topic', class_id: $class_id, subject_id: $subject_id");
        error_log("DEBUG: Publisher info - name: '$publisher_name', role: '$publisher_role'");
        error_log("DEBUG: Current user info: " . print_r($current_user, true));
        
        // 改进的验证逻辑
        $topic_trimmed = trim($topic);
        if ($class_id && $subject_id && $textbook_name && $chapter_id && $topic_trimmed && $teaching_date && $start_time && $end_time) {
            // 使用处理后的topic值
            $topic = $topic_trimmed;
            // 验证时间逻辑
            if ($start_time >= $end_time) {
                $error = t('invalid_time_range');
            } else {
                // 计算周数（基于教学日期）
                $date_obj = new DateTime($teaching_date);
                $week_number = (int)$date_obj->format('W');
                

                
                // 尝试使用预处理语句
                $stmt = $mysqli->prepare('INSERT INTO teaching_records (class_id, subject_id, textbook_name, chapter_id, topic, teaching_date, start_time, end_time, week_number, notes, publisher_name, publisher_role) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                if ($stmt) {
                    // 确保参数类型正确 - 需要先转换为变量
                    $class_id_int = (int)$class_id;
                    $subject_id_int = (int)$subject_id;
                    $textbook_name_str = (string)$textbook_name;
                    $chapter_id_int = (int)$chapter_id;
                    $topic_str = (string)$topic;
                    $teaching_date_str = (string)$teaching_date;
                    $start_time_str = (string)$start_time;
                    $end_time_str = (string)$end_time;
                    $week_number_int = (int)$week_number;
                    $notes_str = (string)$notes;
                    $publisher_name_str = (string)$publisher_name;
                    $publisher_role_str = (string)$publisher_role;
                    
                    $stmt->bind_param('iississsisss', 
                        $class_id_int, 
                        $subject_id_int, 
                        $textbook_name_str, 
                        $chapter_id_int, 
                        $topic_str, 
                        $teaching_date_str, 
                        $start_time_str, 
                        $end_time_str, 
                        $week_number_int, 
                        $notes_str,
                        $publisher_name_str,
                        $publisher_role_str
                    );
                    
                    if ($stmt->execute()) {
                        $insert_id = $mysqli->insert_id;

                        
                        // 验证插入的数据
                        $verify_stmt = $mysqli->prepare("SELECT topic FROM teaching_records WHERE id = ?");
                        $verify_stmt->bind_param('i', $insert_id);
                        $verify_stmt->execute();
                        $verify_result = $verify_stmt->get_result();
                        $verify_row = $verify_result->fetch_assoc();
                        

                        
                        if ($verify_row['topic'] === '0') {
                            error_log("ERROR: Topic field became '0' after insert!");
                            // 如果预处理语句有问题，尝试直接SQL更新
                            $update_sql = "UPDATE teaching_records SET topic = '" . $mysqli->real_escape_string($topic) . "' WHERE id = $insert_id";
                            if ($mysqli->query($update_sql)) {
                                error_log("DEBUG: Fixed topic field using direct SQL update");
                                                                    $message = t('teaching_record_added_success');
                            } else {
                                error_log("ERROR: Failed to fix topic field: " . $mysqli->error);
                                $message = t('teaching_record_added_success') . ' (Topic field issue detected)';
                            }
                        } else {
                            $message = t('teaching_record_added_success');
                        }
                        
                        $verify_stmt->close();
                    } else {
                        $error = t('database_error') . $stmt->error;
                        error_log("ERROR: Prepared statement failed: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    error_log("ERROR: Failed to prepare statement: " . $mysqli->error);
                    
                    // 备用方案：使用直接SQL插入

                    $fallback_sql = "INSERT INTO teaching_records (class_id, subject_id, textbook_name, chapter_id, topic, teaching_date, start_time, end_time, week_number, notes, publisher_name, publisher_role) VALUES (" .
                        (int)$class_id . ", " .
                        (int)$subject_id . ", " .
                        "'" . $mysqli->real_escape_string($textbook_name) . "', " .
                        (int)$chapter_id . ", " .
                        "'" . $mysqli->real_escape_string($topic) . "', " .
                        "'" . $mysqli->real_escape_string($teaching_date) . "', " .
                        "'" . $mysqli->real_escape_string($start_time) . "', " .
                        "'" . $mysqli->real_escape_string($end_time) . "', " .
                        (int)$week_number . ", " .
                        "'" . $mysqli->real_escape_string($notes) . "', " .
                        "'" . $mysqli->real_escape_string($publisher_name) . "', " .
                        "'" . $mysqli->real_escape_string($publisher_role) . "')";
                    
                    if ($mysqli->query($fallback_sql)) {
                        $insert_id = $mysqli->insert_id;

                        
                        // 验证插入的数据
                        $verify_result = $mysqli->query("SELECT topic FROM teaching_records WHERE id = $insert_id");
                        if ($verify_result && $verify_result->num_rows > 0) {
                            $verify_row = $verify_result->fetch_assoc();

                            
                            if ($verify_row['topic'] === $topic) {
                                $message = t('teaching_record_added_success') . ' (Direct SQL)';
                            } else {
                                $message = t('teaching_record_added_success') . ' (Direct SQL, topic mismatch)';
                            }
                        } else {
                            $message = t('teaching_record_added_success') . ' (Direct SQL, verification failed)';
                        }
                    } else {
                        $error = t('database_error') . $mysqli->error;
                        error_log("ERROR: Direct SQL insert also failed: " . $mysqli->error);
                    }
                }
            }
        } else {
            $error = t('please_fill_required_fields');
        }
    }
    

}

// 获取所有班级
$classes = [];
$classes_stmt = $mysqli->prepare('SELECT id, class_name, form_type FROM classes ORDER BY form_type, class_name');
if ($classes_stmt) {
    $classes_stmt->execute();
    $result = $classes_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $classes[] = $row;
    }
    $classes_stmt->close();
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
$chapters_stmt = $mysqli->prepare('SELECT c.id, c.textbook_name, c.textbook_number, c.chapter_title, c.subject_id, s.subject_name 
                                  FROM chapters c 
                                  JOIN subjects s ON c.subject_id = s.id 
                                  ORDER BY s.subject_name, c.textbook_name, c.textbook_number');
if ($chapters_stmt) {
    $chapters_stmt->execute();
    $result = $chapters_stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $chapters[] = $row;
    }
    $chapters_stmt->close();
}

// 设置默认日期为今天
$default_date = date('Y-m-d');
$default_start_time = '08:00';
$default_end_time = '09:00';
$pageTitle = t('add_teaching_record');
include __DIR__ . '/header.php';
?>

<div class="page-container">
    <div class="page-header">
        <h1>➕ <?php echo t('add_teaching_record'); ?></h1>
        <p><?php echo t('add_manage_teaching_records'); ?></p>
    </div>

    <?php if ($message): ?>
        <div class="message success"><span class="message-content"><span>✅</span> <?php echo htmlspecialchars($message); ?></span></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="message error"><span class="message-content"><span>❌</span> <?php echo htmlspecialchars($error); ?></span></div>
    <?php endif; ?>

    <div class="publisher-chip">
        👤 <?php echo t('publisher'); ?>: <strong><?php echo htmlspecialchars($current_user['username'] ?? ''); ?></strong>
        <span class="role-badge role-<?php echo strtolower($current_user['role'] ?? 'teacher'); ?>" style="padding:4px 10px;font-size:0.7rem;">
            <?php echo t('role_' . strtolower($current_user['role'] ?? 'teacher')); ?>
        </span>
    </div>

    <div class="card">
        <div class="form-wizard-steps" aria-hidden="true">
            <div class="wizard-step"><span class="wizard-step-num">1</span> <?php echo t('class'); ?> & <?php echo t('subject'); ?></div>
            <div class="wizard-step"><span class="wizard-step-num">2</span> <?php echo t('chapter'); ?></div>
            <div class="wizard-step"><span class="wizard-step-num">3</span> <?php echo t('topic'); ?> & <?php echo t('time'); ?></div>
            <div class="wizard-step"><span class="wizard-step-num">4</span> <?php echo t('notes'); ?></div>
        </div>

        <h2><?php echo t('add_new_teaching_record'); ?></h2>
        <form method="post" action="" id="teachingRecordForm">
            <input type="hidden" name="action" value="add">

            <div class="form-section">
                <h3 class="form-section-title"><span>1</span> <?php echo t('class'); ?> & <?php echo t('subject'); ?></h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="label" for="class_id">🏫 <?php echo t('class'); ?></label>
                        <select class="select" id="class_id" name="class_id" required>
                            <option value=""><?php echo t('select_class'); ?></option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo $class['id']; ?>">
                                    <?php echo htmlspecialchars($class['class_name']); ?> (<?php echo htmlspecialchars($class['form_type']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="label" for="subject_id">📚 <?php echo t('subject'); ?></label>
                        <select class="select" id="subject_id" name="subject_id" required>
                            <option value=""><?php echo t('select_subject'); ?></option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?php echo $subject['id']; ?>"><?php echo htmlspecialchars($subject['subject_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><span>2</span> <?php echo t('textbook_name'); ?> & <?php echo t('chapter'); ?></h3>
                <div class="form-row">
                    <div class="form-group">
                        <label class="label" for="textbook_name">📖 <?php echo t('textbook_name'); ?></label>
                        <select class="select" id="textbook_name" name="textbook_name" required>
                            <option value=""><?php echo t('select_textbook'); ?></option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="label" for="chapter_id">📑 <?php echo t('chapter'); ?></label>
                        <select class="select" id="chapter_id" name="chapter_id" required>
                            <option value=""><?php echo t('select_chapter'); ?></option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><span>3</span> <?php echo t('topic'); ?> & <?php echo t('teaching_date'); ?></h3>
                <div class="form-group">
                    <label class="label" for="topic">🎯 <?php echo t('topic'); ?></label>
                    <input class="input" type="text" id="topic" name="topic"
                           placeholder="<?php echo t('enter_topic'); ?>" required>
                    <small class="form-help"><?php echo t('topic_help'); ?></small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="label" for="teaching_date">📅 <?php echo t('teaching_date'); ?></label>
                        <input class="input" type="date" id="teaching_date" name="teaching_date"
                               value="<?php echo $default_date; ?>" required>
                        <div class="week-display" id="weekDisplay">
                            <strong><?php echo t('week_of_month'); ?>:</strong> <span id="weekText">-</span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="label" for="start_time">⏰ <?php echo t('start_time'); ?></label>
                        <input class="input" type="time" id="start_time" name="start_time"
                               value="<?php echo $default_start_time; ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="label" for="end_time">⏰ <?php echo t('end_time'); ?></label>
                        <input class="input" type="time" id="end_time" name="end_time"
                               value="<?php echo $default_end_time; ?>" required>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3 class="form-section-title"><span>4</span> <?php echo t('notes'); ?></h3>
                <div class="form-group">
                    <label class="label" for="notes">📝 <?php echo t('notes'); ?> <span class="optional">(<?php echo t('optional'); ?>)</span></label>
                    <textarea class="textarea" id="notes" name="notes" rows="4"
                              placeholder="<?php echo t('enter_notes'); ?>"></textarea>
                </div>
            </div>

            <div class="form-submit-bar">
                <a href="teaching_records.php" class="quick-link">📊 <?php echo t('view_teaching_records'); ?></a>
                <button type="submit" class="btn btn-large">➕ <?php echo t('add_teaching_record'); ?></button>
            </div>
        </form>
    </div>
</div>



<script>
// 等待页面加载完成
document.addEventListener('DOMContentLoaded', function() {
    // 获取章节数据
    const chapters = <?php echo json_encode($chapters); ?>;
    
    // 简单的翻译函数
    function t(key) {
        const translations = {
            'week_1': '<?php echo t('week_1'); ?>',
            'week_2': '<?php echo t('week_2'); ?>',
            'week_3': '<?php echo t('week_3'); ?>',
            'week_4': '<?php echo t('week_4'); ?>',
            'week_5': '<?php echo t('week_5'); ?>'
        };
        return translations[key] || key;
    }
    
    // 动态加载教材名称选项
    const subjectSelect = document.getElementById('subject_id');
    if (subjectSelect) {
        subjectSelect.addEventListener('change', function() {
            const subjectId = this.value;
            const textbookSelect = document.getElementById('textbook_name');
            const chapterSelect = document.getElementById('chapter_id');
            
            // 清空现有选项
            textbookSelect.innerHTML = '<option value=""><?php echo t('select_textbook'); ?></option>';
            chapterSelect.innerHTML = '<option value=""><?php echo t('select_chapter'); ?></option>';
            
            if (subjectId) {
                // 过滤属于选中科目的章节
                const filteredChapters = chapters.filter(chapter => chapter.subject_id == subjectId);
                
                // 获取唯一的教材名称
                const uniqueTextbooks = [...new Set(filteredChapters.map(chapter => chapter.textbook_name))];
                
                // 填充教材名称选项
                uniqueTextbooks.forEach(textbook => {
                    const option = document.createElement('option');
                    option.value = textbook;
                    option.textContent = textbook;
                    textbookSelect.appendChild(option);
                });
                
            }
        });
    } else {
        // 科目选择框未找到
    }
    
    // 动态加载章节选项
    const textbookSelect = document.getElementById('textbook_name');
    if (textbookSelect) {
        textbookSelect.addEventListener('change', function() {
            const subjectId = document.getElementById('subject_id').value;
            const textbookName = this.value;
            const chapterSelect = document.getElementById('chapter_id');
            
            // 清空现有选项
            chapterSelect.innerHTML = '<option value=""><?php echo t('select_chapter'); ?></option>';
            
            if (subjectId && textbookName) {
                // 过滤属于选中科目和教材的章节
                const filteredChapters = chapters.filter(chapter => 
                    chapter.subject_id == subjectId && chapter.textbook_name === textbookName
                );
                
                filteredChapters.forEach(chapter => {
                    const option = document.createElement('option');
                    option.value = chapter.id;
                    option.textContent = chapter.chapter_title;
                    chapterSelect.appendChild(option);
                });
            }
        });
    } else {
        // 教材选择框未找到
    }
    
    // 时间验证
    const endTimeInput = document.getElementById('end_time');
    if (endTimeInput) {
        endTimeInput.addEventListener('change', function() {
            const startTime = document.getElementById('start_time').value;
            const endTime = this.value;
            
            if (startTime && endTime && startTime >= endTime) {
                alert('<?php echo addslashes(t('invalid_time_range')); ?>');
                this.value = '';
            }
        });
    }
    
    // 星期计算函数
    function calculateWeekOfMonth(dateString) {
        const date = new Date(dateString);
        const day = date.getDate();
        
        if (day >= 1 && day <= 7) return 1;
        if (day >= 8 && day <= 14) return 2;
        if (day >= 15 && day <= 21) return 3;
        if (day >= 22 && day <= 28) return 4;
        if (day >= 29 && day <= 31) return 5;
        
        return 0;
    }
    
    // 更新星期显示
    function updateWeekDisplay() {
        const dateInput = document.getElementById('teaching_date');
        const weekText = document.getElementById('weekText');
        
        if (dateInput.value) {
            const week = calculateWeekOfMonth(dateInput.value);
            if (week > 0) {
                weekText.textContent = t(`week_${week}`);
            } else {
                weekText.textContent = '-';
            }
        } else {
            weekText.textContent = '-';
        }
    }
    
    // 日期改变时更新星期显示
    const dateInput = document.getElementById('teaching_date');
    if (dateInput) {
        dateInput.addEventListener('change', updateWeekDisplay);
        // 页面加载时也更新一次
        updateWeekDisplay();
    }
    
});
</script>

<?php include __DIR__ . '/footer.php'; ?>
