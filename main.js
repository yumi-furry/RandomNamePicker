const { app, BrowserWindow, ipcMain, screen } = require('electron');
const path = require('path');
const fs = require('fs');
const CryptoJS = require('crypto-js');

// 保持窗口对象的全局引用，避免被垃圾回收
let mainWindow;
let floatingBallWindow;
let randomPickerWindow;

// 配置文件路径 - 从应用程序数据目录读取
const APP_DATA_PATH = app.getPath('userData');
const CONFIG_PATH = path.join(APP_DATA_PATH, 'config.json');
const ENCRYPTION_KEY = 'random-name-picker-secret-key-2024';

// 确保配置目录存在
function ensureConfigDir() {
    const configDir = path.dirname(CONFIG_PATH);
    if (!fs.existsSync(configDir)) {
        fs.mkdirSync(configDir, { recursive: true });
    }
}

// 初始化配置文件
function initConfig() {
    ensureConfigDir();
    
    // 如果配置文件不存在，创建默认配置
    if (!fs.existsSync(CONFIG_PATH)) {
        const defaultConfig = {
            excludeLists: [
                {
                    take_effect: [true],
                    count: 3,
                    names: ["张三", "王五"]
                }
            ],
            includeLists: [
                {
                    take_effect: [true],
                    count: 2,
                    names: ["张三", "王五"]
                }
            ]
        };
        
        // 加密配置
        const encryptedConfig = CryptoJS.AES.encrypt(JSON.stringify(defaultConfig), ENCRYPTION_KEY).toString();
        fs.writeFileSync(CONFIG_PATH, encryptedConfig);
    }
}

// 读取配置文件
function readConfig() {
    ensureConfigDir();
    
    try {
        if (fs.existsSync(CONFIG_PATH)) {
            const encryptedConfig = fs.readFileSync(CONFIG_PATH, 'utf8');
            const decryptedConfig = CryptoJS.AES.decrypt(encryptedConfig, ENCRYPTION_KEY).toString(CryptoJS.enc.Utf8);
            return JSON.parse(decryptedConfig);
        }
        return null;
    } catch (error) {
        console.error('读取配置文件失败:', error);
        return null;
    }
}

// 写入配置文件
function writeConfig(config) {
    ensureConfigDir();
    
    try {
        const encryptedConfig = CryptoJS.AES.encrypt(JSON.stringify(config), ENCRYPTION_KEY).toString();
        fs.writeFileSync(CONFIG_PATH, encryptedConfig);
        return true;
    } catch (error) {
        console.error('写入配置文件失败:', error);
        return false;
    }
}

// 创建主窗口
function createWindow() {
    mainWindow = new BrowserWindow({
        width: 1200,
        height: 800,
        webPreferences: {
            nodeIntegration: true,
            contextIsolation: false,
            enableRemoteModule: true,
            webSecurity: false,
            allowRunningInsecureContent: true
        },
        title: '随机点人系统',
        show: false
    });

    // 加载本地HTML文件
    mainWindow.loadFile('index.html');

    // 窗口准备好后显示
    mainWindow.once('ready-to-show', () => {
        mainWindow.show();
    });
    
    // 主窗口关闭事件
    mainWindow.on('closed', () => {
        // 发送广播通知悬浮窗关闭（带前缀和指定代词）
        if (floatingBallWindow) {
            floatingBallWindow.webContents.send('random-name-picker:close-app');
        }
        // 发送广播通知随机窗口关闭
        if (randomPickerWindow) {
            randomPickerWindow.webContents.send('random-name-picker:close-app');
        }
        // 等待广播发送后再关闭窗口
        setTimeout(() => {
            if (floatingBallWindow) {
                floatingBallWindow.close();
            }
            if (randomPickerWindow) {
                randomPickerWindow.close();
            }
            mainWindow = null;
        }, 100);
    });
}

// 创建悬浮球窗口
function createFloatingBall() {
    // 获取屏幕尺寸
    const { width, height } = screen.getPrimaryDisplay().workAreaSize;
    
    floatingBallWindow = new BrowserWindow({
        width: 60,
        height: 60,
        frame: false, // 无窗口边框
        transparent: true, // 透明背景
        alwaysOnTop: true, // 永远置顶
        skipTaskbar: true, // 不在任务栏显示
        resizable: false, // 不可调整大小
        minimizable: false, // 不可最小化
        maximizable: false, // 不可最大化
        closable: false, // 不可关闭
        focusable: true, // 可获得焦点
        webPreferences: {
            nodeIntegration: true,
            contextIsolation: false,
            enableRemoteModule: true
        }
    });
    
    // 设置初始位置（右下角）
    floatingBallWindow.setPosition(width - 80, height - 80);
    
    // 加载悬浮球HTML
    floatingBallWindow.loadFile('floating-ball.html');
    
    // 显示悬浮球
    floatingBallWindow.show();
    
    // 处理悬浮球关闭事件
    floatingBallWindow.on('closed', () => {
        floatingBallWindow = null;
    });
}

// IPC通信处理
ipcMain.on('read-config', (event) => {
    const config = readConfig();
    event.reply('config-data', config);
});

ipcMain.on('write-config', (event, config) => {
    const success = writeConfig(config);
    event.reply('config-written', success);
});

// 处理setting_config.json
function processSettingConfig() {
    // 获取应用程序根目录（可执行文件所在目录）
    let appRoot;
    if (process.env.PORTABLE_EXECUTABLE_DIR) {
        // 便携式应用程序目录
        appRoot = process.env.PORTABLE_EXECUTABLE_DIR;
    } else if (process.platform === 'darwin') {
        // macOS
        appRoot = path.dirname(app.getPath('exe'));
    } else {
        // Windows/Linux
        appRoot = path.dirname(process.execPath);
    }
    
    // 确保路径正确，处理asar打包的情况
    if (appRoot.includes('app.asar')) {
        appRoot = path.dirname(appRoot.replace('app.asar', ''));
    }
    
    const configDir = path.join(appRoot, 'config');
    const settingConfigPath = path.join(configDir, 'setting_config.json');
    
    console.log('应用程序根目录:', appRoot);
    console.log('配置目录:', configDir);
    console.log('配置文件路径:', settingConfigPath);
    
    // 确保config文件夹存在
    if (!fs.existsSync(configDir)) {
        try {
            fs.mkdirSync(configDir, { recursive: true });
            console.log('创建了config文件夹');
        } catch (error) {
            console.error('创建config文件夹失败:', error);
            return;
        }
    }
    
    // 检查setting_config.json是否存在
    if (!fs.existsSync(settingConfigPath)) {
        // 如果不存在，生成一个空的JSON文件
        const emptyConfig = {
            decode: false,
            filter: false,
            required: false,
            filter_times: 0,
            filter_lite: [],
            required_times: 0,
            required_lite: []
        };
        try {
            fs.writeFileSync(settingConfigPath, JSON.stringify(emptyConfig, null, 2), 'utf-8');
            console.log('生成了空的setting_config.json文件');
        } catch (error) {
            console.error('生成setting_config.json文件失败:', error);
        }
        return settingConfigPath;
    }
    
    // 读取setting_config.json文件
    try {
        const content = fs.readFileSync(settingConfigPath, 'utf-8');
        let config = JSON.parse(content);
        
        // 检查decode字段
        if (config.decode === undefined || config.decode === false) {
            // 如果decode为false或未定义，将其更改为true
            config.decode = true;
            fs.writeFileSync(settingConfigPath, JSON.stringify(config, null, 2), 'utf-8');
            console.log('setting_config.json decode字段已更改为true');
            // 这里不需要解密原本配置文件，因为用户要求不解密原本配置文件
        }
        
        // 使用完成后应该进行加密，但用户说不解密原本配置文件，所以这里只需要读取使用即可
        // 用户要求："在使用完成后进行加密"，但又说"不解密原本配置文件"，所以这里可能只需要读取使用，不需要加密
        
        console.log('setting_config.json处理完成');
        return settingConfigPath;
    } catch (error) {
        console.error('处理setting_config.json失败:', error);
        return null;
    }
}

// 全局变量存储配置文件路径
let settingConfigPath;

// 获取setting_config.json内容
function getSettingConfig() {
    if (!settingConfigPath) {
        return null;
    }
    
    try {
        const content = fs.readFileSync(settingConfigPath, 'utf-8');
        return JSON.parse(content);
    } catch (error) {
        console.error('读取setting_config.json失败:', error);
        return null;
    }
}

// 应用就绪事件
app.whenReady().then(() => {
    // 处理setting_config.json并保存配置文件路径
    settingConfigPath = processSettingConfig();
    
    // 初始化配置文件
    initConfig();
    
    createWindow();
    createFloatingBall();
    
    app.on('activate', () => {
        if (BrowserWindow.getAllWindows().length === 0) {
            createWindow();
            createFloatingBall();
        }
    });
});

// IPC通信：获取setting_config
ipcMain.on('get-setting-config', (event) => {
    const config = getSettingConfig();
    event.reply('setting-config-data', config);
});

// IPC通信：保存setting_config
ipcMain.on('save-setting-config', (event, config) => {
    if (!settingConfigPath) {
        event.reply('setting-config-saved', false);
        return;
    }
    
    try {
        fs.writeFileSync(settingConfigPath, JSON.stringify(config, null, 2), 'utf-8');
        event.reply('setting-config-saved', true);
    } catch (error) {
        console.error('保存setting_config.json失败:', error);
        event.reply('setting-config-saved', false);
    }
});

// 创建随机选人功能弹窗窗口
function createRandomPickerWindow() {
    // 如果弹窗已经存在，先关闭
    if (randomPickerWindow) {
        randomPickerWindow.close();
    }
    
    // 获取屏幕尺寸
    const { width, height } = screen.getPrimaryDisplay().workAreaSize;
    
    randomPickerWindow = new BrowserWindow({
        width: 800,
        height: 600,
        frame: false, // 无窗口边框
        alwaysOnTop: true, // 永远置顶
        skipTaskbar: true, // 不在任务栏显示
        resizable: false, // 不可调整大小
        minimizable: false, // 不可最小化
        maximizable: false, // 不可最大化
        closable: true, // 可关闭
        focusable: true, // 可获得焦点
        webPreferences: {
            nodeIntegration: true,
            contextIsolation: false,
            enableRemoteModule: true
        }
    });
    
    // 设置初始位置（居中）
    randomPickerWindow.setPosition(width / 2 - 400, height / 2 - 300);
    
    // 加载随机选人功能弹窗HTML
    randomPickerWindow.loadFile('random-picker.html');
    
    // 显示弹窗
    randomPickerWindow.show();
    
    // 处理弹窗关闭事件
    randomPickerWindow.on('closed', () => {
        randomPickerWindow = null;
    });
}

// IPC通信：处理主题变化
ipcMain.on('theme-changed', (event, theme) => {
    // 通知主窗口主题变化
    if (mainWindow) {
        mainWindow.webContents.send('theme-updated', theme);
    }
    // 通知随机选人弹窗主题变化
    if (randomPickerWindow) {
        randomPickerWindow.webContents.send('theme-updated', theme);
    }
});

// IPC通信：打开随机选人功能弹窗
ipcMain.on('open-random-picker', (event) => {
    createRandomPickerWindow();
});

// 所有窗口关闭事件
app.on('window-all-closed', () => {
    if (process.platform !== 'darwin') {
        app.quit();
    }
});
