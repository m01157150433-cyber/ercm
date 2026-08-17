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

echo "<h2>更新现有教学记录的发布者信息</h2>";

// 首先查看现有记录的情况
$check_sql = "SELECT id, publisher_name, publisher_role FROM teaching_records ORDER BY id";
$result = $mysqli->query($check_sql);

if ($result) {
    echo "<h3>现有记录情况：</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Publisher Name</th><th>Publisher Role</th></tr>";
    
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['publisher_name'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['publisher_role'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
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
        echo "<h3>更新结果：</h3>";
        echo "<p style='color: green;'>成功更新了 $affected_rows 条记录的发布者信息。</p>";
        echo "<p>发布者姓名: <strong>$publisher_name</strong></p>";
        echo "<p>发布者角色: <strong>$publisher_role</strong></p>";
    } else {
        echo "<p style='color: red;'>更新失败: " . $stmt->error . "</p>";
    }
    
    $stmt->close();
} else {
    echo "<p style='color: red;'>准备语句失败: " . $mysqli->error . "</p>";
}

// 再次查看更新后的情况
$check_sql2 = "SELECT id, publisher_name, publisher_role FROM teaching_records ORDER BY id";
$result2 = $mysqli->query($check_sql2);

if ($result2) {
    echo "<h3>更新后的记录情况：</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Publisher Name</th><th>Publisher Role</th></tr>";
    
    while ($row = $result2->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($row['id']) . "</td>";
        echo "<td>" . htmlspecialchars($row['publisher_name'] ?? 'NULL') . "</td>";
        echo "<td>" . htmlspecialchars($row['publisher_role'] ?? 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

$mysqli->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>更新发布者信息</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { margin: 20px 0; }
        th, td { padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <p><a href="teaching_records.php">返回教学记录页面</a></p>
    <p><a href="reports.php">返回添加记录页面</a></p>
</body>
</html>
