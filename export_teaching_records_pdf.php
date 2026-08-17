<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

$export_lang = $_SESSION['lang'] ?? $_SESSION['current_lang'] ?? 'en';
$translations = load_language($export_lang);
function get_translation($key) {
    global $translations;
    return $translations[$key] ?? $key;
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

// 构建SQL查询
        $sql = 'SELECT tr.*, c.class_name, c.form_type, s.subject_name, ch.textbook_name, ch.textbook_number, ch.chapter_title, tr.topic 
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

// 生成过滤条件描述
$filter_description = '';
if ($filter_class || $filter_subject || $filter_chapter || $filter_start_time || $filter_end_time || $filter_topic) {
    $filter_description = '过滤条件: ';
    $filters = [];
    if ($filter_class) $filters[] = "班级: $filter_class";
    if ($filter_subject) $filters[] = "科目: $filter_subject";
    if ($filter_chapter) $filters[] = "章节: $filter_chapter";
    if ($filter_start_time) $filters[] = "开始时间: $filter_start_time";
    if ($filter_end_time) $filters[] = "结束时间: $filter_end_time";
    if ($filter_topic) $filters[] = "主题: $filter_topic";
    $filter_description .= implode(', ', $filters);
}

// 设置PDF文件名
$filename = 'teaching_records_' . date('Y-m-d_H-i-s') . '.pdf';

// 设置HTTP头
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// 创建PDF内容
$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>教学记录报告</title>
    <style>
        body { font-family: "Microsoft YaHei", Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
        .header h1 { color: #333; margin: 0; font-size: 24px; }
        .header p { color: #666; margin: 5px 0; }
        .filters { background: #f5f5f5; padding: 10px; margin: 10px 0; border-radius: 5px; }
        .summary { background: #e8f4fd; padding: 10px; margin: 10px 0; border-radius: 5px; text-align: center; }
        .summary .count { font-size: 18px; font-weight: bold; color: #0066cc; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th { background: #4a90e2; color: white; padding: 8px; text-align: center; font-size: 11px; }
        td { padding: 6px; border: 1px solid #ddd; font-size: 10px; text-align: center; }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:nth-child(odd) { background: white; }
        .footer { text-align: center; margin-top: 20px; color: #666; font-size: 10px; }
        .week-badge { background: #ff6b9d; color: white; padding: 2px 6px; border-radius: 10px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 教学记录报告</h1>
        <p>生成时间: ' . date('Y-m-d H:i:s') . '</p>
        <p>报告期间: ' . (count($teaching_records) > 0 ? $teaching_records[count($teaching_records)-1]['teaching_date'] . ' 至 ' . $teaching_records[0]['teaching_date'] : '无数据') . '</p>
    </div>';

if ($filter_description) {
    $html .= '<div class="filters">' . $filter_description . '</div>';
}

$html .= '
    <div class="summary">
        <p>总记录数: <span class="count">' . count($teaching_records) . '</span></p>
    </div>';

if (count($teaching_records) > 0) {
    $html .= '
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>班级</th>
                <th>科目</th>
                <th>教材名称</th>
                <th>教材编号</th>
                <th>章节标题</th>
                <th>教学主题</th>
                <th>教学日期</th>
                <th>开始时间</th>
                <th>结束时间</th>
                <th>周数</th>
                <th>备注</th>
            </tr>
        </thead>
        <tbody>';

    foreach ($teaching_records as $record) {
        $week = calculateWeekOfMonth($record['teaching_date']);
        $week_display = $week > 0 ? "第{$week}周" : "-";
        
        $html .= '
            <tr>
                <td>' . htmlspecialchars($record['id']) . '</td>
                <td>' . htmlspecialchars($record['class_name'] . ' (' . $record['form_type'] . ')') . '</td>
                <td>' . htmlspecialchars($record['subject_name']) . '</td>
                <td>' . htmlspecialchars($record['textbook_name']) . '</td>
                <td>' . htmlspecialchars($record['textbook_number']) . '</td>
                <td>' . htmlspecialchars($record['chapter_title']) . '</td>
                <td>' . htmlspecialchars($record['topic'] ?? '-') . '</td>
                <td>' . htmlspecialchars($record['teaching_date']) . '</td>
                <td>' . htmlspecialchars(substr($record['start_time'], 0, 5)) . '</td>
                <td>' . htmlspecialchars(substr($record['end_time'], 0, 5)) . '</td>
                <td><span class="week-badge">' . $week_display . '</span></td>
                <td>' . htmlspecialchars($record['notes'] ?? '-') . '</td>
            </tr>';
    }

    $html .= '
        </tbody>
    </table>';
} else {
    $html .= '<p style="text-align: center; color: #666; font-style: italic;">暂无教学记录数据</p>';
}

$html .= '
    <div class="footer">
        <p>' . htmlspecialchars(get_translation('report_generated_by_system')) . '</p>
        <p>© ' . date('Y') . ' ' . htmlspecialchars(get_translation('app_name_short')) . ' · ' . htmlspecialchars(get_translation('teaching_management_system')) . '</p>
    </div>
</body>
</html>';

// 输出HTML内容（可以后续集成TCPDF等PDF库）
echo $html;

$mysqli->close();
?>
