<?php
/**
 * 用户注册页面
 */
session_start();

// 检查是否已登录
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    header("Location: index.php");
    exit;
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    require_once '../core/user_operate.php';
    
    // 验证CSRF令牌
    if (!UserOperate::verifyCsrfToken()) {
        $msg = '非法请求，请刷新页面重试';
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);
        $confirmPwd = trim($_POST['confirm_pwd']);

        // 表单验证
        if (empty($username) || empty($email) || empty($password) || empty($confirmPwd)) {
            $msg = '请填写完整注册信息';
        } elseif (strlen($username) < 4 || strlen($username) > 50) {
            $msg = '用户名长度需在4-50位之间';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = '邮箱格式不正确';
        } elseif (strlen($password) < 6) {
            $msg = '密码长度不能少于6位';
        } elseif ($password != $confirmPwd) {
            $msg = '两次输入密码不一致';
        } else {
            $result = UserOperate::register($username, $email, $password);
            $msg = $result['msg'];
        }
    }
}

// 获取CSRF令牌
require_once '../core/user_operate.php';
$csrfToken = UserOperate::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>随机点人系统 - 注册</title>
    <!-- 在线CSS（Bootstrap简化样式） -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- 自定义样式 -->
    <link rel="stylesheet" href="assets/custom.css">
</head>
<body class="light-mode">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card fade-in-up">
                    <h2 class="text-center mb-4">用户注册</h2>
                    <?php if (isset($msg)): ?>
                        <div class="alert alert-<?php echo strpos($msg, '成功') !== false ? 'success' : 'danger'; ?> text-center">
                            <?php echo htmlspecialchars($msg); ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="">
                        <!-- CSRF令牌 -->
                        <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                        
                        <div class="form-group">
                            <label class="form-label" for="username">用户名</label>
                            <input type="text" class="form-input" id="username" name="username" 
                                   value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" 
                                   placeholder="请输入用户名" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">注册邮箱</label>
                            <input type="email" class="form-input" id="email" name="email" 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                                   placeholder="请输入用于验证的邮箱" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password">设置密码</label>
                            <input type="password" class="form-input" id="password" name="password" 
                                   placeholder="请输入密码（不少于6位）" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="confirm_pwd">确认密码</label>
                            <input type="password" class="form-input" id="confirm_pwd" name="confirm_pwd" 
                                   placeholder="请再次输入密码" required>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn">提交注册</button>
                            <a href="login.php" class="btn btn-secondary">返回登录</a>
                        </div>
                    </form>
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