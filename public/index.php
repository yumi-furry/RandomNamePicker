<?php
/**
 * 系统主页面（已登录用户）
 */
session_start();

require_once '../core/user_operate.php';
if (!UserOperate::isLogin()) {
    header("Location: login.php");
    exit;
}

// 处理退出登录
if (isset($_GET['logout'])) {
    UserOperate::logout();
    header("Location: login.php");
    exit;
}

// 处理名单操作
$msg = '';
$callResult = [];
$userId = $_SESSION['user_id'];
require_once '../core/list_operate.php';

// 新增/导入名单
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // 验证CSRF令牌
    if (!UserOperate::verifyCsrfToken()) {
        $msg = '非法请求，请刷新页面重试';
    } else {
        if (isset($_POST['add_list'])) {
            $listName = trim($_POST['list_name']);
            $listContent = trim($_POST['list_content']);
            if (!empty($listName) && !empty($listContent)) {
                $result = ListOperate::addList($userId, $listName, $listContent);
                $msg = $result['msg'];
            } else {
                $msg = '名单名称和内容不能为空';
            }
        } elseif (isset($_POST['import_txt']) && !empty($_FILES['txt_file']['name'])) {
            $listName = trim($_POST['import_list_name']);
            $txtFile = $_FILES['txt_file'];
            if (!empty($listName)) {
                $result = ListOperate::importTxtList($userId, $listName, $txtFile);
                $msg = $result['msg'];
            } else {
                $msg = '请输入导入名单的名称';
            }
        } elseif (isset($_POST['random_call'])) {
            $listId = trim($_POST['list_id']);
            $callCount = (int)$_POST['call_count'];
            // 获取名单内容
            $lists = ListOperate::getUserLists($userId);
            $targetList = array_filter($lists, function($list) use ($listId) {
                return $list['id'] == $listId;
            });
            if (!empty($targetList)) {
                $targetList = reset($targetList);
                $callResult = ListOperate::randomCall($targetList['list_content'], $callCount);
            } else {
                $msg = '请选择有效的名单';
            }
        }
    }
} elseif (isset($_GET['delete_list'])) {
    // 处理删除名单
    $listId = (int)$_GET['delete_list'];
    $result = ListOperate::deleteList($listId, $userId);
    $msg = $result['msg'];
    header("Refresh: 1; URL=index.php");
    exit;
}

// 获取用户所有名单
$userLists = ListOperate::getUserLists($userId);

// 获取CSRF令牌
$csrfToken = UserOperate::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="zh-CN" class="light-mode">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>随机点人系统 - 主页面</title>
    <!-- 在线CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- 自定义样式 -->
    <link rel="stylesheet" href="assets/custom.css">
</head>
<body class="light-mode">
    <!-- 顶部导航 -->
    <div class="container-fluid bg-transparent py-3">
        <div class="container d-flex justify-content-between align-items-center">
            <h1 class="text-white">随机点人系统</h1>
            <div>
                <span class="text-white me-3">欢迎你，<?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="?logout=1" class="btn btn-secondary" onclick="return confirm('确定要退出登录吗？');">退出登录</a>
            </div>
        </div>
    </div>

    <!-- 模式切换按钮 -->
    <button class="btn mode-switch" id="modeSwitch">切换黑夜模式</button>

    <!-- 主内容区 -->
    <div class="container">
        <?php if (isset($msg)): ?>
            <div class="alert alert-<?php echo (isset($result) && $result['status']) || strpos($msg, '成功') !== false ? 'success' : 'danger'; ?> mt-3">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <!-- 随机抽取区域 -->
        <div class="card fade-in-up mt-3">
            <h3 class="mb-4">随机点人</h3>
            <form method="post" action="">
                <!-- CSRF令牌 -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="list_id">选择名单</label>
                            <select class="form-input" id="list_id" name="list_id" required>
                                <option value="">-- 请选择名单 --</option>
                                <?php foreach ($userLists as $list): ?>
                                    <option value="<?php echo $list['id']; ?>">
                                        <?php echo htmlspecialchars($list['list_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="form-label" for="call_count">抽取人数</label>
                            <select class="form-input" id="call_count" name="call_count" required>
                                <option value="1">1人</option>
                                <option value="2">2人</option>
                                <option value="3">3人</option>
                                <option value="4">4人</option>
                                <option value="5">5人</option>
                                <option value="6">6人</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2 mt-3">
                    <button type="submit" name="random_call" class="btn">开始抽取</button>
                </div>
            </form>

            <!-- 抽取结果展示 -->
            <?php if (!empty($callResult)): ?>
                <div class="result-box mt-4 fade-in-up">
                    <?php if ($callResult['status']): ?>
                        <p>抽取结果：</p>
                        <p><?php echo implode(' 、', array_map('htmlspecialchars', $callResult['data'])); ?></p>
                    <?php else: ?>
                        <p><?php echo htmlspecialchars($callResult['msg']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 新增名单区域 -->
        <div class="card fade-in-up mt-3">
            <h3 class="mb-4">新增名单（一行一个人员）</h3>
            <form method="post" action="">
                <!-- CSRF令牌 -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="form-group">
                    <label class="form-label" for="list_name">名单名称</label>
                    <input type="text" class="form-input" id="list_name" name="list_name" 
                           placeholder="请输入名单名称" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="list_content">名单内容</label>
                    <textarea class="form-input" id="list_content" name="list_content" rows="8" 
                              placeholder="请输入人员名单，每行一个人员" required></textarea>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" name="add_list" class="btn">创建名单</button>
                </div>
            </form>
        </div>

        <!-- 导入TXT名单区域 -->
        <div class="card fade-in-up mt-3">
            <h3 class="mb-4">导入TXT名单（一行一个人员）</h3>
            <form method="post" action="" enctype="multipart/form-data">
                <!-- CSRF令牌 -->
                <input type="hidden" name="csrf_token" value="<?php echo $csrfToken; ?>">
                
                <div class="form-group">
                    <label class="form-label" for="import_list_name">名单名称</label>
                    <input type="text" class="form-input" id="import_list_name" name="import_list_name" 
                           placeholder="请输入导入名单的名称" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="txt_file">选择TXT文件</label>
                    <input type="file" class="form-input" id="txt_file" name="txt_file" accept=".txt" required>
                    <small class="form-text text-muted">支持TXT格式，大小不超过50MB，每行一个人员</small>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" name="import_txt" class="btn">导入名单</button>
                </div>
            </form>
        </div>

        <!-- 我的名单列表区域 -->
        <div class="card fade-in-up mt-3">
            <h3 class="mb-4">我的名单列表（当前<?php echo count($userLists); ?>/<?php echo ListOperate::MAX_LIST_COUNT; ?>个）</h3>
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>序号</th>
                            <th>名单名称</th>
                            <th>创建时间</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($userLists)): ?>
                            <tr>
                                <td colspan="4" class="text-center">暂无名单，请创建或导入</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($userLists as $index => $list): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars($list['list_name']); ?></td>
                                    <td><?php echo $list['create_time']; ?></td>
                                    <td>
                                        <a href="?delete_list=<?php echo $list['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('确定要删除该名单吗？删除后无法恢复！');">删除</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 页脚 -->
    <footer class="footer">
        <p>灼光工作室-玉米 © 版权所有</p>
        <p>
            <a href="../pages/privacy_policy.php">隐私声明</a> | 
            <a href="../pages/cookie_policy.php">Cookie使用协议</a>
        </p>
    </footer>

    <!-- 脚本 -->
    <script>
        // 初始化模式
        const modeSwitch = document.getElementById('modeSwitch');
        if (localStorage.getItem('mode') === 'dark') {
            document.documentElement.classList.add('dark-mode');
            document.body.classList.add('dark-mode');
            modeSwitch.innerText = '切换白日模式';
        } else {
            document.documentElement.classList.add('light-mode');
            document.body.classList.add('light-mode');
            modeSwitch.innerText = '切换黑夜模式';
        }

        // 模式切换事件
        modeSwitch.onclick = function() {
            const isDark = document.body.classList.contains('dark-mode');
            if (isDark) {
                document.body.classList.remove('dark-mode');
                document.documentElement.classList.remove('dark-mode');
                localStorage.setItem('mode', 'light');
                this.innerText = '切换黑夜模式';
            } else {
                document.body.classList.add('dark-mode');
                document.documentElement.classList.add('dark-mode');
                localStorage.setItem('mode', 'dark');
                this.innerText = '切换白日模式';
            }
        };

        // 表单提交确认
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn && submitBtn.name === 'random_call') {
                    // 随机抽取不需要确认
                    return true;
                }
                // 其他操作可以添加确认逻辑
            });
        });
    </script>
</body>
</html>