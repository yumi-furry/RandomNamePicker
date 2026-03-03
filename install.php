<?php
/**
 * 系统安装页面
 * 用于配置数据库连接和初始化
 */

// 安装状态
$installStatus = [
    'step' => 1,
    'error' => '',
    'success' => ''
];

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 步骤1：数据库配置
    if (isset($_POST['step1'])) {
        $dbHost = trim($_POST['db_host']);
        $dbUser = trim($_POST['db_user']);
        $dbPass = trim($_POST['db_pass']);
        $dbName = trim($_POST['db_name']);
        $dbCharset = trim($_POST['db_charset']);
        
        // 验证必填项
        if (empty($dbHost) || empty($dbUser) || empty($dbName)) {
            $installStatus['error'] = '请填写完整的数据库配置信息';
        } else {
            // 测试数据库连接
            try {
                $dsn = "mysql:host={$dbHost};charset={$dbCharset}";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ];
                $pdo = new PDO($dsn, $dbUser, $dbPass, $options);
                
                // 测试权限：检查是否有创建数据库的权限
                $pdo->exec("SHOW DATABASES");
                
                // 创建数据库（如果不存在）
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` DEFAULT CHARACTER SET {$dbCharset} COLLATE {$dbCharset}_unicode_ci");
                
                // 测试数据库选择
                $pdo->exec("USE `{$dbName}`");
                
                // 保存配置 - 添加安全头部
                $configContent = <<<CONFIG
<?php
/**
 * 数据库配置文件
 * 自动生成，请勿手动修改
 */
// 防止直接访问
if (!defined('IN_INSTALL') && basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    die('Access denied.');
}

define('DB_HOST', '{$dbHost}');
define('DB_USER', '{$dbUser}');
define('DB_PASS', '{$dbPass}');
define('DB_NAME', '{$dbName}');
define('DB_CHARSET', '{$dbCharset}');
?>
CONFIG;
                
                // 确保配置目录存在且可写
                if (!is_dir('config')) {
                    mkdir('config', 0755, true);
                }
                
                // 保存配置文件，设置安全权限
                file_put_contents('config/db_config.php', $configContent);
                chmod('config/db_config.php', 0600); // 仅所有者可读写
                
                $installStatus['step'] = 2;
                $installStatus['success'] = '数据库连接成功，已保存配置';
            } catch (PDOException $e) {
                $installStatus['error'] = '数据库连接失败：' . $e->getMessage();
                error_log('Install DB Error: ' . $e->getMessage());
            }
        }
    }
    
    // 步骤2：初始化数据库
    if (isset($_POST['step2'])) {
        // 定义安装常量，允许访问配置文件
        define('IN_INSTALL', true);
        
        try {
            require_once 'config/db_config.php';
            
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // 读取并执行SQL脚本
            if (!file_exists('database.sql')) {
                throw new Exception('数据库初始化脚本不存在');
            }
            
            $sql = file_get_contents('database.sql');
            if (empty($sql)) {
                throw new Exception('数据库初始化脚本为空');
            }
            
            // 分割SQL语句并执行
            $sqlStatements = preg_split('/;\s*$/m', $sql, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($sqlStatements as $statement) {
                $pdo->exec(trim($statement));
            }
            
            // 创建SMTP配置文件 - 添加安全头部
            $smtpConfigContent = <<<SMTP
<?php
/**
 * SMTP邮箱配置文件
 * 推荐使用QQ邮箱/163邮箱（需开启SMTP服务，获取授权码）
 */
// 防止直接访问
if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    die('Access denied.');
}

define('SMTP_HOST', 'smtp.qq.com'); // SMTP服务器地址
define('SMTP_PORT', 465);           // SMTP端口（QQ邮箱465，163邮箱25/465）
define('SMTP_USER', 'your_email@qq.com'); // 发件人邮箱
define('SMTP_PASS', 'your_smtp_auth_code'); // SMTP授权码（非登录密码）
define('SMTP_FROM', 'your_email@qq.com'); // 发件人邮箱（与SMTP_USER一致）
define('SMTP_FROM_NAME', '随机点人系统'); // 发件人名称
define('SMTP_CHARSET', 'utf-8');    // 邮件编码
define('SMTP_SECURE', 'ssl');       // 加密方式（ssl/tls，QQ邮箱用ssl）
?>
SMTP;
            
            file_put_contents('config/smtp_config.php', $smtpConfigContent);
            chmod('config/smtp_config.php', 0600); // 仅所有者可读写
            
            $installStatus['step'] = 3;
            $installStatus['success'] = '数据库初始化成功，系统安装完成';
        } catch (Exception $e) {
            $installStatus['error'] = '数据库初始化失败：' . $e->getMessage();
            error_log('Install DB Init Error: ' . $e->getMessage());
        }
    }
    
    // 步骤3：完成安装
    if (isset($_POST['step3'])) {
        // 创建安装锁文件，防止重复安装
        $lockContent = <<<LOCK
<?php
/**
 * 安装锁文件
 * 防止重复安装
 */
return [
    'installed_at' => '".date('Y-m-d H:i:s')."',
    'version' => '1.0.0'
];
LOCK;
        
        file_put_contents('install.lock', $lockContent);
        chmod('install.lock', 0600);
        
        // 清理可能的临时文件或数据
        session_destroy();
        
        header('Location: index.php');
        exit;
    }
}

// 检查是否已安装
if (file_exists('install.lock')) {
    header('Location: index.php');
    exit;
}

// 确保配置目录存在
if (!is_dir('config')) {
    mkdir('config', 0755, true);
}
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>随机点人系统 - 安装</title>
    <!-- 在线CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- 自定义样式 -->
    <style>
        /* 全局样式 */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Microsoft YaHei", sans-serif;
            min-height: 100vh;
            background: linear-gradient(120deg,#89f7fe 0%, #66a6ff 100%);
            color: #333;
        }
        
        /* 容器样式 */
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* 卡片样式 */
        .card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
            padding: 40px;
            margin-top: 50px;
        }
        
        /* 标题样式 */
        h1 {
            text-align: center;
            color: #66a6ff;
            margin-bottom: 30px;
        }
        
        h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        /* 进度条样式 */
        .progress {
            height: 8px;
            margin-bottom: 30px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .progress-bar {
            height: 100%;
            background: linear-gradient(120deg,#89f7fe 0%, #66a6ff 100%);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        /* 表单样式 */
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        
        .form-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #66a6ff;
            box-shadow: 0 0 8px rgba(102, 166, 255, 0.5);
        }
        
        /* 按钮样式 */
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            background: linear-gradient(120deg,#89f7fe 0%, #66a6ff 100%);
            color: #fff;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 166, 255, 0.4);
        }
        
        /* 消息样式 */
        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        
        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        /* 完成页面样式 */
        .success-page {
            text-align: center;
            padding: 50px 0;
        }
        
        .success-icon {
            font-size: 60px;
            color: #66a6ff;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>随机点人系统 - 安装向导</h1>
            
            <!-- 进度条 -->
            <div class="progress">
                <div class="progress-bar" style="width: <?php echo $installStatus['step'] * 33.33; ?>%"></div>
            </div>
            
            <!-- 消息提示 -->
            <?php if ($installStatus['error']): ?>
                <div class="message error"><?php echo $installStatus['error']; ?></div>
            <?php endif; ?>
            
            <?php if ($installStatus['success']): ?>
                <div class="message success"><?php echo $installStatus['success']; ?></div>
            <?php endif; ?>
            
            <!-- 步骤1：数据库配置 -->
            <?php if ($installStatus['step'] == 1): ?>
                <h2>步骤1：数据库配置</h2>
                <form method="post" action="">
                    <input type="hidden" name="step1" value="1">
                    
                    <div class="form-group">
                        <label class="form-label" for="db_host">数据库主机</label>
                        <input type="text" class="form-input" id="db_host" name="db_host" 
                               value="<?php echo isset($_POST['db_host']) ? $_POST['db_host'] : 'localhost'; ?>" 
                               placeholder="请输入数据库主机地址">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="db_user">数据库用户名</label>
                        <input type="text" class="form-input" id="db_user" name="db_user" 
                               value="<?php echo isset($_POST['db_user']) ? $_POST['db_user'] : 'root'; ?>" 
                               placeholder="请输入数据库用户名">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="db_pass">数据库密码</label>
                        <input type="password" class="form-input" id="db_pass" name="db_pass" 
                               value="<?php echo isset($_POST['db_pass']) ? $_POST['db_pass'] : ''; ?>" 
                               placeholder="请输入数据库密码">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="db_name">数据库名称</label>
                        <input type="text" class="form-input" id="db_name" name="db_name" 
                               value="<?php echo isset($_POST['db_name']) ? $_POST['db_name'] : 'random_call_db'; ?>" 
                               placeholder="请输入数据库名称">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="db_charset">数据库编码</label>
                        <input type="text" class="form-input" id="db_charset" name="db_charset" 
                               value="<?php echo isset($_POST['db_charset']) ? $_POST['db_charset'] : 'utf8mb4'; ?>" 
                               placeholder="请输入数据库编码">
                    </div>
                    
                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" class="btn">下一步</button>
                    </div>
                </form>
            <?php endif; ?>
            
            <!-- 步骤2：数据库初始化 -->
            <?php if ($installStatus['step'] == 2): ?>
                <h2>步骤2：数据库初始化</h2>
                <form method="post" action="">
                    <input type="hidden" name="step2" value="1">
                    
                    <p>数据库连接成功，接下来将初始化数据库表结构。</p>
                    <p>点击"初始化数据库"按钮开始安装。</p>
                    
                    <div style="margin-top: 30px; text-align: right;">
                        <button type="submit" class="btn">初始化数据库</button>
                    </div>
                </form>
            <?php endif; ?>
            
            <!-- 步骤3：完成安装 -->
            <?php if ($installStatus['step'] == 3): ?>
                <div class="success-page">
                    <h2>步骤3：安装完成</h2>
                    <div class="success-icon">✓</div>
                    <p>恭喜！随机点人系统安装成功。</p>
                    <p>系统已准备就绪，可以开始使用了。</p>
                    
                    <form method="post" action="">
                        <input type="hidden" name="step3" value="1">
                        
                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn">进入系统</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
