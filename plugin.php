<?php
/**
 * Plugin Name: 火山方舟 AI Provider
 * Plugin URI: https://github.com/WordPress/ai-provider-for-volces-china
 * Description: 为 WordPress AI Client 提供火山方舟 API 对接支持。
 * Requires at least: 7.0
 * Requires PHP: 7.4
 * Version: 1.0.0
 * Author: WordPress AI Team
 * Author URI: https://make.wordpress.org/ai/
 * License: GPL-2.0-or-later
 * License URI: https://spdx.org/licenses/GPL-2.0-or-later.html
 * Text Domain: ai-provider-for-volces-china
 * Domain Path: /languages
 *
 * @package WordPress\VolcesArkAiProvider
 */

declare(strict_types=1);

namespace WordPress\VolcesArkAiProvider;

use WordPress\AiClient\AiClient;
use WordPress\VolcesArkAiProvider\Provider\VolcesArkProvider;

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 加载自动加载器
require_once __DIR__ . '/src/autoload.php';

/**
 * 插件激活钩子
 *
 * @since 1.0.0
 *
 * @return void
 */
function activate_plugin(): void
{
    // 激活时的初始化操作（如数据库表创建等）
}
register_activation_hook(__FILE__, __NAMESPACE__ . '\\activate_plugin');

/**
 * 插件停用钩子
 *
 * @since 1.0.0
 *
 * @return void
 */
function deactivate_plugin(): void
{
    // 停用时的清理操作
}
register_deactivation_hook(__FILE__, __NAMESPACE__ . '\\deactivate_plugin');

/**
 * 注册火山方舟 AI Provider
 *
 * @since 1.0.0
 *
 * @return void
 */
function register_provider(): void
{
    // 检查 AI Client 是否存在
    if (!class_exists(AiClient::class)) {
        return;
    }

    $registry = AiClient::defaultRegistry();

    // 避免重复注册
    if ($registry->hasProvider(VolcesArkProvider::class)) {
        return;
    }

    $registry->registerProvider(VolcesArkProvider::class);
}
add_action('init', __NAMESPACE__ . '\\register_provider', 5);

/**
 * 加载插件文本域
 *
 * @since 1.0.0
 *
 * @return void
 */
function load_textdomain(): void
{
    load_plugin_textdomain(
        'ai-provider-for-volces-china',
        false,
        dirname(plugin_basename(__FILE__)) . '/languages'
    );
}
add_action('plugins_loaded', __NAMESPACE__ . '\\load_textdomain');