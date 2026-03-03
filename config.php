<?php
// 配置文件
return [
    // 数据库配置
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'username' => 'root',
        'password' => '',
        'database' => 'random_name_picker',
        'charset' => 'utf8mb4'
    ],
    
    // SMTP配置
    'smtp' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'username' => 'your_email@example.com',
        'password' => 'your_email_password',
        'from' => 'your_email@example.com',
        'from_name' => '随机点人系统'
    ],
    
    // 网站配置
    'site' => [
        'name' => '随机点人系统',
        'url' => 'http://localhost/random_name_picker',
        'max_lists_per_user' => 24,
        'max_total_size' => 1024 * 1024 * 1024, // 1GB
        'verify_code_expire' => 3600 // 验证码过期时间（秒）
    ]
];
