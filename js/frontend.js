/* Friend Link Application - Frontend JavaScript */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        var $form = $('.fla-application-form');
        var $message = $('.fla-message');
        var $submitBtn = $('.fla-submit-btn');
        
        // 实时验证邮箱格式
        $('input[name="email"]').on('blur', function() {
            var $input = $(this);
            var email = $input.val().trim();
            
            if (email && !isValidEmail(email)) {
                showInputError($input, '请输入有效的邮箱地址');
            } else {
                clearInputError($input);
            }
        });
        
        // 实时验证网站地址格式
        $('input[name="site_url"]').on('blur', function() {
            var $input = $(this);
            var url = $input.val().trim();
            
            if (url && !isValidUrl(url)) {
                showInputError($input, '请输入有效的网站地址');
            } else {
                clearInputError($input);
            }
        });
        
        // URL 自动补全 https://
        $('input[name="site_url"]').on('blur', function() {
            var url = $(this).val().trim();
            if (url && !url.match(/^https?:\/\//)) {
                $(this).val('https://' + url);
            }
        });
        
        // Logo URL 自动补全 https://
        $('input[name="logo_url"]').on('blur', function() {
            var url = $(this).val().trim();
            if (url && !url.match(/^https?:\/\//)) {
                $(this).val('https://' + url);
            }
        });
        
// 表单提交已移至表单模板中处理（带滑块验证码）
// 如需直接使用表单提交，请移除滑块验证相关代码
        
        // 验证邮箱格式
        function isValidEmail(email) {
            var regex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
            return regex.test(email);
        }
        
        // 验证URL格式
        function isValidUrl(url) {
            try {
                var urlObj = new URL(url);
                return urlObj.protocol === 'http:' || urlObj.protocol === 'https:';
            } catch (e) {
                return false;
            }
        }
        
        // 显示输入错误提示
        function showInputError($input, message) {
            clearInputError($input);
            $input.addClass('fla-input-error');
            var $hint = $input.siblings('.fla-hint');
            if ($hint.length) {
                $hint.addClass('fla-hint-error').text(message);
            } else {
                $input.after('<p class="fla-hint fla-hint-error">' + message + '</p>');
            }
        }
        
        // 清除输入错误提示
        function clearInputError($input) {
            $input.removeClass('fla-input-error');
            var $hint = $input.siblings('.fla-hint');
            if ($hint.length && $hint.hasClass('fla-hint-error')) {
                $hint.removeClass('fla-hint-error');
                // 恢复原始提示文字
                var originalHint = $input.attr('placeholder') || '';
                if (originalHint.includes('邮箱')) {
                    $hint.text('例如：gr@grbj.cn，审核结果将通过此邮箱通知您');
                } else if (originalHint.includes('网站') && originalHint.includes('地址')) {
                    $hint.text('例如：https://www.grbj.cn');
                }
            }
        }
    });
    
})(jQuery);