=== 火山方舟 AI Provider ===
贡献者: WordPress AI Team
标签: ai, volces, ark, 火山引擎, 人工智能
至少需要: 7.0
需要 PHP: 7.4
稳定版本: 1.0.0
许可证: GPL-2.0-or-later
许可证 URI: https://spdx.org/licenses/GPL-2.0-or-later.html

为 WordPress AI Client 提供火山方舟 API 对接支持。

== 描述 ==

此插件为 WordPress AI Client 提供了一个 AI Provider 实现，使您能够将火山方舟 AI 服务集成到 WordPress 中。

**主要功能:**
- 支持文本生成模型（GPT-4、GPT-4o、GPT-5、Qwen、Llama 等）
- 支持图像生成模型（DALL-E、GPT Image）
- 自动发现火山方舟支持的模型
- 兼容 OpenAI API 协议

**系统要求:**
- WordPress 7.0 或更高版本
- PHP 7.4 或更高版本
- WordPress AI Client 插件
- 火山方舟 API Key

== 安装 ==

1. 下载并安装 WordPress AI Client 插件
2. 将此插件上传到 `/wp-content/plugins/ai-provider-for-volces-china` 目录，或通过 WordPress 插件安装界面直接安装
3. 在 WordPress 后台激活插件
4. 进入 **设置 → AI** 页面配置您的火山方舟 API Key

== 配置说明 ==

### API Key 获取
您可以从 [火山方舟控制台](https://ark.volces.com/) 获取 API Key。

### 支持的模型
此插件支持火山方舟平台上的所有模型，包括：
- GPT-4、GPT-4 Turbo、GPT-4o、GPT-5
- Qwen 系列模型
- Llama 系列模型
- Mixtral 系列模型
- DALL-E 2、DALL-E 3
- GPT Image 模型

== 常见问题 ==

= 如何获取 API Key？ =
您可以从 [火山方舟控制台](https://ark.volces.com/) 获取 API Key。

= 支持哪些模型？ =
支持火山方舟平台上的所有模型，包括文本生成和图像生成模型。

= 是否兼容 OpenAI API？ =
是的，火山方舟 API 兼容 OpenAI API 协议，此插件充分利用了这一特性。

== 更新日志 ==

= 1.0.0 =
* 初始版本发布
* 支持文本生成功能
* 支持图像生成功能
* 支持模型自动发现

== 升级通知 ==

= 1.0.0 =
初始版本发布。需要 WordPress AI Client 插件配合使用。