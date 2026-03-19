<?php
/**
 * 获取网站信息 API 函数库
 * 
 * 此文件已废弃，相关功能已移至主插件类 Friend_Link_Application 中：
 * - register_fetch_metadata_route(): 注册 REST API 端点
 * - fetch_metadata_endpoint(): 处理 REST API 请求
 * - fetch_website_metadata(): 获取网站元数据（标题、描述、图标）
 * - resolve_url(): 解析相对 URL 为绝对 URL
 * 
 * REST API 端点：POST /wp-json/fla/v1/fetch-metadata
 * 请求参数：url (网站地址)
 * 
 * @package Friend_Link_Application
 * @since 1.0.0
 * @deprecated 功能已移至主插件类
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 此文件已废弃，仅用于说明目的
// 实际功能在 friend-link-application.php 主类中实现
