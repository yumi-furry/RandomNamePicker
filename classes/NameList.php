<?php
// 名单管理类
class NameList {
    private $db;
    private $config;
    
    public function __construct($db, $config) {
        $this->db = $db;
        $this->config = $config;
    }
    
    // 创建名单
    public function create($userId, $name, $content) {
        // 检查用户名单数量
        $count = $this->db->fetchColumn("SELECT COUNT(*) FROM name_lists WHERE user_id = ?", [$userId]);
        if ($count >= $this->config['site']['max_lists_per_user']) {
            return ['success' => false, 'message' => '最多只能保存24个名单'];
        }
        
        // 检查总大小
        $totalSize = $this->db->fetchColumn("SELECT SUM(size) FROM name_lists WHERE user_id = ?", [$userId]);
        $newSize = strlen($content);
        if ($totalSize + $newSize > $this->config['site']['max_total_size']) {
            return ['success' => false, 'message' => '总名单大小不能超过1GB'];
        }
        
        // 创建名单
        $this->db->query("INSERT INTO name_lists (user_id, name, content, size) VALUES (?, ?, ?, ?)", 
            [$userId, $name, $content, $newSize]);
        
        return ['success' => true, 'message' => '名单创建成功'];
    }
    
    // 通过上传文件创建名单
    public function createFromFile($userId, $name, $file) {
        // 检查文件类型
        $allowedTypes = ['text/plain', 'text/txt'];
        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'message' => '只能上传txt文件'];
        }
        
        // 读取文件内容
        $content = file_get_contents($file['tmp_name']);
        return $this->create($userId, $name, $content);
    }
    
    // 获取用户所有名单
    public function getAll($userId) {
        return $this->db->fetchAll("SELECT id, name, size, created_at, updated_at FROM name_lists WHERE user_id = ? ORDER BY updated_at DESC", [$userId]);
    }
    
    // 获取单个名单
    public function get($id, $userId) {
        return $this->db->fetch("SELECT * FROM name_lists WHERE id = ? AND user_id = ?", [$id, $userId]);
    }
    
    // 更新名单
    public function update($id, $userId, $name, $content) {
        $list = $this->get($id, $userId);
        if (!$list) {
            return ['success' => false, 'message' => '名单不存在'];
        }
        
        // 检查总大小
        $totalSize = $this->db->fetchColumn("SELECT SUM(size) - ? FROM name_lists WHERE user_id = ?", [$list['size'], $userId]);
        $newSize = strlen($content);
        if ($totalSize + $newSize > $this->config['site']['max_total_size']) {
            return ['success' => false, 'message' => '总名单大小不能超过1GB'];
        }
        
        $this->db->query("UPDATE name_lists SET name = ?, content = ?, size = ? WHERE id = ? AND user_id = ?", 
            [$name, $content, $newSize, $id, $userId]);
        
        return ['success' => true, 'message' => '名单更新成功'];
    }
    
    // 删除名单
    public function delete($id, $userId) {
        $list = $this->get($id, $userId);
        if (!$list) {
            return ['success' => false, 'message' => '名单不存在'];
        }
        
        $this->db->query("DELETE FROM name_lists WHERE id = ? AND user_id = ?", [$id, $userId]);
        return ['success' => true, 'message' => '名单删除成功'];
    }
    
    // 随机抽取名字
    public function randomPick($content, $count) {
        // 将内容按行分割
        $names = explode("\n", $content);
        // 过滤空行
        $names = array_filter($names, function($name) {
            return trim($name) != '';
        });
        // 去重
        $names = array_unique($names);
        // 重置索引
        $names = array_values($names);
        
        $total = count($names);
        if ($total == 0) {
            return ['success' => false, 'message' => '名单为空'];
        }
        
        // 确保抽取数量不超过名单总数
        $count = min($count, $total);
        
        // 随机打乱
        shuffle($names);
        // 取出指定数量
        $picked = array_slice($names, 0, $count);
        
        return ['success' => true, 'picked' => $picked, 'total' => $total];
    }
}
