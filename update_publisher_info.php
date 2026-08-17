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

// 更新所有没有发布者信息的记录
$update_sql = "UPDATE teaching_records 
               SET publisher_name = ?, publisher_role = ? 
               WHERE (publisher_name = '' OR publisher_name IS NULL) 
               AND (publisher_role = '' OR publisher_role IS NULL)";

$stmt = $mysqli->prepare($update_sql);
if ($stmt) {
    $publisher_name = $current_user['username'] ?? 'admin';
    $publisher_role = $current_user['role'] ?? 'admin';
    
    $stmt->bind_param('ss', $publisher_name, $publisher_role);
    
    if ($stmt->execute()) {
        $affected_rows = $stmt->affected_rows;
        echo "成功更新了 $affected_rows 条记录的发布者信息。<br>";
        echo "发布者姓名: $publisher_name<br>";
        echo "发布者角色: $publisher_role<br>";
    } else {
        echo "更新失败: " . $stmt->error;
    }
    
    $stmt->close();
} else {
    echo "准备语句失败: " . $mysqli->error;
}

$mysqli->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>更新发布者信息</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>
    <h2>更新发布者信息完成</h2>
    <p><a href="teaching_records.php">返回教学记录页面</a></p>
</body>
</html>
