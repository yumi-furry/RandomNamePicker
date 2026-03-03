<?php
/**
 * 名单增删改查/导入核心逻辑
 */
require_once 'db_connect.php';

class ListOperate {
    // 系统限制常量
    const MAX_LIST_COUNT = 24; // 最大名单数量
    const MAX_TOTAL_SIZE = 1073741824; // 最大总大小（1GB，字节）

    /**
     * 获取用户所有名单
     * @param int $userId 用户ID
     * @return array 名单列表
     */
    public static function getUserLists($userId) {
        try {
            $pdo = DBConnect::getInstance();
            $stmt = $pdo->prepare("SELECT * FROM user_lists WHERE user_id = ? ORDER BY create_time DESC");
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("获取名单失败：" . $e->getMessage());
            return [];
        }
    }

    /**
     * 新增名单
     * @param int $userId 用户ID
     * @param string $listName 名单名称
     * @param string $listContent 名单内容
     * @return array 操作结果
     */
    public static function addList($userId, $listName, $listContent) {
        try {
            $pdo = DBConnect::getInstance();

            // 检查名单数量限制
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM user_lists WHERE user_id = ?");
            $stmt->execute([$userId]);
            $listCount = $stmt->fetch()['count'];
            if ($listCount >= self::MAX_LIST_COUNT) {
                return ['status' => false, 'msg' => "最多只能创建" . self::MAX_LIST_COUNT . "个名单"];
            }

            // 计算名单大小（字节）
            $listSize = mb_strlen($listContent, 'UTF-8');
            if ($listSize <= 0) {
                return ['status' => false, 'msg' => '名单内容不能为空'];
            }

            // 检查总大小限制
            $stmt = $pdo->prepare("SELECT total_list_size FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $totalSize = $stmt->fetch()['total_list_size'];
            if ($totalSize + $listSize > self::MAX_TOTAL_SIZE) {
                return ['status' => false, 'msg' => '名单总大小已超过1GB限制，无法新增'];
            }

            // 插入名单数据
            $stmt = $pdo->prepare("INSERT INTO user_lists (user_id, list_name, list_content, list_size) 
                                    VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$userId, $listName, $listContent, $listSize]);

            if ($result) {
                // 更新用户总名单大小
                $stmt = $pdo->prepare("UPDATE users SET total_list_size = total_list_size + ? WHERE id = ?");
                $stmt->execute([$listSize, $userId]);
                return ['status' => true, 'msg' => '名单创建成功'];
            } else {
                return ['status' => false, 'msg' => '名单创建失败，请重试'];
            }
        } catch (PDOException $e) {
            error_log("新增名单失败：" . $e->getMessage());
            return ['status' => false, 'msg' => '系统异常，请重试'];
        }
    }

    /**
     * 导入TXT文件生成名单
     * @param int $userId 用户ID
     * @param string $listName 名单名称
     * @param array $file TXT文件（$_FILES数组）
     * @return array 操作结果
     */
    public static function importTxtList($userId, $listName, $file) {
        // 验证文件格式
        $fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
        if (strtolower($fileExt) != 'txt') {
            return ['status' => false, 'msg' => '仅支持上传TXT格式文件'];
        }

        // 读取文件内容
        $listContent = file_get_contents($file['tmp_name']);
        if (!$listContent) {
            return ['status' => false, 'msg' => '文件内容为空或无法读取'];
        }

        // 调用新增名单方法
        return self::addList($userId, $listName, $listContent);
    }

    /**
     * 随机抽取名单人员
     * @param string $listContent 名单内容
     * @param int $count 抽取人数（1-6）
     * @return array 抽取结果（status: true/false, data: 人员数组, msg: 提示信息）
     */
    public static function randomCall($listContent, $count) {
        // 验证抽取人数
        if (!in_array($count, [1,2,3,4,5,6])) {
            return ['status' => false, 'data' => [], 'msg' => '仅支持抽取1-6人'];
        }

        // 处理名单内容（去重、过滤空行）
        $names = explode("\n", $listContent);
        $names = array_map('trim', $names);
        $names = array_filter($names, function($name) {
            return !empty($name);
        });
        $names = array_unique($names);
        $names = array_values($names);

        // 检查名单数量
        $totalNames = count($names);
        if ($totalNames <= 0) {
            return ['status' => false, 'data' => [], 'msg' => '名单中无有效人员'];
        }
        if ($count > $totalNames) {
            return ['status' => false, 'data' => [], 'msg' => "名单仅包含{$totalNames}人，无法抽取{$count}人"];
        }

        // 随机抽取
        shuffle($names);
        $resultNames = array_slice($names, 0, $count);

        return ['status' => true, 'data' => $resultNames, 'msg' => '抽取成功'];
    }

    /**
     * 删除名单
     * @param int $listId 名单ID
     * @param int $userId 用户ID
     * @return array 操作结果
     */
    public static function deleteList($listId, $userId) {
        try {
            $pdo = DBConnect::getInstance();

            // 获取名单大小
            $stmt = $pdo->prepare("SELECT list_size FROM user_lists WHERE id = ? AND user_id = ?");
            $stmt->execute([$listId, $userId]);
            $list = $stmt->fetch();
            if (!$list) {
                return ['status' => false, 'msg' => '名单不存在或无操作权限'];
            }

            // 删除名单
            $stmt = $pdo->prepare("DELETE FROM user_lists WHERE id = ? AND user_id = ?");
            $result = $stmt->execute([$listId, $userId]);

            if ($result) {
                // 更新用户总名单大小
                $stmt = $pdo->prepare("UPDATE users SET total_list_size = total_list_size - ? WHERE id = ?");
                $stmt->execute([$list['list_size'], $userId]);
                return ['status' => true, 'msg' => '名单删除成功'];
            } else {
                return ['status' => false, 'msg' => '名单删除失败，请重试'];
            }
        } catch (PDOException $e) {
            error_log("删除名单失败：" . $e->getMessage());
            return ['status' => false, 'msg' => '系统异常，请重试'];
        }
    }
}
