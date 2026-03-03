<?php
/**
 * SMTP邮箱配置文件
 * 推荐使用QQ邮箱/163邮箱（需开启SMTP服务，获取授权码）
 */
define('SMTP_HOST', 'smtp.qq.com'); // SMTP服务器地址
define('SMTP_PORT', 465);           // SMTP端口（QQ邮箱465，163邮箱25/465）
define('SMTP_USER', 'your_email@qq.com'); // 发件人邮箱
define('SMTP_PASS', 'your_smtp_auth_code'); // SMTP授权码（非登录密码）
define('SMTP_FROM', 'your_email@qq.com'); // 发件人邮箱（与SMTP_USER一致）
define('SMTP_FROM_NAME', '随机点人系统'); // 发件人名称
define('SMTP_CHARSET', 'utf-8');    // 邮件编码
define('SMTP_SECURE', 'ssl');       // 加密方式（ssl/tls，QQ邮箱用ssl）
?>