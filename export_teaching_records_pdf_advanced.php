<?php
require_once __DIR__ . '/config.php';

// 检查用户是否已登录
if (!is_logged_in()) {
    redirect('login.php');
}

// 使用英文翻译
$export_lang = 'en';

// 加载英文翻译
$translations = load_language($export_lang);

// 本地翻译函数（避免与全局t函数冲突）
function get_translation($key) {
    global $translations;
    return $translations[$key] ?? $key;
}

// 尝试加载 TCPDF 库
$tcpdf_available = false;
$tcpdf_paths = [
    __DIR__ . '/vendor/tcpdf/tcpdf.php',
    __DIR__ . '/tcpdf/tcpdf.php',
    __DIR__ . '/../vendor/tcpdf/tcpdf.php'
];

foreach ($tcpdf_paths as $path) {
    if (file_exists($path)) {
        require_once $path;
        $tcpdf_available = true;
        break;
    }
}

// 获取过滤参数
$filter_class = $_GET['filter_class'] ?? '';
$filter_subject = $_GET['filter_subject'] ?? '';
$filter_chapter = $_GET['filter_chapter'] ?? '';
$filter_start_time = $_GET['filter_start_time'] ?? '';
$filter_end_time = $_GET['filter_end_time'] ?? '';
$filter_topic = $_GET['filter_topic'] ?? '';

// 获取选中的记录ID
$selected_ids = $_GET['selected_ids'] ?? '';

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

// 如果指定了选中的记录ID，添加ID过滤条件
if ($selected_ids) {
    $id_array = explode(',', $selected_ids);
    $placeholders = str_repeat('?,', count($id_array) - 1) . '?';
    
    if (!empty($where_conditions)) {
        $sql .= ' AND tr.id IN (' . $placeholders . ')';
    } else {
        $sql .= ' WHERE tr.id IN (' . $placeholders . ')';
    }
    
    // 添加ID参数
    foreach ($id_array as $id) {
        $params[] = (int)$id;
        $param_types .= 'i';
    }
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
    $filter_description = get_translation('filter_conditions') . ': ';
    $filters = [];
    if ($filter_class) $filters[] = get_translation('class') . ": $filter_class";
    if ($filter_subject) $filters[] = get_translation('subject') . ": $filter_subject";
    if ($filter_chapter) $filters[] = get_translation('chapter') . ": $filter_chapter";
    if ($filter_start_time) $filters[] = get_translation('start_time') . ": $filter_start_time";
    if ($filter_end_time) $filters[] = get_translation('end_time') . ": $filter_end_time";
    if ($filter_topic) $filters[] = get_translation('topic') . ": $filter_topic";
    $filter_description .= implode(', ', $filters);
}

if ($tcpdf_available) {
    // 使用 TCPDF 生成真正的 PDF
    try {
        // 创建新的 PDF 文档
        $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        
        // 设置文档信息
        $pdf->SetCreator(get_translation('app_name'));
        $pdf->SetAuthor(get_translation('app_name_short'));
        $pdf->SetTitle(get_translation('teaching_records_report'));
        $pdf->SetSubject(get_translation('teaching_records'));
        $pdf->SetKeywords(get_translation('teaching_records') . ', ' . get_translation('reports') . ', PDF');
        
        // 设置默认字体
        $pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        
        // 设置边距
        $pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
        $pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
        $pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
        
        // 设置自动分页
        $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
        
        // 设置图片比例
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        
        // 添加页面
        $pdf->AddPage();
        
        // 设置字体
        $pdf->SetFont('cid0cs', '', 12);
        
        // 添加标题
        $pdf->SetFont('cid0cs', 'B', 20);
        $pdf->Cell(0, 15, '📊 ' . get_translation('teaching_records_report'), 0, 1, 'C');
        $pdf->Ln(5);
        
        // 添加基本信息
        $pdf->SetFont('cid0cs', '', 10);
        $pdf->Cell(0, 8, get_translation('generated_at') . ': ' . date('Y-m-d H:i:s'), 0, 1, 'L');
        if (count($teaching_records) > 0) {
            $pdf->Cell(0, 8, get_translation('report_period') . ': ' . $teaching_records[count($teaching_records)-1]['teaching_date'] . ' ' . get_translation('to') . ' ' . $teaching_records[0]['teaching_date'], 0, 1, 'L');
        }
        $pdf->Ln(5);
        
        // 添加过滤条件
        if ($filter_description) {
            $pdf->SetFillColor(245, 245, 245);
            $pdf->Cell(0, 10, $filter_description, 0, 1, 'L', true);
            $pdf->Ln(5);
        }
        
        // 添加统计信息
        $pdf->SetFillColor(232, 244, 253);
        $pdf->Cell(0, 10, get_translation('total_records') . ': ' . count($teaching_records), 0, 1, 'C', true);
        $pdf->Ln(5);
        
        if (count($teaching_records) > 0) {
            // 创建表格
            $pdf->SetFont('cid0cs', 'B', 9);
            
            // 表头
            $header = ['ID', get_translation('class'), get_translation('subject'), get_translation('textbook_name'), get_translation('textbook_number'), get_translation('chapter_title'), get_translation('topic'), get_translation('publisher_name'), get_translation('publisher_role'), get_translation('teaching_date'), get_translation('start_time'), get_translation('end_time'), get_translation('week'), get_translation('notes')];
            $widths = [12, 30, 20, 25, 20, 35, 25, 20, 15, 20, 15, 15, 12, 25];
            
            // 绘制表头
            $pdf->SetFillColor(74, 144, 226);
            $pdf->SetTextColor(255, 255, 255);
            for ($i = 0; $i < count($header); $i++) {
                $pdf->Cell($widths[$i], 8, $header[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();
            
            // 绘制数据行
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('cid0cs', '', 8);
            
            foreach ($teaching_records as $record) {
                $week = calculateWeekOfMonth($record['teaching_date']);
                $week_display = $week > 0 ? get_translation('week_' . $week) : "-";
                
                $pdf->Cell($widths[0], 8, $record['id'], 1, 0, 'C');
                $pdf->Cell($widths[1], 8, $record['class_name'] . ' (' . $record['form_type'] . ')', 1, 0, 'C');
                $pdf->Cell($widths[2], 8, $record['subject_name'], 1, 0, 'C');
                $pdf->Cell($widths[3], 8, $record['textbook_name'], 1, 0, 'C');
                $pdf->Cell($widths[4], 8, $record['textbook_number'], 1, 0, 'C');
                $pdf->Cell($widths[5], 8, $record['chapter_title'], 1, 0, 'C');
                $pdf->Cell($widths[6], 8, $record['topic'] ?? '-', 1, 0, 'C');
                $pdf->Cell($widths[7], 8, $record['publisher_name'] ?? 'Unknown', 1, 0, 'C');
                $pdf->Cell($widths[8], 8, $record['publisher_role'] ?? 'teacher', 1, 0, 'C');
                $pdf->Cell($widths[9], 8, $record['teaching_date'], 1, 0, 'C');
                $pdf->Cell($widths[10], 8, substr($record['start_time'], 0, 5), 1, 0, 'C');
                $pdf->Cell($widths[11], 8, substr($record['end_time'], 0, 5), 1, 0, 'C');
                $pdf->Cell($widths[12], 8, $week_display, 1, 0, 'C');
                $pdf->Cell($widths[13], 8, $record['notes'] ?? '-', 1, 0, 'C');
                $pdf->Ln();
            }
        } else {
            $pdf->Cell(0, 20, '暂无教学记录数据', 0, 1, 'C');
        }
        
        // 添加页脚
        $pdf->Ln(10);
        $pdf->SetFont('cid0cs', '', 9);
        $pdf->Cell(0, 8, get_translation('report_generated_by_system'), 0, 1, 'C');
        $pdf->Cell(0, 8, '© ' . date('Y') . ' ' . get_translation('app_name_short') . ' · ' . get_translation('teaching_management_system'), 0, 1, 'C');
        
        // 输出 PDF
        $pdf->Output('teaching_records_' . date('Y-m-d_H-i-s') . '.pdf', 'D');
        
    } catch (Exception $e) {
        // 如果 TCPDF 失败，回退到 HTML 输出
        $tcpdf_available = false;
    }
}

if (!$tcpdf_available) {
    // 回退到 HTML 输出（可以通过浏览器打印为 PDF）
    $filename = 'teaching_records_' . date('Y-m-d_H-i-s') . '.html';
    
    header('Content-Type: text/html; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
            echo '<!DOCTYPE html>
    <html lang="' . $export_lang . '">
    <head>
        <meta charset="UTF-8">
        <title>' . get_translation('teaching_records_report') . '</title>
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
            @media print {
                body { margin: 0; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="no-print" style="text-align: center; margin: 20px; padding: 20px; background: #f0f0f0; border-radius: 10px;">
            <h3>📄 ' . get_translation('pdf_export_instructions') . '</h3>
            <p>' . get_translation('current_using_html_format') . '</p>
            <p>' . get_translation('to_get_real_pdf_install_tcpdf') . '</p>
            <button onclick="window.print()">🖨️ ' . get_translation('print_to_pdf') . '</button>
        </div>
        
        <div class="header">
            <h1>📊 ' . get_translation('teaching_records_report') . '</h1>
            <p>' . get_translation('generated_at') . ': ' . date('Y-m-d H:i:s') . '</p>
            <p>' . get_translation('report_period') . ': ' . (count($teaching_records) > 0 ? $teaching_records[count($teaching_records)-1]['teaching_date'] . ' ' . get_translation('to') . ' ' . $teaching_records[0]['teaching_date'] : get_translation('no_data')) . '</p>
        </div>';

    if ($filter_description) {
        echo '<div class="filters">' . $filter_description . '</div>';
    }

    echo '<div class="summary">
        <p>' . get_translation('total_records') . ': <span class="count">' . count($teaching_records) . '</span></p>
    </div>';

    if (count($teaching_records) > 0) {
        echo '<table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>' . get_translation('class') . '</th>
                    <th>' . get_translation('subject') . '</th>
                    <th>' . get_translation('textbook_name') . '</th>
                    <th>' . get_translation('textbook_number') . '</th>
                    <th>' . get_translation('chapter_title') . '</th>
                    <th>' . get_translation('topic') . '</th>
                    <th>' . get_translation('teaching_date') . '</th>
                    <th>' . get_translation('start_time') . '</th>
                    <th>' . get_translation('end_time') . '</th>
                    <th>' . get_translation('week') . '</th>
                    <th>' . get_translation('notes') . '</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($teaching_records as $record) {
            $week = calculateWeekOfMonth($record['teaching_date']);
            $week_display = $week > 0 ? get_translation('week_' . $week) : "-";
            
            echo '<tr>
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

        echo '</tbody></table>';
    } else {
        echo '<p style="text-align: center; color: #666; font-style: italic;">' . get_translation('no_teaching_records_found') . '</p>';
    }

    echo '<div class="footer">
        <p>' . get_translation('report_generated_by_system') . '</p>
        <p>© ' . date('Y') . ' ' . get_translation('app_name_short') . ' · ' . get_translation('teaching_management_system') . '</p>
    </div>
</body>
</html>';
}

$mysqli->close();
?>
