<?php
/**
 * Cookie使用协议页面
 */
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cookie使用协议 - 随机点人系统</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/custom.css">
</head>
<body class="light-mode">
    <div class="container">
        <div class="card fade-in-up mt-5">
            <h2 class="text-center mb-4">Cookie使用协议</h2>
            <div class="content">
                <p>版本更新时间：<?php echo date('Y年m月d日'); ?></p>
                <p>欢迎使用随机点人系统（以下简称"本系统"）。本系统使用Cookie技术为你提供更优质的服务，<b>使用本系统即表示你默认同意本Cookie使用协议</b>，若你不同意，请停止使用本系统。</p>

                <h4>一、Cookie的定义</h4>
                <p>Cookie是一种小型文本文件，当你访问本系统时，会存储在你的设备（电脑、手机等）上，用于记录你的设备信息和使用偏好。</p>

                <h4>二、本系统使用的Cookie类型及用途</h4>
                <p>1.  必要Cookie（不可禁用）</p>
                <p>   - 用途：用于维持用户登录状态、验证用户身份、保障系统核心功能正常运行。</p>
                <p>   - 示例：存储用户Session ID，确保你在登录后可以正常使用名单管理、随机点人等功能，关闭浏览器后该Cookie将失效。</p>

                <p>2.  偏好设置Cookie</p>
                <p>   - 用途：用于记录你的使用偏好，为你提供个性化服务。</p>
                <p>   - 示例：记录你选择的黑夜/白日模式，下次访问本系统时将自动加载你的偏好设置，该Cookie将长期存储在你的设备上，你可通过清除浏览器Cookie删除该数据。</p>

                <h4>三、Cookie的管理</h4>
                <p>1.  你可以通过浏览器的设置功能，查看、删除或禁用Cookie，具体操作方法可参考你所使用浏览器的帮助文档。</p>
                <p>2.  若你禁用必要Cookie，将无法正常登录和使用本系统的核心功能；若你禁用偏好设置Cookie，将无法保存你的使用偏好，但不影响核心功能的使用。</p>

                <h4>四、Cookie的保护</h4>
                <p>本系统使用的Cookie不包含你的敏感个人信息（如密码、完整邮箱地址等），我们采取了安全措施防止Cookie被窃取或篡改，但你仍需注意保护自己的设备安全，避免在公共设备上长时间登录本系统。</p>

                <h4>五、协议变更</h4>
                <p>我们可能会根据业务发展或法律法规变化更新本Cookie使用协议，更新后的协议将在本页面公示，继续使用本系统即表示你同意更新后的协议。</p>
            </div>
            <div class="mt-4">
                <a href="../index.php" class="btn">返回系统</a>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p>灼光工作室-玉米 © 版权所有</p>
    </footer>

    <script>
        if (localStorage.getItem('mode') === 'dark') {
            document.documentElement.classList.add('dark-mode');
            document.body.classList.add('dark-mode');
        }
    </script>
</body>
</html>
