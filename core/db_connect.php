<?php
/**
 * 数据库连接核心类
 * 提供PDO数据库连接实例
 */

// 检查是否已安装
if (!file_exists('../install.lock')) {
    header('Location: ../install.php');
    exit;
}

// 加载配置文件
require_once '../config/db_config.php';

class DBConnect {
    private static $pdo = null;
    
    /**
     * 获取数据库连接实例
     * @return PDO
     */
    public static function getInstance() {
        if (self::$pdo === null) {
            try {
                $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_PERSISTENT => false
                ];
                self::$pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
                
                // 启用严格模式
                self::$pdo->exec("SET sql_mode='STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
                // 设置字符集
                self::$pdo->exec("SET NAMES " . DB_CHARSET);
            } catch (PDOException $e) {
                // 记录错误日志
                error_log('DB Connection Error: ' . $e->getMessage());
                // 向用户显示友好错误
                die("数据库连接失败，请检查配置或联系管理员");
            }
        }
        return self::$pdo;
    }
    
    /**
     * 关闭数据库连接
     */
    public static function close() {
        self::$pdo = null;
    }
}
