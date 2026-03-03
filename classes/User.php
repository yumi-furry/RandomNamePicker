<?php
// 用户类
class User {
    private $db;
    private $config;
    
    public function __construct($db, $config) {
        $this->db = $db;
        $this->config = $config;
    }
    
    // 注册用户
    public function register($username, $email, $password) {
        // 检查用户名是否已存在
        $existing = $this->db->fetch("SELECT id FROM users WHERE username = ?", [$username]);
        if ($existing) {
            return ['success' => false, 'message' => '用户名已存在'];
        }
        
        // 检查邮箱是否已存在
        $existing = $this->db->fetch("SELECT id FROM users WHERE email = ?", [$email]);
        if ($existing) {
            return ['success' => false, 'message' => '邮箱已被注册'];
        }
        
        // 生成验证码
        $verifyCode = rand(100000, 999999);
        
        // 加密密码
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // 插入用户
        $this->db->query("INSERT INTO users (username, email, password, verify_code, verified) VALUES (?, ?, ?, ?, 0)", 
            [$username, $email, $hashedPassword, $verifyCode]);
        
        // 发送验证邮件
        $this->sendVerifyEmail($email, $username, $verifyCode);
        
        return ['success' => true, 'message' => '注册成功，请检查邮箱获取验证码'];
    }
    
    // 发送验证邮件
    private function sendVerifyEmail($email, $username, $verifyCode) {
        require 'PHPMailer/PHPMailerAutoload.php';
        
        $mail = new PHPMailer;
        $mail->isSMTP();
        $mail->Host = $this->config['smtp']['host'];
        $mail->Port = $this->config['smtp']['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $this->config['smtp']['username'];
        $mail->Password = $this->config['smtp']['password'];
        $mail->SMTPSecure = 'tls';
        
        $mail->setFrom($this->config['smtp']['from'], $this->config['smtp']['from_name']);
        $mail->addAddress($email, $username);
        $mail->isHTML(true);
        
        $mail->Subject = '【随机点人系统】注册验证';
        $mail->Body = $this->getVerifyEmailTemplate($username, $verifyCode);
        
        $mail->send();
    }
    
    // 获取验证邮件模板
    private function getVerifyEmailTemplate($username, $verifyCode) {
        return '{
            <!DOCTYPE html>
            <html lang="zh-CN">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>注册验证</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        background: linear-gradient(120deg, #89f7fe 0%, #66a6ff 100%);
                        padding: 20px;
                        margin: 0;
                    }
                    .container {
                        background: white;
                        border-radius: 10px;
                        padding: 30px;
                        max-width: 600px;
                        margin: 0 auto;
                        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
                        animation: float 3s ease-in-out infinite;
                    }
                    @keyframes float {
                        0% { transform: translateY(0px); }
                        50% { transform: translateY(-10px); }
                        100% { transform: translateY(0px); }
                    }
                    h1 {
                        color: #333;
                        text-align: center;
                    }
                    .code {
                        background: linear-gradient(120deg, #89f7fe 0%, #66a6ff 100%);
                        color: white;
                        font-size: 36px;
                        font-weight: bold;
                        text-align: center;
                        padding: 20px;
                        border-radius: 10px;
                        margin: 20px 0;
                    }
                    p {
                        color: #666;
                        line-height: 1.6;
                    }
                    .footer {
                        margin-top: 30px;
                        padding-top: 20px;
                        border-top: 1px solid #eee;
                        text-align: center;
                        color: #999;
                        font-size: 14px;
                    }
                </style>
            </head>
            <body>
                <div class="container">
                    <h1>欢迎注册随机点人系统</h1>
                    <p>尊敬的 {$username}：</p>
                    <p>感谢您注册随机点人系统！请使用以下验证码完成注册验证：</p>
                    <div class="code">{$verifyCode}</div>
                    <p>验证码有效期为1小时，请尽快完成验证。</p>
                    <p>如果您没有注册过我们的系统，请忽略此邮件。</p>
                    <div class="footer">
                        <p>© 2024 灼光工作室-玉米 版权所有</p>
                    </div>
                </div>
            </body>
            </html>
        }';
    }
    
    // 验证邮箱
    public function verifyEmail($email, $code) {
        $user = $this->db->fetch("SELECT id, verify_code FROM users WHERE email = ? AND verified = 0", [$email]);
        if (!$user) {
            return ['success' => false, 'message' => '用户不存在或已验证'];
        }
        
        if ($user['verify_code'] != $code) {
            return ['success' => false, 'message' => '验证码错误'];
        }
        
        $this->db->query("UPDATE users SET verified = 1, verify_code = NULL WHERE id = ?", [$user['id']]);
        return ['success' => true, 'message' => '验证成功'];
    }
    
    // 登录
    public function login($email, $password) {
        $user = $this->db->fetch("SELECT id, username, password, verified FROM users WHERE email = ?", [$email]);
        if (!$user) {
            return ['success' => false, 'message' => '邮箱或密码错误'];
        }
        
        if (!$user['verified']) {
            return ['success' => false, 'message' => '邮箱未验证'];
        }
        
        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => '邮箱或密码错误'];
        }
        
        return ['success' => true, 'user' => $user];
    }
    
    // 获取用户信息
    public function getUser($id) {
        return $this->db->fetch("SELECT id, username, email, created_at FROM users WHERE id = ?", [$id]);
    }
}
