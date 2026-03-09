# 🐾 随机点人系统 (Random Name Picker)

[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)
[![Version](https://img.shields.io/badge/Version-1.7.0-green.svg)](https://github.com/Yumi-hym/random-name-picker)
[![Platform](https://img.shields.io/badge/Platform-Windows%20%7C%20Linux%20ARM-blue.svg)](https://github.com/Yumi-hym/random-name-picker)

一个功能强大、界面美观的随机点人系统，支持分组抽取、名单加密、主题切换等多种功能。

## 🎯 功能特性

- 📝 **名单管理**：创建、编辑、保存、删除名单
- 🔒 **名单加密**：支持多层加密（AES→DES→RC4）保护名单安全
- 📤 **导出功能**：支持导出为txt和加密sje格式
- 📥 **导入功能**：支持导入txt、json和sje格式的名单
- 🎲 **抽取模式**：支持全体抽取和分组抽取两种模式
- 🌙 **主题切换**：支持浅色模式和深色模式
- ⚙️ **配置管理**：支持过滤和必选规则配置
- 📱 **响应式设计**：适配不同屏幕尺寸

## 🚀 安装方法

### 方法一：直接下载可执行文件

1. 从[Releases](https://github.com/Yumi-hym/random-name-picker/releases)页面下载最新版本的可执行文件
2. **Windows x64**：解压后运行 `RandomNamePicker.exe` 即可
3. **Linux ARM**：解压后运行 `RandomNamePicker` 可执行文件

### 方法二：从源码构建

1. 克隆仓库：
   ```bash
   git clone https://github.com/Yumi-hym/random-name-picker.git
   cd random-name-picker
   ```

2. 安装依赖：
   ```bash
   npm install
   ```

3. 构建应用：
   - **Windows x64**：
     ```bash
     npm run packager
     ```
   - **Linux ARM**：
     ```bash
     npm run packager:linux-arm
     ```

4. 运行应用：
   - **Windows x64**：
     ```bash
     cd dist/RandomNamePicker-win32-x64
     RandomNamePicker.exe
     ```
   - **Linux ARM**：
     ```bash
     cd dist/RandomNamePicker-linux-arm64
     ./RandomNamePicker
     ```

## 📖 使用说明

### 1. 名单管理

- **创建名单**：在"名单名称"和"名单内容"中输入信息，点击"保存名单"按钮
- **编辑名单**：在"我的名单"中选择一个名单，点击"加载"按钮，修改后再次保存
- **删除名单**：在"我的名单"中选择一个名单，点击"删除"按钮
- **导出名单**：选择一个名单，选择导出格式，点击"导出名单"按钮
- **导入名单**：点击"导入名单"按钮，选择要导入的文件

### 2. 随机点人

- **选择名单**：在"选择名单"下拉框中选择一个名单
- **设置抽取人数**：在"抽取人数"下拉框中选择要抽取的人数
- **选择抽取模式**：
  - `[全体]`：从所有名单中随机抽取
  - `[组]`：按分组规则抽取
- **开始抽取**：点击"开始抽取"按钮
- **查看结果**：点击抽取结果可以放大查看

### 3. 分组名单格式

```
[Grouping] = 1 ；
NameList = [
    - "张三"
    - "李四"
]；

[Grouping] = 2 ；
NameList = [
    - "王五"
    - "赵六"
    - "孙七"
]；
```

### 4. 配置管理

程序启动时会在根目录创建 `config/setting_config.json` 文件，您可以编辑此文件来配置过滤和必选规则：

```json
{
  "decode": true,
  "filter": false,
  "required": false,
  "filter_times": 0,
  "filter_lite": [],
  "required_times": 0,
  "required_lite": []
}
```

- `decode`：是否跳过解密流程
- `filter`：是否启用过滤规则
- `required`：是否启用必选规则
- `filter_lite`：要过滤的名字列表
- `required_lite`：必选的名字列表

## 🎨 主题切换

- 点击右下角的悬浮球可以切换浅色模式和深色模式
- 浅色模式：清爽明亮的界面
- 深色模式：护眼舒适的界面

## 📄 许可证

本项目使用 [GNU General Public License v3.0](https://www.gnu.org/licenses/gpl-3.0.html) 许可证。

## 👤 作者

- **Yumi🌽_hym** - 个人制作

## 🤝 贡献

欢迎提交 Issue 和 Pull Request 来帮助改进这个项目！

## 📞 联系方式

如果您有任何问题或建议，欢迎联系我。

---

🐾 希望这个随机点人系统能为您的工作和生活带来便利！
