-- 创建数据库（若不存在）
CREATE DATABASE IF NOT EXISTS random_call_db DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE random_call_db;

-- 用户表
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(50) NOT NULL COMMENT '用户名',
  `email` varchar(100) NOT NULL COMMENT '注册邮箱',
  `password` varchar(255) NOT NULL COMMENT '加密密码',
  `verify_code` varchar(6) DEFAULT NULL COMMENT '邮箱验证码',
  `is_verified` tinyint(1) DEFAULT 0 COMMENT '是否验证（0=未验证，1=已验证）',
  `total_list_size` bigint(20) DEFAULT 0 COMMENT '名单总大小（字节）',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_email` (`email`),
  INDEX `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户信息表';

-- 名单表
CREATE TABLE IF NOT EXISTS `user_lists` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '名单ID',
  `user_id` int(11) NOT NULL COMMENT '所属用户ID',
  `list_name` varchar(100) NOT NULL COMMENT '名单名称',
  `list_content` text NOT NULL COMMENT '名单内容（一行一个）',
  `list_size` bigint(20) NOT NULL COMMENT '名单大小（字节）',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `fk_user_id` (`user_id`),
  INDEX `idx_create_time` (`create_time`),
  CONSTRAINT `fk_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户名单表';