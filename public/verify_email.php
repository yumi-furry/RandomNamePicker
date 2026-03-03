<?php
/**
 * 邮箱验证页面
 */
session_start();

$msg = '';
$isVerified = false;

if (isset($_GET['email']) && isset($_GET['code'])) {
    $email = trim($_GET['email']);
    $verifyCode = trim($_GET['code']);
    
    if (!empty($email) && !empty($verifyCode)) {
        require_once '../core/user_operate.php';
        $result = UserOperate::verifyEmail($email, $verifyCode);
        $msg = $result['msg'];
        $isVerified = $result['status'];
    } else {
        $msg = '验证链接无效';
    }
} else {
    $msg = '验证链接无效';
}
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>邮箱验证 - 随机点人系统</title>
    <!-- 在线CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- 自定义样式 -->
    <link rel="stylesheet" href="assets/custom.css">
</head>
<body class="light-mode">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card fade-in-up">
                    <h2 class="text-center mb-4">邮箱验证</h2>
                    <div class="alert alert-<?php echo $isVerified ? 'success' : 'danger'; ?> text-center">
                        <?php echo htmlspecialchars($msg); ?>
                    </div>
                    <?php if ($isVerified): ?>
                        <div class="text-center mt-4">
                            <a href="login.php" class="btn">前往登录</a>
                        </div>
                    <?php else: ?>
                        <div class="text-center mt-4">
                            <a href="register.php" class="btn">重新注册</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 页脚 -->
    <footer class="footer">
        <p>灼光工作室-玉米 © 版权所有</p>
        <p>
            <a href="../pages/privacy_policy.php">隐私声明</a> | 
            <a href="../pages/cookie_policy.php">Cookie使用协议</a>
        </p>
    </footer>

    <!-- 模式切换脚本 -->
    <script>
        // 初始化模式
        if (localStorage.getItem('mode') === 'dark') {
            document.documentElement.classList.add('dark-mode');
            document.body.classList.add('dark-mode');
        } else {
            document.documentElement.classList.add('light-mode');
            document.body.classList.add('light-mode');
        }

        // 添加模式切换按钮
        const switchBtn = document.createElement('button');
        switchBtn.className = 'btn mode-switch';
        switchBtn.innerText = localStorage.getItem('mode') === 'dark' ? '切换白日模式' : '切换黑夜模式';
        switchBtn.onclick = function() {
            const isDark = document.body.classList.contains('dark-mode');
            if (isDark) {
                document.body.classList.remove('dark-mode');
                document.documentElement.classList.remove('dark-mode');
                localStorage.setItem('mode', 'light');
                this.innerText = '切换黑夜模式';
            } else {
                document.body.classList.add('dark-mode');
                document.documentElement.classList.add('dark-mode');
                localStorage.setItem('mode', 'dark');
                this.innerText = '切换白日模式';
            }
        };
        document.body.appendChild(switchBtn);
    </script>
</body>
</html>