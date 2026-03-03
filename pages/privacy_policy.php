<?php
/**
 * 隐私声明页面
 */
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>隐私声明 - 随机点人系统</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/custom.css">
</head>
<body class="light-mode">
    <div class="container">
        <div class="card fade-in-up mt-5">
            <h2 class="text-center mb-4">隐私声明</h2>
            <div class="content">
                <p>版本更新时间：<?php echo date('Y年m月d日'); ?></p>
                <p>灼光工作室-玉米（以下简称"我们"）非常重视用户隐私保护，为了你更好地使用随机点人系统（以下简称"本系统"），我们特此制定本隐私声明，说明我们如何收集、使用、存储和保护你的个人信息。</p>

                <h4>一、个人信息收集</h4>
                <p>1.  注册时，你需要提供用户名、电子邮箱，并设置登录密码，我们将加密存储你的密码，不会以明文形式保存。</p>
                <p>2.  使用本系统时，我们会收集你创建或导入的名单数据，该数据仅用于为你提供点人服务，不会用于其他用途。</p>
                <p>3.  系统会自动记录你的登录时间、操作日志（仅用于故障排查和系统优化，不包含敏感信息）。</p>

                <h4>二、个人信息使用</h4>
                <p>1.  用于完成用户注册、邮箱验证、登录验证，保障你正常使用本系统的核心功能。</p>
                <p>2.  用于存储你的名单数据，为你提供随机点人、名单管理等服务。</p>
                <p>3.  用于系统安全防护，防止恶意攻击、非法登录等行为，保障你的账户安全。</p>

                <h4>三、个人信息存储与保护</h4>
                <p>1.  你的个人信息和名单数据存储在本系统的MySQL数据库中，我们采用了数据加密、访问权限控制等安全措施，防止数据泄露、丢失或被篡改。</p>
                <p>2.  我们不会将你的个人信息和名单数据出售、出租或转让给任何第三方，除非获得你的明确授权或符合相关法律法规要求。</p>
                <p>3.  数据库定期进行备份，保障数据的可恢复性，但你仍需自行备份重要的名单数据。</p>

                <h4>四、用户权利</h4>
                <p>1.  你有权查看、修改自己的账户信息（除用户名和邮箱外）。</p>
                <p>2.  你有权创建、修改、删除自己的名单数据。</p>
                <p>3.  若你需要注销账户，可联系我们，我们将在核实身份后删除你的相关个人信息和名单数据。</p>

                <h4>五、声明变更</h4>
                <p>我们可能会根据业务发展或法律法规变化更新本隐私声明，更新后的声明将在本页面公示，继续使用本系统即表示你同意更新后的隐私声明。</p>

                <h4>六、联系方式</h4>
                <p>若你对本隐私声明有任何疑问，可通过注册邮箱联系我们。</p>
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
