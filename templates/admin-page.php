<?php
/**
 * 后台管理页面模板
 */
defined('ABSPATH') || exit;

// 获取当前页面URL用于构建链接
$current_url = remove_query_arg(array('message', 'fla_action', 'id', '_wpnonce'));
?>

<div class="wrap fla-admin-wrap">
    <h1><?php _e('友情链接申请管理', 'friend-link-application'); ?></h1>
    
    <?php if (isset($_GET['message'])): ?>
        <?php 
        $messages = array(
            'approve' => __('申请已批准，已添加到链接列表。', 'friend-link-application'),
            'reject' => __('申请已拒绝，已发送通知邮件。', 'friend-link-application'),
            'delete' => __('申请已删除。', 'friend-link-application'),
            'edit' => __('申请已更新。', 'friend-link-application'),
        );
        $msg = $messages[$_GET['message']] ?? '';
        if ($msg):
        ?>
        <div class="notice notice-success is-dismissible">
            <p><?php echo esc_html($msg); ?></p>
        </div>
        <?php endif; ?>
    <?php endif; ?>
    
    <!-- 统计卡片 -->
    <div class="fla-stats">
        <div class="fla-stat-card fla-stat-pending">
            <div class="fla-stat-number"><?php echo intval($stats['pending']); ?></div>
            <div class="fla-stat-label"><?php _e('待审核', 'friend-link-application'); ?></div>
        </div>
        <div class="fla-stat-card fla-stat-approved">
            <div class="fla-stat-number"><?php echo intval($stats['approved']); ?></div>
            <div class="fla-stat-label"><?php _e('已通过', 'friend-link-application'); ?></div>
        </div>
        <div class="fla-stat-card fla-stat-rejected">
            <div class="fla-stat-number"><?php echo intval($stats['rejected']); ?></div>
            <div class="fla-stat-label"><?php _e('已拒绝', 'friend-link-application'); ?></div>
        </div>
        <div class="fla-stat-card fla-stat-total">
            <div class="fla-stat-number"><?php echo intval($stats['total']); ?></div>
            <div class="fla-stat-label"><?php _e('总计', 'friend-link-application'); ?></div>
        </div>
    </div>
    
    <!-- 筛选和搜索 -->
    <div class="fla-filters">
        <?php 
        $status_labels = array(
            'all' => __('全部', 'friend-link-application'),
            'pending' => __('待审核', 'friend-link-application'),
            'approved' => __('已通过', 'friend-link-application'),
            'rejected' => __('已拒绝', 'friend-link-application'),
        );
        foreach ($status_labels as $status => $label): 
            $url = add_query_arg('status', $status, $current_url);
            $current = ($status_filter === $status) ? 'current' : '';
        ?>
            <a href="<?php echo esc_url($url); ?>" class="<?php echo esc_attr($current); ?>">
                <?php echo esc_html($label); ?>
            </a>
        <?php endforeach; ?>
        
        <form class="fla-search-form" method="get">
            <input type="hidden" name="page" value="friend-link-applications">
            <input type="hidden" name="status" value="<?php echo esc_attr($status_filter); ?>">
            <input type="text" name="s" value="<?php echo esc_attr($search); ?>" 
                   placeholder="<?php esc_attr_e('搜索网站/邮箱...', 'friend-link-application'); ?>">
            <button type="submit"><?php _e('搜索', 'friend-link-application'); ?></button>
        </form>
    </div>
    
<!-- 申请列表 -->
<div class="fla-table-wrap">
<?php if (empty($applications)): ?>
<div class="fla-empty">
<div class="fla-empty-icon">📭</div>
<p><?php _e('暂无申请记录', 'friend-link-application'); ?></p>
</div>
<?php else: ?>
<div class="fla-table-scroll">
<table class="fla-table">
<thead>
<tr>
<th><?php _e('网站信息', 'friend-link-application'); ?></th>
<th><?php _e('联系邮箱', 'friend-link-application'); ?></th>
<th><?php _e('提交时间', 'friend-link-application'); ?></th>
<th><?php _e('状态', 'friend-link-application'); ?></th>
<th><?php _e('检测状态', 'friend-link-application'); ?></th>
<th><?php _e('回链情况', 'friend-link-application'); ?></th>
<th><?php _e('操作', 'friend-link-application'); ?></th>
</tr>
</thead>
                <tbody>
                    <?php foreach ($applications as $app): 
                        $status_classes = array(
                            'pending' => 'fla-status-pending',
                            'approved' => 'fla-status-approved',
                            'rejected' => 'fla-status-rejected',
                        );
                        $status_labels = array(
                            'pending' => __('待审核', 'friend-link-application'),
                            'approved' => __('已通过', 'friend-link-application'),
                            'rejected' => __('已拒绝', 'friend-link-application'),
                        );
                        
                        // 详情数据
                        $detail_data = array(
                            'site_name' => $app->site_name,
                            'site_url' => $app->site_url,
                            'email' => $app->email,
                            'logo_url' => $app->logo_url,
                            'description' => $app->description,
                            'submitted_at' => mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $app->submitted_at),
                            'status' => $app->status,
                            'status_label' => $status_labels[$app->status] ?? $app->status,
                            'reviewed_at' => $app->reviewed_at ? mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $app->reviewed_at) : null,
                            'reviewer_name' => $app->reviewer_name,
                            'review_note' => $app->review_note,
                        );
                    ?>
                        <tr>
                            <td>
                                <div class="fla-site-info">
                                    <?php if (!empty($app->logo_url)): ?>
                                        <img src="<?php echo esc_url($app->logo_url); ?>" 
                                             alt="<?php echo esc_attr($app->site_name); ?>" 
                                             class="fla-site-logo"
                                             onerror="this.outerHTML='<div class=\'fla-site-logo fla-no-logo\'>Logo</div>'">
                                    <?php else: ?>
                                        <div class="fla-site-logo fla-no-logo">Logo</div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo esc_html($app->site_name); ?></strong><br>
                                        <a href="<?php echo esc_url($app->site_url); ?>" target="_blank" rel="noopener">
                                            <?php echo esc_html(wp_parse_url($app->site_url, PHP_URL_HOST) ?: $app->site_url); ?>
                                        </a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <a href="mailto:<?php echo esc_attr($app->email); ?>">
                                    <?php echo esc_html($app->email); ?>
                                </a>
                            </td>
                            <td>
                                <?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $app->submitted_at)); ?>
                            </td>
<td>
<span class="fla-status <?php echo esc_attr($status_classes[$app->status] ?? ''); ?>">
<?php echo esc_html($status_labels[$app->status] ?? $app->status); ?>
</span>
</td>
<td class="fla-check-status">
<button type="button" class="button fla-btn-check" data-id="<?php echo $app->id; ?>" data-url="<?php echo esc_attr($app->site_url); ?>"><?php _e('检测', 'friend-link-application'); ?></button>
<span class="fla-check-text"></span>
</td>
<td class="fla-backlink-status">
<span class="fla-backlink-result">-</span>
</td>
<td>
<div class="fla-actions">
<!-- 详情按钮 -->
<button type="button" class="button fla-btn-view"
data-detail='<?php echo esc_attr(wp_json_encode($detail_data)); ?>'>
<?php _e('详情', 'friend-link-application'); ?>
</button>

<!-- 编辑按钮（所有状态可用） -->
<button type="button" class="button fla-btn-edit"
data-id="<?php echo $app->id; ?>"
data-name="<?php echo esc_attr($app->site_name); ?>"
data-url="<?php echo esc_attr($app->site_url); ?>"
data-email="<?php echo esc_attr($app->email); ?>"
data-logo="<?php echo esc_attr($app->logo_url); ?>"
data-desc="<?php echo esc_attr($app->description); ?>">
<?php _e('编辑', 'friend-link-application'); ?>
</button>

<?php if ($app->status === 'pending'): ?>
<!-- 批准表单 -->
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
<input type="hidden" name="action" value="fla_approve">
<input type="hidden" name="fla_id" value="<?php echo $app->id; ?>">
<?php wp_nonce_field('fla_action_approve', 'fla_nonce'); ?>
<button type="submit" class="button button-primary"
onclick="return confirm('<?php echo esc_js(__('确定要批准此申请吗？', 'friend-link-application')); ?>');">
<?php _e('批准', 'friend-link-application'); ?>
</button>
</form>

<!-- 拒绝按钮 -->
<button type="button" class="button fla-btn-reject" data-id="<?php echo $app->id; ?>">
<?php _e('拒绝', 'friend-link-application'); ?>
</button>

<!-- 拒绝表单（隐藏，用于模态框） -->
<div id="fla-reject-form-<?php echo $app->id; ?>" style="display:none;">
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<input type="hidden" name="action" value="fla_reject">
<input type="hidden" name="fla_id" value="<?php echo $app->id; ?>">
<?php wp_nonce_field('fla_action_reject', 'fla_nonce'); ?>
<p>
<label><?php _e('拒绝原因（可选）', 'friend-link-application'); ?></label><br>
<textarea name="fla_review_note" rows="3" style="width:100%;"></textarea>
</p>
<p>
<button type="submit" class="button"><?php _e('确认拒绝', 'friend-link-application'); ?></button>
</p>
</form>
</div>
<?php endif; ?>

<!-- 删除表单 -->
<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;">
<input type="hidden" name="action" value="fla_delete">
<input type="hidden" name="fla_id" value="<?php echo $app->id; ?>">
<?php wp_nonce_field('fla_action_delete', 'fla_nonce'); ?>
<button type="submit" class="button"
onclick="return confirm('<?php echo esc_js(__('确定要删除此申请吗？', 'friend-link-application')); ?>');">
<?php _e('删除', 'friend-link-application'); ?>
</button>
</form>
</div>
</td>
                        </tr>
<?php endforeach; ?>
</tbody>
</table>
</div><!-- .fla-table-scroll -->

<!-- 分页 -->
            <?php if ($total_pages > 1): ?>
                <div class="fla-pagination">
                    <span class="fla-pagination-info">
                        <?php printf(__('显示 %d-%d 项，共 %d 项', 'friend-link-application'), 
                            $offset + 1, 
                            min($offset + $per_page, $total_items), 
                            $total_items); ?>
                    </span>
                    <div class="fla-pagination-links">
                        <?php if ($page > 1): ?>
                            <a href="<?php echo esc_url(add_query_arg('paged', $page - 1, $current_url)); ?>">
                                <?php _e('« 上一页', 'friend-link-application'); ?>
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="<?php echo esc_url(add_query_arg('paged', $i, $current_url)); ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="<?php echo esc_url(add_query_arg('paged', $page + 1, $current_url)); ?>">
                                <?php _e('下一页 »', 'friend-link-application'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>