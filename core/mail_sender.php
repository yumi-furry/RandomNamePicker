<?php
/**
 * SMTP邮件发送类（依赖PHPMailer）
 * 包含同风格注册验证邮件模板
 */
require_once '../config/smtp_config.php';

// 引入PHPMailer自动加载文件
require_once '../PHPMailer/PHPMailerAutoload.php';

class MailSender {
    /**
     * 发送注册邮箱验证邮件
     * @param string $toEmail 收件人邮箱
     * @param string $username 用户名
     * @param string $verifyCode 6位验证码
     * @return bool
     */
    public static function sendRegisterVerifyMail($toEmail, $username, $verifyCode) {
        $mail = new PHPMailer();
        try {
            // SMTP配置
            $mail->IsSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;

            // 发件人与收件人
            $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
            $mail->addAddress($toEmail, $username);

            // 邮件内容
            $mail->isHTML(true);
            $mail->CharSet = SMTP_CHARSET;
            $mail->Subject = '【随机点人系统】邮箱验证通知';
            $mail->Body = self::getVerifyMailTemplate($username, $verifyCode);
            $mail->AltBody = "你好{$username}，你的邮箱验证码是：{$verifyCode}，有效期15分钟，请尽快完成验证。";

            // 发送邮件
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("邮件发送失败：" . $mail->ErrorInfo);
            return false;
        }
    }

    /**
     * 获取同风格验证邮件HTML模板（与系统渐变主题一致）
     * @param string $username 用户名
     * @param string $verifyCode 验证码
     * @return string HTML内容
     */
    private static function getVerifyMailTemplate($username, $verifyCode) {
        return <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>邮箱验证通知</title>
    <style>
        body { margin: 0; padding: 20px; font-family: "Microsoft YaHei", sans-serif; }
        .mail-container { max-width: 600px; margin: 0 auto; padding: 30px; border-radius: 12px;
            background: linear-gradient(120deg,#89f7fe 0%, #66a6ff 100%); box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            animation: fadeInUp 0.8s ease-in-out; }
        .mail-title { color: #fff; text-align: center; font-size: 24px; margin-bottom: 20px; }
        .mail-content { background: #fff; padding: 25px; border-radius: 8px; font-size: 16px; color: #333; }
        .verify-code { font-size: 28px; font-weight: bold; color: #66a6ff; text-align: center; margin: 20px 0;
            letter-spacing: 5px; }
        .mail-tips { font-size: 14px; color: #666; margin-top: 20px; line-height: 1.6; }
        .mail-footer { text-align: center; color: #fff; margin-top: 20px; font-size: 12px; }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body>
    <div class="mail-container">
        <h2 class="mail-title">随机点人系统 - 邮箱验证</h2>
        <div class="mail-content">
            <p>亲爱的 {$username}，你好！</p>
            <p>感谢你注册随机点人系统，为了保障你的账户安全，请使用以下验证码完成邮箱验证：</p>
            <div class="verify-code">{$verifyCode}</div>
            <p class="mail-tips">
                1. 验证码有效期为15分钟，请尽快完成验证<br>
                2. 若你未进行此操作，请忽略本邮件，你的账户安全不会受到影响<br>
                3. 本邮件由系统自动发送，请勿直接回复
            </p>
        </div>
        <div class="mail-footer">灼光工作室-玉米 © 版权所有</div>
    </div>
</body>
</html>
HTML;
    }
}
