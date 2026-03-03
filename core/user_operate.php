<?php
/**
 * 用户登录/注册/邮箱验证核心逻辑
 */
require_once 'db_connect.php';

class UserOperate {
    /**
     * 用户注册（生成验证码，更新数据库）
     * @param string $username 用户名
     * @param string $email 邮箱
     * @param string $password 密码（明文）
     * @return array 操作结果（status: true/false, msg: 提示信息）
     */
    public static function register($username, $email, $password) {
        try {
            // 输入验证
            if (!self::validateUsername($username)) {
                return ['status' => false, 'msg' => '用户名格式不正确，长度需在4-50位之间，只能包含字母、数字和下划线'];
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['status' => false, 'msg' => '邮箱格式不正确'];
            }
            
            if (!self::validatePassword($password)) {
                return ['status' => false, 'msg' => '密码强度不足，长度需至少6位，包含字母和数字'];
            }
            
            $pdo = DBConnect::getInstance();

            // 检查用户名/邮箱是否已存在
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->rowCount() > 0) {
                return ['status' => false, 'msg' => '用户名或邮箱已被注册'];
            }

            // 生成6位数字验证码
            $verifyCode = rand(100000, 999999);
            // 加密密码 - 使用更强的加密算法
            $hashPassword = password_hash($password, PASSWORD_ARGON2ID);

            // 插入用户数据
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, verify_code, is_verified, total_list_size, create_time, update_time) 
                                    VALUES (?, ?, ?, ?, 0, 0, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)");
            $result = $stmt->execute([$username, $email, $hashPassword, $verifyCode]);

            if ($result) {
                // 发送验证邮件（调用MailSender类）
                require_once 'mail_sender.php';
                $mailResult = MailSender::sendRegisterVerifyMail($email, $username, $verifyCode);
                if ($mailResult) {
                    return ['status' => true, 'msg' => '注册成功，请查收邮箱验证码完成验证（有效期15分钟）'];
                } else {
                    return ['status' => false, 'msg' => '注册成功，但邮件发送失败，请联系管理员'];
                }
            } else {
                return ['status' => false, 'msg' => '注册失败，请重试'];
            }
        } catch (PDOException $e) {
            error_log("注册失败：" . $e->getMessage());
            return ['status' => false, 'msg' => '系统异常，请重试'];
        }
    }
    
    /**
     * 验证用户名格式
     * @param string $username 用户名
     * @return bool
     */
    private static function validateUsername($username) {
        // 用户名只能包含字母、数字和下划线，长度4-50位
        return preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username);
    }
    
    /**
     * 验证密码强度
     * @param string $password 密码
     * @return bool
     */
    private static function validatePassword($password) {
        // 密码长度至少6位，包含字母和数字
        return strlen($password) >= 6 && preg_match('/[a-zA-Z]/', $password) && preg_match('/[0-9]/', $password);
    }

    /**
     * 邮箱验证
     * @param string $email 邮箱
     * @param string $verifyCode 验证码
     * @return array 操作结果
     */
    public static function verifyEmail($email, $verifyCode) {
        try {
            $pdo = DBConnect::getInstance();

            // 检查验证信息
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND verify_code = ? AND is_verified = 0");
            $stmt->execute([$email, $verifyCode]);
            if ($stmt->rowCount() == 0) {
                return ['status' => false, 'msg' => '邮箱或验证码错误，或已完成验证'];
            }

            // 更新验证状态
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verify_code = NULL WHERE email = ?");
            $result = $stmt->execute([$email]);

            return $result ? ['status' => true, 'msg' => '邮箱验证成功，可前往登录'] 
                           : ['status' => false, 'msg' => '验证失败，请重试'];
        } catch (PDOException $e) {
            error_log("邮箱验证失败：" . $e->getMessage());
            return ['status' => false, 'msg' => '系统异常，请重试'];
        }
    }

    /**
     * 用户登录
     * @param string $account 用户名/邮箱
     * @param string $password 密码（明文）
     * @return array 操作结果
     */
    public static function login($account, $password) {
        try {
            $pdo = DBConnect::getInstance();

            // 查询用户信息
            $stmt = $pdo->prepare("SELECT id, username, email, password, is_verified FROM users 
                                    WHERE username = ? OR email = ?");
            $stmt->execute([$account, $account]);
            $user = $stmt->fetch();

            if (!$user) {
                return ['status' => false, 'msg' => '账户不存在'];
            }

            if (!$user['is_verified']) {
                return ['status' => false, 'msg' => '邮箱尚未验证，请先完成验证'];
            }

            if (!password_verify($password, $user['password'])) {
                return ['status' => false, 'msg' => '密码错误'];
            }

            // 登录成功，初始化Session
            session_start();
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['login_time'] = time();

            return ['status' => true, 'msg' => '登录成功，正在跳转...'];
        } catch (PDOException $e) {
            error_log("登录失败：" . $e->getMessage());
            return ['status' => false, 'msg' => '系统异常，请重试'];
        }
    }

    /**
     * 用户退出登录
     */
    public static function logout() {
        session_start();
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }

    /**
     * 检查用户是否已登录
     * @return bool
     */
    public static function isLogin() {
        session_start();
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
}
