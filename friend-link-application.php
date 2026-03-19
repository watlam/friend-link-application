<?php
/**
 * Plugin Name: Friend Link Application
 * Plugin URI: https://www.watlam.com/287.html
 * Description: 允许用户自助提交 Linkedin 申请，支持审核和邮件通知功能（基于广然大佬插件二开）
 * Version: 1.0.0
 * Author: 煜轩
 * Author URI: https://www.watlam.com
 * License: GPL-2.0+
 * Text Domain: friend-link-application
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

// 防止直接访问
if (!defined('ABSPATH')) {
    exit;
}

// 插件版本号
define('FLA_VERSION', '1.0.0');
define('FLA_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FLA_PLUGIN_URL', plugin_dir_url(__FILE__));

class Friend_Link_Application {

    private $table_name;
    private $is_internal_action = false;
    private $option_name = 'fla_settings';

    public function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'friend_link_applications';

        // 激活和停用 hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // 初始化
        add_action('init', array($this, 'init'));
        
    // REST API
    add_action('rest_api_init', array($this, 'register_fetch_metadata_route'));
    add_action('rest_api_init', array($this, 'register_check_link_status_route'));
        
        // 后台菜单和脚本
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('admin_init', array($this, 'register_settings'));
        
        // 前端脚本
        add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));
        
        // AJAX
        add_action('wp_ajax_fla_submit_application', array($this, 'ajax_submit_application'));
        add_action('wp_ajax_nopriv_fla_submit_application', array($this, 'ajax_submit_application'));
        add_action('wp_ajax_fla_check_duplicate', array($this, 'ajax_check_duplicate'));
        add_action('wp_ajax_fla_check_link_status', array($this, 'ajax_check_link_status'));
        
        // 管理操作
        add_action('admin_post_fla_approve', array($this, 'handle_approve'));
        add_action('admin_post_fla_reject', array($this, 'handle_reject'));
        add_action('admin_post_fla_delete', array($this, 'handle_delete'));
        add_action('admin_post_fla_edit', array($this, 'handle_edit'));
        
        // 短代码
        add_shortcode('friend_link_form', array($this, 'render_application_form'));
        add_shortcode('friend_links', array($this, 'render_friend_links'));
        
        // 小工具
        add_action('widgets_init', function() {
            register_widget('FLA_Links_Widget');
        });
        
        // 链接同步 hooks
        add_action('delete_link', array($this, 'sync_on_link_delete'));
        add_action('add_link', array($this, 'sync_on_link_add'), 10, 2);
        add_action('edit_link', array($this, 'sync_on_link_edit'), 10, 2);
    }

    /**
     * 插件激活处理
     */
    public function activate() {
        $this->create_tables();
        $this->set_default_options();
        
        // 设置插件版本
        update_option('fla_version', FLA_VERSION);
        
        // 刷新永久链接
        flush_rewrite_rules();
    }

    /**
     * 插件停用处理
     */
    public function deactivate() {
        flush_rewrite_rules();
    }

    /**
     * 设置默认选项
     */
    private function set_default_options() {
        $defaults = array(
            'enable_captcha' => true,
            'require_approval' => true,
            'notify_admin' => true,
            'notify_user' => true,
            'max_description_length' => 500,
            'approval_email_subject' => __('【%s】您的友链申请已通过', 'friend-link-application'),
            'rejection_email_subject' => __('【%s】您的友链申请未通过', 'friend-link-application'),
            'admin_email_subject' => __('【%s】新的友链申请', 'friend-link-application'),
        );
        
        $options = get_option($this->option_name, array());
        $options = wp_parse_args($options, $defaults);
        update_option($this->option_name, $options);
    }

    /**
     * 注册设置选项
     */
    public function register_settings() {
        register_setting(
            'fla_settings_group',
            $this->option_name,
            array($this, 'sanitize_settings')
        );
    }

    /**
     * 清理设置数据
     */
    public function sanitize_settings($input) {
        $input['enable_captcha'] = !empty($input['enable_captcha']);
        $input['require_approval'] = !empty($input['require_approval']);
        $input['notify_admin'] = !empty($input['notify_admin']);
        $input['notify_user'] = !empty($input['notify_user']);
        $input['max_description_length'] = absint($input['max_description_length']);
        $input['approval_email_subject'] = sanitize_text_field($input['approval_email_subject']);
        $input['rejection_email_subject'] = sanitize_text_field($input['rejection_email_subject']);
        $input['admin_email_subject'] = sanitize_text_field($input['admin_email_subject']);
        
        return $input;
    }

    /**
     * 获取插件选项
     */
    public function get_option($key = null) {
        $options = get_option($this->option_name, array());
        
        if ($key === null) {
            return $options;
        }
        
        return isset($options[$key]) ? $options[$key] : null;
    }
    
    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $this->table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            site_name varchar(255) NOT NULL,
            site_url varchar(500) NOT NULL,
            email varchar(255) NOT NULL,
            logo_url varchar(500) DEFAULT '',
            description text DEFAULT '',
            status varchar(20) DEFAULT 'pending',
            submitted_at datetime DEFAULT CURRENT_TIMESTAMP,
            reviewed_at datetime DEFAULT NULL,
            reviewer_id bigint(20) DEFAULT NULL,
            review_note text DEFAULT NULL,
            link_id bigint(20) DEFAULT NULL,
            PRIMARY KEY (id),
            KEY status (status),
            KEY email (email)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
public function init() {
load_plugin_textdomain('friend-link-application', false, dirname(plugin_basename(__FILE__)) . '/languages');
}

/**
 * 注册获取网站元数据的 REST API 端点
 */
public function register_fetch_metadata_route() {
    register_rest_route('fla/v1', '/fetch-metadata', array(
        'methods' => 'POST',
        'callback' => array($this, 'fetch_metadata_endpoint'),
        'permission_callback' => '__return_true',
    ));
}

/**
 * 注册友链状态检测 REST API 端点
 */
public function register_check_link_status_route() {
    register_rest_route('fla/v1', '/check-status', array(
        'methods' => 'POST',
        'callback' => array($this, 'check_link_status_endpoint'),
        'permission_callback' => function() {
            // 允许管理员和有链接管理权限的用户访问
            return current_user_can('manage_options') || current_user_can('manage_links');
        },
    ));
}

/**
 * REST API 端点处理函数
 *
 * @param WP_REST_Request $request 请求对象
 * @return WP_REST_Response|WP_Error 响应或错误
 */
public function fetch_metadata_endpoint($request) {
    $url = $request->get_param('url');

    // 验证 URL
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return new WP_REST_Response(array(
            'success' => false,
            'message' => '无效的网址'
        ), 400);
    }

    $metadata = $this->fetch_website_metadata($url);

    if (is_wp_error($metadata)) {
        return new WP_REST_Response(array(
            'success' => false,
            'message' => $metadata->get_error_message()
        ), 500);
    }

    return new WP_REST_Response(array(
        'success' => true,
        'data' => $metadata
    ), 200);
}

/**
 * 友链状态检测端点
 *
 * @param WP_REST_Request $request 请求对象
 * @return WP_REST_Response 响应
 */
public function check_link_status_endpoint($request) {
    $url = $request->get_param('url');
    $our_url = $request->get_param('our_url');

    // 验证 URL
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return new WP_REST_Response(array(
            'success' => false,
            'message' => '无效的网址'
        ), 400);
    }

    $result = $this->check_website_status($url, $our_url);

    return new WP_REST_Response(array(
        'success' => true,
        'data' => $result
    ), 200);
}

/**
 * 检测网站状态和回链情况
 *
 * @param string $url 要检测的网站 URL
 * @param string $our_url 我们的网站 URL（用于检测回链）
 * @return array 检测结果
 */
private function check_website_status($url, $our_url = '') {
    $start_time = microtime(true);

    // 使用 WordPress HTTP API 获取网页内容
    $response = wp_remote_get($url, array(
        'timeout' => 15,
        'sslverify' => false,
        'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'headers' => array(
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
        )
    ));

    $end_time = microtime(true);
    $response_time = round(($end_time - $start_time) * 1000, 0); // 毫秒

    // 检查请求是否成功
    if (is_wp_error($response)) {
        return array(
            'status' => 'error',
            'message' => '无法访问：' . $response->get_error_message(),
            'response_time' => $response_time,
            'has_backlink' => false
        );
    }

    $response_code = wp_remote_retrieve_response_code($response);

    if ($response_code !== 200) {
        return array(
            'status' => 'error',
            'message' => '状态码：' . $response_code,
            'response_time' => $response_time,
            'has_backlink' => false
        );
    }

    $html = wp_remote_retrieve_body($response);

    if (empty($html)) {
        return array(
            'status' => 'error',
            'message' => '网页内容为空',
            'response_time' => $response_time,
            'has_backlink' => false
        );
    }

    // 检测回链
    $has_backlink = false;
    if (!empty($our_url)) {
        $has_backlink = $this->check_backlink($html, $our_url);
    }

    return array(
        'status' => 'ok',
        'response_code' => $response_code,
        'response_time' => $response_time,
        'has_backlink' => $has_backlink
    );
}

/**
 * 检测网页内容是否包含回链
 *
 * @param string $html 网页 HTML 内容
 * @param string $our_url 我们的网站 URL
 * @return bool 是否包含回链
 */
private function check_backlink($html, $our_url) {
    // 解析我们的 URL 获取域名
    $parsed_url = parse_url($our_url);
    if (!$parsed_url) {
        return false;
    }

    $our_domain = $parsed_url['host'] ?? '';
    if (empty($our_domain)) {
        return false;
    }

    // 移除 www.前缀以便匹配
    $our_domain_short = preg_replace('/^www\./i', '', $our_domain);

    // 检查 HTML 中是否包含我们的域名
    if (stripos($html, $our_domain) !== false || stripos($html, $our_domain_short) !== false) {
        // 进一步确认是在链接中
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');
        @$dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $links = $xpath->query('//a[@href]');

        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            if (stripos($href, $our_domain) !== false || stripos($href, $our_domain_short) !== false) {
                return true;
            }
        }
    }

    return false;
}

/**
* 获取网站元数据（标题、描述、图标）
*
* @param string $url 网站地址
* @return array|WP_Error 成功返回数组，失败返回 WP_Error
*/
private function fetch_website_metadata($url) {
// 使用 WordPress HTTP API 获取网页内容
$response = wp_remote_get($url, array(
'timeout' => 15,
'sslverify' => false,
'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
'headers' => array(
'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
)
));

// 检查请求是否成功
if (is_wp_error($response)) {
return new WP_Error('fetch_failed', '无法访问该网站：' . $response->get_error_message());
}

$response_code = wp_remote_retrieve_response_code($response);
if ($response_code !== 200) {
return new WP_Error('fetch_failed', '网站返回错误状态码：' . $response_code);
}

$html = wp_remote_retrieve_body($response);

if (empty($html)) {
return new WP_Error('empty_content', '网页内容为空');
}

// 使用 DOMDocument 解析 HTML
libxml_use_internal_errors(true);
$dom = new DOMDocument();

// 尝试转换为 UTF-8 编码
$html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');
$loaded = @$dom->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
libxml_clear_errors();

if (!$loaded) {
return new WP_Error('parse_failed', '无法解析网页内容');
}

$xpath = new DOMXPath($dom);

// 提取标题（优先级：og:title > title 标签）
$title = '';
$og_title = $xpath->query('//meta[@property="og:title"]/@content');
if ($og_title->length > 0) {
$title = trim($og_title->item(0)->textContent);
}
if (empty($title)) {
$title_tags = $dom->getElementsByTagName('title');
if ($title_tags->length > 0) {
$title = trim($title_tags->item(0)->textContent);
}
}

// 提取描述（优先级：og:description > meta description）
$description = '';
$og_desc = $xpath->query('//meta[@property="og:description"]/@content');
if ($og_desc->length > 0) {
$description = trim($og_desc->item(0)->textContent);
}
if (empty($description)) {
$meta_desc = $xpath->query('//meta[@name="description"]/@content');
if ($meta_desc->length > 0) {
$description = trim($meta_desc->item(0)->textContent);
}
}

// 提取网站图标（优先级：apple-touch-icon > shortcut icon > icon > favicon.ico）
$favicon = '';
$icon_queries = array(
'//link[@rel="apple-touch-icon"]/@href',
'//link[@rel="apple-touch-icon-precomposed"]/@href',
'//link[@rel="shortcut icon"]/@href',
'//link[@rel="icon"]/@href',
);

foreach ($icon_queries as $query) {
$icons = $xpath->query($query);
if ($icons->length > 0) {
$favicon = trim($icons->item(0)->textContent);
break;
}
}

// 如果没找到图标，尝试使用 og:image
if (empty($favicon)) {
$og_image = $xpath->query('//meta[@property="og:image"]/@content');
if ($og_image->length > 0) {
$favicon = trim($og_image->item(0)->textContent);
}
}

// 解析相对 URL 为绝对 URL
$url_parts = parse_url($url);
$base_url = $url_parts['scheme'] . '://' . $url_parts['host'];
if (isset($url_parts['port'])) {
$base_url .= ':' . $url_parts['port'];
}

if (!empty($favicon)) {
$favicon = $this->resolve_url($favicon, $base_url, $url);
} else {
// 最后尝试默认的 favicon.ico
$favicon = $base_url . '/favicon.ico';
}

return array(
'title' => sanitize_text_field($title),
'description' => sanitize_text_field($description),
'ico_url' => esc_url_raw($favicon)
);
}

/**
* 解析相对 URL 为绝对 URL
*
* @param string $url 要解析的 URL
* @param string $base_url 基础域名
* @param string $page_url 页面完整 URL
* @return string 解析后的绝对 URL
*/
private function resolve_url($url, $base_url, $page_url) {
// 已经是绝对 URL
if (preg_match('/^https?:\/\//i', $url)) {
return $url;
}

// 协议相对 URL (//example.com/path)
if (strpos($url, '//') === 0) {
return 'https:' . $url;
}

// 绝对路径 (/path/to/file)
if (strpos($url, '/') === 0) {
return $base_url . $url;
}

// 相对路径，相对于当前页面
$page_path = dirname($page_url);
return rtrim($page_path, '/') . '/' . $url;
}

public function add_admin_menu() {
    // 主菜单
    add_menu_page(
        __('友链申请', 'friend-link-application'),
        __('友链申请', 'friend-link-application'),
        'manage_links',
        'friend-link-applications',
        array($this, 'render_admin_page'),
        'dashicons-admin-links',
        30
    );
    
    // 设置页面
    add_submenu_page(
        'friend-link-applications',
        __('友链设置', 'friend-link-application'),
        __('设置', 'friend-link-application'),
        'manage_options',
        'friend-link-settings',
        array($this, 'render_settings_page')
    );
}

/**
 * 渲染设置页面
 */
public function render_settings_page() {
    if (!current_user_can('manage_options')) {
        wp_die(__('您没有足够的权限访问此页面。'));
    }
    
    // 保存设置
    if (isset($_POST['fla_save_settings']) && check_admin_referer('fla_settings_nonce')) {
        $options = array(
            'enable_captcha' => !empty($_POST['enable_captcha']),
            'require_approval' => !empty($_POST['require_approval']),
            'notify_admin' => !empty($_POST['notify_admin']),
            'notify_user' => !empty($_POST['notify_user']),
            'max_description_length' => absint($_POST['max_description_length']),
            'approval_email_subject' => sanitize_text_field($_POST['approval_email_subject']),
            'rejection_email_subject' => sanitize_text_field($_POST['rejection_email_subject']),
            'admin_email_subject' => sanitize_text_field($_POST['admin_email_subject']),
        );
        update_option('fla_settings', $options);
        echo '<div class="notice notice-success is-dismissible"><p>' . __('设置已保存。', 'friend-link-application') . '</p></div>';
    }
    
    $options = get_option('fla_settings', array());
    
    ?>
    <div class="wrap">
        <h1><?php _e('友链申请设置', 'friend-link-application'); ?></h1>
        
        <form method="post">
            <?php wp_nonce_field('fla_settings_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="enable_captcha"><?php _e('启用滑块验证码', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" id="enable_captcha" name="enable_captcha" value="1" <?php checked(!empty($options['enable_captcha']), true); ?>>
                        <p class="description"><?php _e('启用滑块验证以防止机器人提交申请', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="require_approval"><?php _e('需要审核', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" id="require_approval" name="require_approval" value="1" <?php checked(!empty($options['require_approval']), true); ?>>
                        <p class="description"><?php _e('新申请需要后台审核后才能显示', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="notify_admin"><?php _e('管理员通知', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" id="notify_admin" name="notify_admin" value="1" <?php checked(!empty($options['notify_admin']), true); ?>>
                        <p class="description"><?php _e('有新申请时发送邮件通知管理员', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="notify_user"><?php _e('申请人通知', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="checkbox" id="notify_user" name="notify_user" value="1" <?php checked(!empty($options['notify_user']), true); ?>>
                        <p class="description"><?php _e('审核结果邮件通知申请人', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="max_description_length"><?php _e('描述最大字符数', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="number" id="max_description_length" name="max_description_length" value="<?php echo esc_attr(!empty($options['max_description_length']) ? $options['max_description_length'] : 500); ?>" class="small-text" min="50" max="2000">
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="approval_email_subject"><?php _e('通过邮件主题', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="approval_email_subject" name="approval_email_subject" value="<?php echo esc_attr(!empty($options['approval_email_subject']) ? $options['approval_email_subject'] : __('【%s】您的友链申请已通过', 'friend-link-application')); ?>" class="regular-text">
                        <p class="description"><?php _e('使用 %s 表示网站名称', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="rejection_email_subject"><?php _e('拒绝邮件主题', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="rejection_email_subject" name="rejection_email_subject" value="<?php echo esc_attr(!empty($options['rejection_email_subject']) ? $options['rejection_email_subject'] : __('【%s】您的友链申请未通过', 'friend-link-application')); ?>" class="regular-text">
                        <p class="description"><?php _e('使用 %s 表示网站名称', 'friend-link-application'); ?></p>
                    </td>
                </tr>
                
                <tr>
                    <th scope="row">
                        <label for="admin_email_subject"><?php _e('新申请通知邮件主题', 'friend-link-application'); ?></label>
                    </th>
                    <td>
                        <input type="text" id="admin_email_subject" name="admin_email_subject" value="<?php echo esc_attr(!empty($options['admin_email_subject']) ? $options['admin_email_subject'] : __('【%s】新的友链申请', 'friend-link-application')); ?>" class="regular-text">
                        <p class="description"><?php _e('使用 %s 表示网站名称', 'friend-link-application'); ?></p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="fla_save_settings" class="button-primary" value="<?php _e('保存设置', 'friend-link-application'); ?>">
            </p>
        </form>
        
        <hr>
        
        <h2><?php _e('使用说明', 'friend-link-application'); ?></h2>
        <ul>
            <li><?php _e('在前端页面添加短代码 <code>[friend_link_form]</code> 显示申请表单', 'friend-link-application'); ?></li>
            <li><?php _e('在前端页面添加短代码 <code>[friend_links]</code> 显示友链列表', 'friend-link-application'); ?></li>
            <li><?php _e('使用小工具 "友链" 在侧边栏显示友链列表', 'friend-link-application'); ?></li>
            <li><?php _e('在「友链申请」菜单中管理申请和审核', 'friend-link-application'); ?></li>
        </ul>
        
        <hr>
        
        <p>
            <strong><?php _e('Friend Link Application', 'friend-link-application'); ?></strong> - 
            <?php printf(__('版本 %s', 'friend-link-application'), FLA_VERSION); ?>
        </p>
    </div>
    <?php
}
    
public function admin_enqueue_scripts($hook) {
	if ($hook !== 'toplevel_page_friend-link-applications') {
		return;
	}
	wp_enqueue_style('fla-admin-style', plugin_dir_url(__FILE__) . 'css/admin.css', array(), FLA_VERSION);
	wp_enqueue_script('fla-admin-script', plugin_dir_url(__FILE__) . 'js/admin.js', array('jquery'), FLA_VERSION, true);
	wp_localize_script('fla-admin-script', 'flaAdmin', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'admin_url' => admin_url('admin-post.php'),
		'nonce' => wp_create_nonce('fla_admin_nonce'),
		'edit_nonce' => wp_create_nonce('fla_action_edit'),
		'action' => 'fla_check_link_status',
		'site_url' => home_url(),
		'i18n' => array(
			'confirm_delete' => __('确定要删除这条申请吗？', 'friend-link-application'),
			'confirm_approve' => __('确定要批准这条申请吗？', 'friend-link-application'),
			'confirm_reject' => __('确定要拒绝这条申请吗？', 'friend-link-application'),
			'checking' => __('检测中...', 'friend-link-application'),
			'check_error' => __('检测失败', 'friend-link-application'),
			'status_ok' => __('正常', 'friend-link-application'),
			'status_error' => __('异常', 'friend-link-application'),
			'has_backlink' => __('已添加', 'friend-link-application'),
			'no_backlink' => __('未添加', 'friend-link-application'),
		),
	));
}
    
public function frontend_enqueue_scripts() {
    wp_enqueue_style('fla-frontend-style', plugin_dir_url(__FILE__) . 'css/frontend.css', array(), FLA_VERSION);
    wp_enqueue_script('fla-frontend-script', plugin_dir_url(__FILE__) . 'js/frontend.js', array('jquery'), FLA_VERSION, true);
    wp_localize_script('fla-frontend-script', 'flaFrontend', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('fla_frontend_nonce'),
        'submitting' => __('提交中...', 'friend-link-application'),
        'error' => __('提交失败，请稍后重试。', 'friend-link-application'),
    ));
}
    
    public function render_application_form() {
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/application-form.php';
        return ob_get_clean();
    }
    
    public function render_friend_links($atts) {
        $atts = shortcode_atts(array(
            'orderby' => 'name',
            'order'   => 'ASC',
            'limit'   => -1,
            'category' => '',
        ), $atts);
        
        $args = array(
            'orderby' => $atts['orderby'],
            'order' => $atts['order'],
            'limit' => intval($atts['limit']),
            'hide_invisible' => true,
        );
        
        if (!empty($atts['category'])) {
            $args['category_name'] = $atts['category'];
        }
        
        $links = get_bookmarks($args);
        
        if (empty($links)) {
            return '<p class="fla-no-links">' . __('暂无友情链接', 'friend-link-application') . '</p>';
        }
        
        $output = '<div class="fla-links-list">';
        
        foreach ($links as $link) {
            $output .= '<div class="fla-link-item">';
            $output .= '<a href="' . esc_url($link->link_url) . '" target="_blank" rel="noopener">';
            
            if (!empty($link->link_image)) {
                $output .= '<img src="' . esc_url($link->link_image) . '" alt="' . esc_attr($link->link_name) . '" class="fla-link-logo">';
            }
            
            $output .= '<span class="fla-link-name">' . esc_html($link->link_name) . '</span>';
            $output .= '</a>';
            
            if (!empty($link->link_description)) {
                $output .= '<p class="fla-link-desc">' . esc_html($link->link_description) . '</p>';
            }
            
            $output .= '</div>';
        }
        
        $output .= '</div>';
        
        return $output;
    }
    
/**
 * AJAX 提交申请
 */
public function ajax_submit_application() {
    // 验证 nonce
    check_ajax_referer('fla_frontend_nonce', 'nonce');
    
    // 获取选项
    $options = get_option('fla_settings', array());
    
    // 速率限制检查
    $rate_limit_key = 'fla_rate_limit_' . $this->get_client_ip();
    $rate_limit = get_transient($rate_limit_key);
    
    if ($rate_limit !== false) {
        wp_send_json_error(array('message' => __('提交过于频繁，请稍后再试。', 'friend-link-application')));
    }
    
    // 设置速率限制（每分钟最多 3 次）
    set_transient($rate_limit_key, 1, 60);

    global $wpdb;

    // 获取并验证数据
    $site_name = sanitize_text_field(wp_unslash($_POST['site_name'] ?? ''));
    $site_url = esc_url_raw($_POST['site_url'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    $logo_url = !empty($_POST['logo_url']) ? esc_url_raw($_POST['logo_url']) : '';
    $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));

    // 基本验证
    if (empty($site_name) || empty($site_url) || empty($email)) {
        wp_send_json_error(array('message' => __('请填写所有必填项。', 'friend-link-application')));
    }

    // 验证站点名称长度
    if (mb_strlen($site_name, 'UTF-8') > 255) {
        wp_send_json_error(array('message' => __('网站名称过长。', 'friend-link-application')));
    }
    
    // 验证 URL
    if (!filter_var($site_url, FILTER_VALIDATE_URL)) {
        wp_send_json_error(array('message' => __('请输入有效的网站地址。', 'friend-link-application')));
    }

    // 验证邮箱
    if (!is_email($email)) {
        wp_send_json_error(array('message' => __('请输入有效的邮箱地址。', 'friend-link-application')));
    }
    
    // 验证描述长度
    $max_length = !empty($options['max_description_length']) ? intval($options['max_description_length']) : 500;
    if (mb_strlen($description, 'UTF-8') > $max_length) {
        wp_send_json_error(array('message' => sprintf(__('网站介绍不能超过 %d 个字符。', 'friend-link-application'), $max_length)));
    }
    
    // 验证 URL 协议（只允许 http 和 https）
    $parsed_url = parse_url($site_url);
    if (!isset($parsed_url['scheme']) || !in_array($parsed_url['scheme'], array('http', 'https'))) {
        wp_send_json_error(array('message' => __('网站地址必须以 http:// 或 https:// 开头。', 'friend-link-application')));
    }

    // 检查重复申请（待审核）
    $existing = $wpdb->get_row($wpdb->prepare(
        "SELECT id FROM $this->table_name WHERE (site_url = %s OR email = %s) AND status = 'pending'",
        $site_url, $email
    ));

    if ($existing) {
        wp_send_json_error(array('message' => __('该网址或邮箱已有待审核的申请。', 'friend-link-application')));
    }
    
    // 检查是否已通过（避免重复申请）
    $already_approved = $wpdb->get_row($wpdb->prepare(
        "SELECT id FROM $this->table_name WHERE site_url = %s AND status = 'approved'",
        $site_url
    ));
    
    if ($already_approved) {
        wp_send_json_error(array('message' => __('该网站已经是友链合作伙伴。', 'friend-link-application')));
    }

    // 插入数据
    $result = $wpdb->insert(
        $this->table_name,
        array(
            'site_name' => $site_name,
            'site_url' => $site_url,
            'email' => $email,
            'logo_url' => $logo_url,
            'description' => $description,
            'status' => 'pending',
            'submitted_at' => current_time('mysql'),
        ),
        array('%s', '%s', '%s', '%s', '%s', '%s', '%s')
    );

    if ($result === false) {
        wp_send_json_error(array('message' => __('数据库错误，请稍后重试。', 'friend-link-application')));
    }

    $application_id = $wpdb->insert_id;
    
    // 发送管理员通知
    if (!empty($options['notify_admin'])) {
        $this->send_admin_notification($application_id, $site_name, $site_url, $email);
    }

    wp_send_json_success(array('message' => __('申请提交成功！我们会尽快审核并通知您。', 'friend-link-application')));
}

/**
 * 获取客户端 IP 地址
 */
private function get_client_ip() {
    $ip = '';
    
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    
    return sanitize_text_field($ip);
}

/**
 * AJAX 检查重复
 */
public function ajax_check_duplicate() {
    check_ajax_referer('fla_frontend_nonce', 'nonce');
    
    global $wpdb;
    
    $site_url = esc_url_raw($_POST['site_url'] ?? '');
    $email = sanitize_email($_POST['email'] ?? '');
    
    if (empty($site_url) && empty($email)) {
        wp_send_json_success(array('duplicate' => false));
    }
    
    $query = "SELECT id, status FROM $this->table_name WHERE 1=0";
    $params = array();
    
    if (!empty($site_url)) {
        $query .= " OR site_url = %s";
        $params[] = $site_url;
    }
    
    if (!empty($email)) {
        $query .= " OR email = %s";
        $params[] = $email;
    }
    
    $existing = $wpdb->get_row($wpdb->prepare($query, $params));
    
    if ($existing) {
        wp_send_json_success(array(
            'duplicate' => true,
            'status' => $existing->status
        ));
    }
    
    wp_send_json_success(array('duplicate' => false));
}

/**
 * AJAX 友链状态检测
 */
public function ajax_check_link_status() {
    // 验证 nonce
    check_ajax_referer('fla_admin_nonce', 'nonce');
    
    // 验证权限
    if (!current_user_can('manage_options') && !current_user_can('manage_links')) {
        wp_send_json_error(array('message' => '权限不足'));
    }
    
    $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : '';
    $our_url = isset($_POST['our_url']) ? esc_url_raw($_POST['our_url']) : '';
    
    if (empty($url)) {
        wp_send_json_error(array('message' => '请提供要检测的网址'));
    }
    
    $result = $this->check_website_status($url, $our_url);
    
    wp_send_json_success($result);
}
    
    private function send_admin_notification($application_id, $site_name, $site_url, $email) {
        $admin_email = get_option('admin_email');
        $site_name_blog = get_bloginfo('name');
        $subject = sprintf(__('【%s】新的友情链接申请', 'friend-link-application'), $site_name_blog);
        
        add_filter('wp_mail_content_type', array($this, 'set_html_mail_content_type'));
        
        $email_content = $this->get_admin_notification_template(array(
            'site_name' => $site_name_blog,
            'site_url' => home_url(),
            'application' => (object)array(
                'site_name' => $site_name,
                'site_url' => $site_url,
                'email' => $email,
            ),
        ));
        
        wp_mail($admin_email, $subject, $email_content);
        
        remove_filter('wp_mail_content_type', array($this, 'set_html_mail_content_type'));
    }
    
    public function set_html_mail_content_type() {
        return 'text/html';
    }
    
private function get_admin_notification_template($data) {
$theme_color = '#41B883';
$bg_color = '#f5f5f5';
$card_bg = '#ffffff';
$text_color = '#333333';
$text_secondary = '#666666';
$border_color = '#e0e0e0';

// 获取当前站点信息（通过 API 方式获取网站元数据）
$site_url = home_url();
$site_metadata = $this->fetch_website_metadata($site_url);

// 解析网站名称和副标题
$full_site_name = $site_metadata['title'] ?: get_bloginfo('name');
$site_description = $site_metadata['description'] ?: get_bloginfo('description');
$logo_url = $site_metadata['ico_url'] ?: get_option('siteurl') . '/favicon.ico';

// 如果网站名称包含 " - "，分割为主标题和副标题
$site_name = $full_site_name;
$pos = strpos($full_site_name, ' - ');
if ($pos !== false) {
$site_name = trim(substr($full_site_name, 0, $pos));
$site_description_from_title = trim(substr($full_site_name, $pos + 3));
// 只有在有副标题内容时才使用
if (empty($site_description) && !empty($site_description_from_title)) {
$site_description = $site_description_from_title;
}
}

$application = $data['application'];
$admin_url = admin_url('admin.php?page=friend-link-applications');
        
        ob_start();
        include plugin_dir_path(__FILE__) . 'templates/email-admin.php';
        return ob_get_clean();
    }
    
    public function handle_approve() {
        if (!current_user_can('manage_links')) {
            wp_die(__('权限不足。', 'friend-link-application'));
        }
        
        check_admin_referer('fla_action_approve', 'fla_nonce');
        
        $id = intval($_POST['fla_id'] ?? 0);
        
        global $wpdb;
        $application = $wpdb->get_row($wpdb->prepare("SELECT * FROM $this->table_name WHERE id = %d", $id));
        
        if (!$application) {
            wp_die(__('申请不存在。', 'friend-link-application'));
        }
        
        $this->do_approve_application($application);
        
        wp_redirect(admin_url('admin.php?page=friend-link-applications&message=approve'));
        exit;
    }
    
    public function handle_reject() {
        if (!current_user_can('manage_links')) {
            wp_die(__('权限不足。', 'friend-link-application'));
        }
        
        check_admin_referer('fla_action_reject', 'fla_nonce');
        
        $id = intval($_POST['fla_id'] ?? 0);
        $review_note = sanitize_textarea_field($_POST['fla_review_note'] ?? '');
        
        global $wpdb;
        $application = $wpdb->get_row($wpdb->prepare("SELECT * FROM $this->table_name WHERE id = %d", $id));
        
        if (!$application) {
            wp_die(__('申请不存在。', 'friend-link-application'));
        }
        
        $this->do_reject_application($application, $review_note);
        
        wp_redirect(admin_url('admin.php?page=friend-link-applications&message=reject'));
        exit;
    }
    
    public function handle_delete() {
        if (!current_user_can('manage_links')) {
            wp_die(__('权限不足。', 'friend-link-application'));
        }
        
        check_admin_referer('fla_action_delete', 'fla_nonce');
        
        $id = intval($_POST['fla_id'] ?? 0);
        
        global $wpdb;
        
        // 获取申请信息，检查是否有关联的链接
        $application = $wpdb->get_row($wpdb->prepare("SELECT * FROM $this->table_name WHERE id = %d", $id));
        
        if ($application && !empty($application->link_id)) {
            // 设置标志位，防止循环同步
            $this->is_internal_action = true;
            wp_delete_link($application->link_id);
            $this->is_internal_action = false;
        }
        
        // 删除申请记录
        $wpdb->delete($this->table_name, array('id' => $id), array('%d'));
        
        wp_redirect(admin_url('admin.php?page=friend-link-applications&message=delete'));
        exit;
    }
    
    public function handle_edit() {
        if (!current_user_can('manage_links')) {
            wp_die(__('权限不足。', 'friend-link-application'));
        }
        
        check_admin_referer('fla_action_edit', 'fla_nonce');
        
        $id = intval($_POST['fla_id'] ?? 0);
        
        global $wpdb;
        $application = $wpdb->get_row($wpdb->prepare("SELECT * FROM $this->table_name WHERE id = %d", $id));
        
        if (!$application) {
            wp_die(__('申请不存在。', 'friend-link-application'));
        }
        
        $site_name = sanitize_text_field($_POST['fla_site_name'] ?? '');
        $site_url = esc_url_raw($_POST['fla_site_url'] ?? '');
        $email = sanitize_email($_POST['fla_email'] ?? '');
        $logo_url = esc_url_raw($_POST['fla_logo_url'] ?? '');
        $description = sanitize_textarea_field($_POST['fla_description'] ?? '');
        
        if (empty($site_name) || empty($site_url) || empty($email)) {
            wp_die(__('请填写所有必填项。', 'friend-link-application'));
        }
        
        $wpdb->update(
            $this->table_name,
            array(
                'site_name' => $site_name,
                'site_url' => $site_url,
                'email' => $email,
                'logo_url' => $logo_url,
                'description' => $description,
            ),
            array('id' => $id),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
        
        if ($application->status === 'approved' && $application->link_id) {
            $link_data = array(
                'link_id' => $application->link_id,
                'link_url' => $site_url,
                'link_name' => $site_name,
                'link_description' => $description,
                'link_target' => '_blank',
            );
            
            if (!empty($logo_url)) {
                $link_data['link_image'] = $logo_url;
            }
            
            // 设置标志位，防止循环同步
            $this->is_internal_action = true;
            wp_update_link($link_data);
            $this->is_internal_action = false;
        }
        
        wp_redirect(admin_url('admin.php?page=friend-link-applications&message=edit'));
        exit;
    }
    
    private function do_approve_application($application) {
        global $wpdb;
        
        $link_data = array(
            'link_url' => $application->site_url,
            'link_name' => $application->site_name,
            'link_description' => $application->description,
            'link_target' => '_blank',
            'link_visible' => 'Y',
        );
        
        if (!empty($application->logo_url)) {
            $link_data['link_image'] = $application->logo_url;
        }
        
        // 设置标志位，防止循环同步
        $this->is_internal_action = true;
        $link_id = wp_insert_link($link_data);
        $this->is_internal_action = false;
        
        if (is_wp_error($link_id) || $link_id === 0) {
            wp_die(__('添加链接失败。', 'friend-link-application'));
        }
        
        $wpdb->update(
            $this->table_name,
            array(
                'status' => 'approved',
                'reviewed_at' => current_time('mysql'),
                'reviewer_id' => get_current_user_id(),
                'link_id' => $link_id,
            ),
            array('id' => $application->id),
            array('%s', '%s', '%d', '%d'),
            array('%d')
        );
        
        $this->send_result_email($application, 'approved');
    }
    
    private function do_reject_application($application, $review_note = '') {
        global $wpdb;
        
        $wpdb->update(
            $this->table_name,
            array(
                'status' => 'rejected',
                'reviewed_at' => current_time('mysql'),
                'reviewer_id' => get_current_user_id(),
                'review_note' => $review_note,
            ),
            array('id' => $application->id),
            array('%s', '%s', '%d', '%s'),
            array('%d')
        );
        
        $this->send_result_email($application, 'rejected', $review_note);
    }
    
    private function send_result_email($application, $status, $note = '') {
        $site_name = get_bloginfo('name');
        $site_url = home_url();
        
        add_filter('wp_mail_content_type', array($this, 'set_html_mail_content_type'));
        
        if ($status === 'approved') {
            $subject = sprintf(__('【%s】您的友情链接申请已通过', 'friend-link-application'), $site_name);
        } else {
            $subject = sprintf(__('【%s】您的友情链接申请未通过', 'friend-link-application'), $site_name);
        }
        
        $email_content = $this->get_email_template($status, array(
            'site_name' => $site_name,
            'site_url' => $site_url,
            'application' => $application,
            'note' => $note,
        ));
        
        wp_mail($application->email, $subject, $email_content);
        
        remove_filter('wp_mail_content_type', array($this, 'set_html_mail_content_type'));
    }
    
private function get_email_template($type, $data) {
$theme_color = '#41B883';
$bg_color = '#f5f5f5';
$card_bg = '#ffffff';
$text_color = '#333333';
$text_secondary = '#666666';
$border_color = '#e0e0e0';

// 获取当前站点信息（通过 API 方法获取网站元数据）
$site_url = home_url();
$site_metadata = $this->fetch_website_metadata($site_url);

// 解析网站名称和副标题
$full_site_name = $site_metadata['title'] ?: get_bloginfo('name');
$site_description = $site_metadata['description'] ?: get_bloginfo('description');
$logo_url = $site_metadata['ico_url'] ?: get_option('siteurl') . '/favicon.ico';

// 如果网站名称包含 " - "，分割为主标题和副标题
$site_name = $full_site_name;
$pos = strpos($full_site_name, ' - ');
if ($pos !== false) {
$site_name = trim(substr($full_site_name, 0, $pos));
$site_description_from_title = trim(substr($full_site_name, $pos + 3));
// 只有在有副标题内容时才使用
if (empty($site_description) && !empty($site_description_from_title)) {
$site_description = $site_description_from_title;
}
}

$application = $data['application'];
$note = $data['note'] ?? '';
        $application = $data['application'];
        $note = $data['note'] ?? '';
        
        ob_start();
        
        if ($type === 'approved') {
            include plugin_dir_path(__FILE__) . 'templates/email-approved.php';
        } else {
            include plugin_dir_path(__FILE__) . 'templates/email-rejected.php';
        }
        
        return ob_get_clean();
    }
    
    /**
     * 双向同步：WordPress 链接删除时同步删除申请记录
     */
    public function sync_on_link_delete($link_id) {
        // 防止循环同步
        if ($this->is_internal_action) {
            return;
        }
        
        global $wpdb;
        $wpdb->delete(
            $this->table_name,
            array('link_id' => $link_id),
            array('%d')
        );
    }
    
    /**
     * 双向同步：WordPress 链接添加时同步添加申请记录
     */
    public function sync_on_link_add($link_id) {
        // 防止循环同步
        if ($this->is_internal_action) {
            return;
        }
        
        global $wpdb;
        
        // 检查是否已存在相同 link_id 的申请
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id FROM $this->table_name WHERE link_id = %d",
            $link_id
        ));
        
        if ($existing) {
            return; // 已存在，不重复添加
        }
        
        // 通过 link_id 获取链接数据
        $link = get_bookmark($link_id);
        if (!$link) {
            return;
        }
        
        // 根据链接可见性决定状态：私密 = pending，公开 = approved
        $status = ($link->link_visible === 'N') ? 'pending' : 'approved';
        
        $wpdb->insert(
            $this->table_name,
            array(
                'site_name' => $link->link_name,
                'site_url' => $link->link_url,
                'email' => get_option('admin_email'),
                'logo_url' => $link->link_image ?? '',
                'description' => $link->link_description ?? '',
                'status' => $status,
                'submitted_at' => current_time('mysql'),
                'reviewed_at' => ($status === 'approved') ? current_time('mysql') : null,
                'reviewer_id' => get_current_user_id(),
                'link_id' => $link_id,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d')
        );
    }
    
    /**
     * 双向同步：WordPress 链接编辑时同步更新申请信息
     * 特别处理：私密链接 = pending，公开链接 = approved
     */
    public function sync_on_link_edit($link_id) {
        // 防止循环同步
        if ($this->is_internal_action) {
            return;
        }
        
        global $wpdb;
        
        // 查找关联的申请记录
        $application = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $this->table_name WHERE link_id = %d",
            $link_id
        ));
        
        if (!$application) {
            return; // 没有关联的申请记录
        }
        
        // 通过 link_id 获取最新链接数据
        $link = get_bookmark($link_id);
        if (!$link) {
            return;
        }
        
        // 更新申请信息
        $update_data = array(
            'site_name' => $link->link_name,
            'site_url' => $link->link_url,
            'logo_url' => $link->link_image ?? '',
            'description' => $link->link_description ?? '',
        );
        
        // 处理可见性变化：私密 = pending，公开 = approved
        $new_status = ($link->link_visible === 'N') ? 'pending' : 'approved';
        
        // 状态变化时更新审核信息
        if ($new_status !== $application->status) {
            $update_data['status'] = $new_status;
            
            if ($new_status === 'approved') {
                $update_data['reviewed_at'] = current_time('mysql');
                $update_data['reviewer_id'] = get_current_user_id();
            } else {
                $update_data['reviewed_at'] = null;
                $update_data['reviewer_id'] = null;
            }
        }
        
        $wpdb->update(
            $this->table_name,
            $update_data,
            array('id' => $application->id),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d'),
            array('%d')
        );
    }
    
    public function render_admin_page() {
        global $wpdb;
        
        $stats = array(
            'total' => $wpdb->get_var("SELECT COUNT(*) FROM $this->table_name"),
            'pending' => $wpdb->get_var("SELECT COUNT(*) FROM $this->table_name WHERE status = 'pending'"),
            'approved' => $wpdb->get_var("SELECT COUNT(*) FROM $this->table_name WHERE status = 'approved'"),
            'rejected' => $wpdb->get_var("SELECT COUNT(*) FROM $this->table_name WHERE status = 'rejected'"),
        );
        
        $status_filter = sanitize_text_field($_GET['status'] ?? 'all');
        $search = sanitize_text_field($_GET['s'] ?? '');
        
        $where = '1=1';
        if ($status_filter !== 'all') {
            $where .= $wpdb->prepare(' AND status = %s', $status_filter);
        }
        if (!empty($search)) {
            $where .= $wpdb->prepare(' AND (site_name LIKE %s OR site_url LIKE %s OR email LIKE %s)', 
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%',
                '%' . $wpdb->esc_like($search) . '%'
            );
        }
        
        $per_page = 20;
        $page = max(1, intval($_GET['paged'] ?? 1));
        $offset = ($page - 1) * $per_page;
        $total_items = $wpdb->get_var("SELECT COUNT(*) FROM $this->table_name WHERE $where");
        $total_pages = ceil($total_items / $per_page);
        
        $applications = $wpdb->get_results(
            "SELECT a.*, u.user_login as reviewer_name 
            FROM $this->table_name a 
            LEFT JOIN {$wpdb->users} u ON a.reviewer_id = u.ID 
            WHERE $where 
            ORDER BY submitted_at DESC 
            LIMIT $per_page OFFSET $offset"
        );
        
        include plugin_dir_path(__FILE__) . 'templates/admin-page.php';
    }
}

// 初始化插件
new Friend_Link_Application();

// 小工具类
class FLA_Links_Widget extends WP_Widget {
    
    public function __construct() {
        parent::__construct(
            'fla_links_widget',
            __('友情链接', 'friend-link-application'),
            array(
                'description' => __('显示友情链接列表，支持申请按钮', 'friend-link-application'),
            )
        );
    }
    
    public function widget($args, $instance) {
        $title = apply_filters('widget_title', $instance['title'] ?? __('友情链接', 'friend-link-application'));
        $description = $instance['description'] ?? '';
        $apply_url = $instance['apply_url'] ?? '';
        $apply_text = $instance['apply_text'] ?? __('申请友链', 'friend-link-application');
        $apply_new_window = !empty($instance['apply_new_window']);
        $limit = intval($instance['limit'] ?? 20);
        
        $links = get_bookmarks(array(
            'orderby' => 'name',
            'order' => 'ASC',
            'limit' => $limit,
            'hide_invisible' => true,
        ));
        
        echo $args['before_widget'];
        
        echo '<div class="fl-links-widget-wrapper">';
        
        // 头部
        echo '<div class="fl-links-widget-header">';
        echo '<div class="fl-links-widget-title-wrap">';
        
        // SVG 图标
        echo '<svg class="fl-links-widget-icon" viewBox="0 0 48 48" aria-hidden="true">';
        echo '<rect x="7" y="31" fill="#00BCD4" width="10" height="10"></rect>';
        echo '<path fill="#00BCD4" d="M35.3,19.3l-5.6-5.6c-0.4-0.4-0.4-1,0-1.4l5.6-5.6c0.4-0.4,1-0.4,1.4,0l5.6,5.6c0.4,0.4,0.4,1,0,1.4 l-5.6,5.6C36.3,19.7,35.7,19.7,35.3,19.3z"></path>';
        echo '<circle fill="#3F51B5" cx="12" cy="13" r="6"></circle>';
        echo '<circle fill="#448AFF" cx="36" cy="36" r="6"></circle>';
        echo '<g fill="#90A4AE"><rect x="11" y="24" width="2" height="5"></rect><polygon points="12,21 9,25 15,25"></polygon></g>';
        echo '<g fill="#90A4AE"><rect x="20" y="12" width="5" height="2"></rect><polygon points="28,13 24,10 24,16"></polygon></g>';
        echo '<g fill="#90A4AE"><rect x="35" y="21" width="2" height="5"></rect><polygon points="36,29 39,25 33,25"></polygon></g>';
        echo '</svg>';
        
        // 标题
        echo '<span class="fl-links-widget-title">' . esc_html($title) . '</span>';
        
        // 描述
        if ($description) {
            echo '<span class="fl-links-widget-subtitle">' . esc_html($description) . '</span>';
        }
        
        echo '</div>'; // .fl-links-widget-title-wrap
        
        // 申请链接
        if ($apply_url) {
            $target = $apply_new_window ? ' target="_blank" rel="noopener"' : '';
            echo '<a class="fl-links-widget-apply" href="' . esc_url($apply_url) . '"' . $target . '>' . esc_html($apply_text) . '</a>';
        }
        
        echo '</div>'; // .fl-links-widget-header
        
        // 链接列表
        echo '<div class="fl-links-widget-body">';
        
        if (!empty($links)) {
            foreach ($links as $link) {
                echo '<a class="fl-links-widget-item" href="' . esc_url($link->link_url) . '" target="_blank" rel="noopener">';
                echo '<span class="fl-links-widget-item-name">' . esc_html($link->link_name) . '</span>';
                echo '</a>';
            }
        } else {
            echo '<span class="fl-links-widget-empty">' . __('暂无友情链接', 'friend-link-application') . '</span>';
        }
        
        echo '</div>'; // .fl-links-widget-body
        echo '</div>'; // .fl-links-widget-wrapper
        
        echo $args['after_widget'];
    }
    
    public function form($instance) {
        $title = $instance['title'] ?? '';
        $description = $instance['description'] ?? '';
        $apply_url = $instance['apply_url'] ?? '';
        $apply_text = $instance['apply_text'] ?? __('申请友链', 'friend-link-application');
        $apply_new_window = !empty($instance['apply_new_window']);
        $limit = $instance['limit'] ?? 20;
        ?>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('title')); ?>"><?php _e('标题：', 'friend-link-application'); ?></label>
            <input type="text" id="<?php echo esc_attr($this->get_field_id('title')); ?>" name="<?php echo esc_attr($this->get_field_name('title')); ?>" value="<?php echo esc_attr($title); ?>" class="widefat">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('description')); ?>"><?php _e('描述文字：', 'friend-link-application'); ?></label>
            <input type="text" id="<?php echo esc_attr($this->get_field_id('description')); ?>" name="<?php echo esc_attr($this->get_field_name('description')); ?>" value="<?php echo esc_attr($description); ?>" class="widefat" placeholder="<?php esc_attr_e('例如：排名不分先后', 'friend-link-application'); ?>">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('apply_url')); ?>"><?php _e('申请友链地址：', 'friend-link-application'); ?></label>
            <input type="url" id="<?php echo esc_attr($this->get_field_id('apply_url')); ?>" name="<?php echo esc_attr($this->get_field_name('apply_url')); ?>" value="<?php echo esc_attr($apply_url); ?>" class="widefat">
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('apply_text')); ?>"><?php _e('申请按钮文字：', 'friend-link-application'); ?></label>
            <input type="text" id="<?php echo esc_attr($this->get_field_id('apply_text')); ?>" name="<?php echo esc_attr($this->get_field_name('apply_text')); ?>" value="<?php echo esc_attr($apply_text); ?>" class="widefat">
        </p>
        <p>
            <input type="checkbox" id="<?php echo esc_attr($this->get_field_id('apply_new_window')); ?>" name="<?php echo esc_attr($this->get_field_name('apply_new_window')); ?>" value="1"<?php checked($apply_new_window); ?>>
            <label for="<?php echo esc_attr($this->get_field_id('apply_new_window')); ?>"><?php _e('新窗口打开申请页面', 'friend-link-application'); ?></label>
        </p>
        <p>
            <label for="<?php echo esc_attr($this->get_field_id('limit')); ?>"><?php _e('显示数量：', 'friend-link-application'); ?></label>
            <input type="number" id="<?php echo esc_attr($this->get_field_id('limit')); ?>" name="<?php echo esc_attr($this->get_field_name('limit')); ?>" value="<?php echo esc_attr($limit); ?>" class="small-text" min="1" max="100">
        </p>
        <?php
    }
    
    public function update($new_instance, $old_instance) {
        return array(
            'title' => sanitize_text_field($new_instance['title'] ?? ''),
            'description' => sanitize_text_field($new_instance['description'] ?? ''),
            'apply_url' => esc_url_raw($new_instance['apply_url'] ?? ''),
            'apply_text' => sanitize_text_field($new_instance['apply_text'] ?? __('申请友链', 'friend-link-application')),
            'apply_new_window' => !empty($new_instance['apply_new_window']) ? 1 : 0,
            'limit' => intval($new_instance['limit'] ?? 20),
        );
    }
}