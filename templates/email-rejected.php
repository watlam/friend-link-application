<?php
defined('ABSPATH') || exit;
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body style="margin: 0; padding: 0; background-color: <?php echo $bg_color; ?>; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: <?php echo $bg_color; ?>;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width: 600px; width: 100%; background-color: <?php echo $card_bg; ?>; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid <?php echo $border_color; ?>;">
<tr>
<td style="background: #f8f9fa; padding: 30px 40px; border-bottom: 1px solid <?php echo $border_color; ?>;">
<table role="presentation" cellspacing="0" cellpadding="0" style="margin: 0 auto;">
<tr>
<td style="vertical-align: middle; padding-right: 15px;">
<img src="<?php echo $logo_url; ?>" alt="<?php echo esc_attr($site_name); ?>" style="max-width: 80px; height: auto; display: block;">
</td>
<td style="vertical-align: middle; text-align: left;">
<h2 style="margin: 0; color: <?php echo $text_color; ?>; font-size: 20px; font-weight: 600;"><?php echo esc_html($site_name); ?></h2>
</td>
</tr>
</table>
</td>
</tr>
                    <tr>
                        <td style="padding: 35px 40px;">
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin-bottom: 25px;">
                                <tr>
                                    <td style="background-color: #ffebee; border-radius: 4px; padding: 8px 16px;">
                                        <span style="color: #c62828; font-size: 13px; font-weight: 500;">✕ <?php _e('审核未通过', 'friend-link-application'); ?></span>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0 0 15px; color: <?php echo $text_color; ?>; font-size: 15px;">
                                <?php _e('您好！', 'friend-link-application'); ?>
                            </p>
                            <p style="margin: 0 0 20px; color: <?php echo $text_color; ?>; font-size: 15px; line-height: 1.7;">
                                <?php printf(__('感谢您申请 %s 的友情链接。很抱歉，您的申请未能通过审核。', 'friend-link-application'), '<strong>' . esc_html($site_name) . '</strong>'); ?>
                            </p>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #f9f9f9; border-radius: 6px; border: 1px solid <?php echo $border_color; ?>; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                            <tr>
                                                <td style="padding: 6px 0; border-bottom: 1px dashed <?php echo $border_color; ?>;"><span style="color: <?php echo $text_secondary; ?>; font-size: 13px;"><?php _e('网站名称', 'friend-link-application'); ?></span></td>
                                                <td style="padding: 6px 0; border-bottom: 1px dashed <?php echo $border_color; ?>; text-align: right;"><span style="color: <?php echo $text_color; ?>; font-size: 14px;"><?php echo esc_html($application->site_name); ?></span></td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0;"><span style="color: <?php echo $text_secondary; ?>; font-size: 13px;"><?php _e('网站地址', 'friend-link-application'); ?></span></td>
                                                <td style="padding: 6px 0; text-align: right;"><a href="<?php echo esc_url($application->site_url); ?>" style="color: <?php echo $theme_color; ?>; font-size: 14px; text-decoration: none;"><?php echo esc_html($application->site_url); ?></a></td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                            <?php if ($note) : ?>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #fff8e1; border-radius: 6px; border-left: 3px solid #ffb300; margin: 20px 0;">
                                <tr>
                                    <td style="padding: 12px 16px;">
                                        <p style="margin: 0 0 4px; color: #f57c00; font-size: 12px; font-weight: 600;"><?php _e('审核备注', 'friend-link-application'); ?></p>
                                        <p style="margin: 0; color: #ef6c00; font-size: 14px; line-height: 1.6;"><?php echo esc_html($note); ?></p>
                                    </td>
                                </tr>
                            </table>
                            <?php endif; ?>
                            <p style="margin: 15px 0; color: <?php echo $text_color; ?>; font-size: 14px;">
                                <?php _e('感谢您的关注，欢迎修正后再次申请。', 'friend-link-application'); ?>
                            </p>
                            <p style="margin: 20px 0 0; padding-top: 20px; border-top: 1px solid <?php echo $border_color; ?>; color: <?php echo $text_secondary; ?>; font-size: 12px;">
                                <?php _e('此邮件由系统自动发送，请勿回复。', 'friend-link-application'); ?>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color: #f8f9fa; padding: 15px 40px; text-align: center; border-top: 1px solid <?php echo $border_color; ?>;">
                            <p style="margin: 0; color: <?php echo $text_secondary; ?>; font-size: 12px;">
                                © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>