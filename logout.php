<?php
// 启动会话
session_start();

// 记录退出日志（可选）
if (isset($_SESSION['username']) && isset($_SESSION['user_id'])) {
    // 这里可以添加退出日志记录到数据库
    // 例如：记录用户退出时间
}

// 清除所有会话变量
$_SESSION = array();

// 如果使用了会话cookie，删除它
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// 销毁会话
session_destroy();

// 重定向到登录页面
header("Location: login.php");
exit();
?>
