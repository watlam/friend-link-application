<?php
/**
 * 前端申请表单模板
 *
 * 使用方法：在页面或文章中添加短代码 [friend_link_form]
 */
defined('ABSPATH') || exit;
?>

<div class="fla-form-container">
    <div class="fla-message"></div>

    <form class="fla-application-form" method="post">
        <?php wp_nonce_field('fla_frontend_nonce', 'fla_nonce'); ?>

        <!-- 第一行：网站名称 + 网站地址 -->
        <div class="fla-form-row">
            <div class="fla-form-group">
                <label for="fla_site_name">
                    <?php _e('网站名称', 'friend-link-application'); ?>
                    <span class="fla-required">*</span>
                </label>
<input type="text" id="fla_site_name" name="site_name" required
    placeholder="<?php esc_attr_e('例如：' . get_bloginfo('name'), 'friend-link-application'); ?>">
            </div>

            <div class="fla-form-group">
                <label for="fla_site_url">
                    <?php _e('网站地址', 'friend-link-application'); ?>
                    <span class="fla-required">*</span>
                </label>
<input type="url" id="fla_site_url" name="site_url" required
    placeholder="<?php esc_attr_e('例如：' . home_url(), 'friend-link-application'); ?>">
            </div>
        </div>

        <!-- 第二行：联系邮箱 + Logo 地址 -->
        <div class="fla-form-row">
            <div class="fla-form-group">
                <label for="fla_email">
                    <?php _e('联系邮箱', 'friend-link-application'); ?>
                    <span class="fla-required">*</span>
                </label>
                <?php
                $home_url = home_url();
                $host = parse_url($home_url, PHP_URL_HOST);
                $host_parts = explode('.', $host);
                $top_level_domain = implode('.', array_slice($host_parts, -2));
                $email_example = 'admin@' . $top_level_domain;
                ?>
<input type="email" id="fla_email" name="email" required
    placeholder="<?php esc_attr_e('例如：' . $email_example, 'friend-link-application'); ?>">
            </div>

            <div class="fla-form-group">
                <label for="fla_logo_url">
                    <?php _e('网站 Logo', 'friend-link-application'); ?>
                </label>
<input type="url" id="fla_logo_url" name="logo_url"
    placeholder="<?php esc_attr_e('例如：' . home_url() . '/favicon.ico', 'friend-link-application'); ?>">
            </div>
        </div>

        <!-- 第三行：网站介绍（单列） -->
        <div class="fla-form-group">
            <label for="fla_description">
                <?php _e('网站介绍', 'friend-link-application'); ?>
            </label>
<textarea id="fla_description" name="description"
    placeholder="<?php esc_attr_e('介绍一下您的网站（可选）', 'friend-link-application'); ?>"></textarea>
        </div>

        <div class="fla-form-actions">
            <button type="button" class="fla-fetch-info-btn" id="fla-fetch-info-btn">
                <i class="fas fa-info-circle"></i> 获取网站信息（请先填写网站地址）
            </button>
            <button type="submit" class="fla-submit-btn">
                <?php _e('提交申请', 'friend-link-application'); ?>
            </button>
        </div>

        <div id="fla-info-message" class="fla-info-message" style="display:none;">
            <i class="fas fa-info-circle"></i> <span id="fla-info-message-text"></span>
        </div>
    </form>
</div>

<style>
.fla-form-actions {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.fla-fetch-info-btn {
    flex: 2;
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    background-color: #28a745;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}

.fla-fetch-info-btn:hover {
    background-color: #218838;
}

.fla-fetch-info-btn:disabled {
    background-color: #6c757d;
    cursor: not-allowed;
}

.fla-submit-btn {
    flex: 1;
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    background-color: #007bff;
    color: #fff;
    font-size: 16px;
    cursor: pointer;
    transition: background-color 0.3s ease;
}

.fla-submit-btn:hover {
    background-color: #0056b3;
}

.fla-info-message {
    margin-top: 15px;
    padding: 12px 15px;
    border-radius: 5px;
    background-color: #ffc107;
    color: #333;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
}

.fla-info-message i {
    font-size: 16px;
}

@keyframes fa-spin {
    0% {
        transform: rotate(0deg);
    }

    100% {
        transform: rotate(360deg);
    }
}

.fa-spin {
    animation: fa-spin 1s infinite linear;
}

/* 移动设备响应式样式 */
@media screen and (max-width: 768px) {
    .fla-form-actions {
        flex-direction: column;
    }

    .fla-fetch-info-btn,
    .fla-submit-btn {
        width: 100%;
        flex: none;
    }
}

/* 滑块验证码样式 */
.fla-captcha-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.fla-captcha-modal-content {
    background: #fff;
    border-radius: 12px;
    width: 100%;
    max-width: 380px;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
    overflow: hidden;
}

.fla-captcha-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #f0f0f0;
}

.fla-captcha-modal-header h3 {
    margin: 0;
    font-size: 18px;
    color: #333;
    font-weight: 600;
    flex: 1;
}

.fla-captcha-modal-actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.fla-captcha-refresh {
    width: 32px;
    height: 32px;
    background: #f5f5f5;
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.fla-captcha-refresh:hover {
    background: #e0e0e0;
    transform: rotate(90deg);
}

.fla-captcha-refresh svg {
    width: 18px;
    height: 18px;
    color: #666;
}

.fla-captcha-refresh.refreshing svg {
    animation: rotate 1s linear infinite;
}

.fla-captcha-modal-close {
    background: #f5f5f5;
    border: none;
    font-size: 20px;
    color: #999;
    cursor: pointer;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.fla-captcha-modal-close:hover {
    background: #e0e0e0;
    color: #666;
}

.fla-captcha-modal-body {
    padding: 20px 24px 24px;
}

.fla-captcha-hint {
    margin: 0 0 20px 0;
    text-align: center;
    color: #666;
    font-size: 14px;
}

.fla-slider-wrapper {
    position: relative;
    width: 100%;
    height: 42px;
    background: #f8f9fa;
    border: 2px solid #e8eaed;
    border-radius: 21px;
    overflow: hidden;
}

.fla-slider-container {
    position: relative;
    width: 100%;
    height: 100%;
}

.fla-slider-track {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    background: linear-gradient(90deg, #41B883 0%, #41B883 100%);
    border-radius: 21px 0 0 21px;
    width: 0;
    opacity: 0.3;
    transition: none;
}

.fla-slider-text {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #999;
    font-size: 13px;
    z-index: 1;
    pointer-events: none;
}

.fla-slider-target {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 34px;
    height: 34px;
    background: #fff;
    border: 2px solid #e8eaed;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
    transition: left 0.3s ease;
}

.fla-slider-target svg {
    width: 18px;
    height: 18px;
    color: #41B883;
}

.fla-slider-handle {
    position: absolute;
    left: 2px;
    top: 2px;
    width: 38px;
    height: 38px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
    cursor: pointer;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, border-color 0.2s;
    border: 2px solid #e8eaed;
    overflow: hidden;
}

.fla-slider-handle:hover {
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.2);
}

.fla-slider-handle:active {
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15);
}

.fla-slider-handle.success {
    background: #41B883 !important;
    border-color: #41B883 !important;
}

.fla-slider-handle.success svg,
.fla-slider-handle.success img {
    opacity: 0;
}

.fla-slider-handle svg,
.fla-slider-handle img {
    width: 22px;
    height: 22px;
    object-fit: contain;
    transition: opacity 0.2s;
}

.fla-slider-handle::after {
    content: '✓';
    position: absolute;
    font-size: 22px;
    font-weight: bold;
    color: #fff;
    opacity: 0;
    transition: opacity 0.2s;
}

.fla-slider-handle.success::after {
    opacity: 1;
}
</style>

<script>
(function() {
    var fetchBtn = document.getElementById('fla-fetch-info-btn');
    var messageDiv = document.getElementById('fla-info-message');
    var messageText = document.getElementById('fla-info-message-text');
    var siteUrlInput = document.getElementById('fla_site_url');
    var siteNameInput = document.getElementById('fla_site_name');
    var descriptionInput = document.getElementById('fla_description');
    var logoUrlInput = document.getElementById('fla_logo_url');
    var form = document.querySelector('.fla-application-form');
    var siteFavicon = null;

    if (!fetchBtn) return;

    // 获取网站 favicon
    function getSiteFavicon() {
        var favicon = document.querySelector('link[rel="icon"]') || 
                      document.querySelector('link[rel="shortcut icon"]') ||
                      document.querySelector('link[rel="apple-touch-icon"]');
        if (favicon) {
            return favicon.href;
        }
        return null;
    }

    // 表单提交事件
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        showCaptchaModal();
    });

    // 显示验证码模态框
    function showCaptchaModal() {
        var modal = document.getElementById('flaCaptchaModal');
        if (!modal) {
            createCaptchaModal();
            modal = document.getElementById('flaCaptchaModal');
        }
        modal.style.display = 'flex';
        initSlider();
    }

    // 创建验证码模态框
    function createCaptchaModal() {
        var favicon = getSiteFavicon();
        var logoContent = favicon ? 
            '<img src="' + favicon + '" alt="Logo" style="width: 100%; height: 100%; object-fit: contain;">' : 
            '<svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">' +
            '<path d="M26,10.8C25.5,10.9,25,11.1,24.6,11.5l-14,14C10.2,25.9,9.6,26.2,8.9,26.2c-0.3,0-0.7-0.1-1-0.3' +
            'c-0.3-0.2-0.5-0.6-0.6-0.9l-2-8C5.1,16.4,5,15.8,5.1,15.2c0.1-0.6,0.4-1.1,0.8-1.5l14-14c0.4-0.4,0.9-0.6,1.5-0.7' +
            'c0.6-0.1,1.2,0,1.7,0.3c0.5,0.3,0.9,0.7,1.2,1.2c0.3,0.5,0.4,1.1,0.4,1.7v12C26,10.4,26,10.6,26,10.8z M16,8.4' +
            'L14.6,9.8l-2-2L11.2,9.2l2,2l-2,2l1.4,1.4l2-2l2,2l1.4-1.4l-2-2l2-2L16,8.4z" fill="currentColor"/>' +
            '</svg>';

        var modal = document.createElement('div');
        modal.id = 'flaCaptchaModal';
        modal.className = 'fla-captcha-modal';
        modal.innerHTML = '<div class="fla-captcha-modal-content">' +
            '<div class="fla-captcha-modal-header">' +
            '<h3>安全验证</h3>' +
            '<div class="fla-captcha-modal-actions">' +
            '<button type="button" class="fla-captcha-refresh" onclick="refreshCaptcha()" title="刷新验证码">' +
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
            '<polyline points="23 4 23 10 17 10"></polyline>' +
            '<polyline points="1 20 1 14 7 14"></polyline>' +
            '<path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path>' +
            '</svg>' +
            '</button>' +
            '<button type="button" class="fla-captcha-modal-close" onclick="closeCaptchaModal()">&times;</button>' +
            '</div>' +
            '</div>' +
            '<div class="fla-captcha-modal-body">' +
            '<p class="fla-captcha-hint">请拖动滑块完成验证</p>' +
            '<div class="fla-slider-wrapper">' +
            '<div class="fla-slider-container">' +
            '<div class="fla-slider-track"></div>' +
            '<div class="fla-slider-target">' +
            '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">' +
            '<polyline points="20 6 9 17 4 12"></polyline>' +
            '</svg>' +
            '</div>' +
            '<div class="fla-slider-text">向右拖动滑块到指定位置</div>' +
            '<div class="fla-slider-handle">' + logoContent + '</div>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '</div>' +
            '</div>';
        document.body.appendChild(modal);
    }

    // 关闭验证码模态框
    window.closeCaptchaModal = function() {
        var modal = document.getElementById('flaCaptchaModal');
        if (modal) {
            modal.style.display = 'none';
        }
    };

    // 刷新验证码
    window.refreshCaptcha = function() {
        var refreshBtn = document.querySelector('.fla-captcha-refresh');
        if (refreshBtn) {
            refreshBtn.classList.add('refreshing');
            setTimeout(function() {
                refreshBtn.classList.remove('refreshing');
                initSlider();
            }, 1000);
        }
    };

    // 初始化滑块
    function initSlider() {
        var handle = document.querySelector('.fla-slider-handle');
        var sliderTrack = document.querySelector('.fla-slider-track');
        var sliderText = document.querySelector('.fla-slider-text');
        var sliderWrapper = document.querySelector('.fla-slider-wrapper');
        var sliderTarget = document.querySelector('.fla-slider-target');
        
        if (!handle) return;

        // 计算最大滑动距离（容器宽度 - 滑块宽度 - 边距）
        var wrapperWidth = sliderWrapper ? sliderWrapper.offsetWidth : 380;
        var maxSlide = wrapperWidth - 80; // 滑块宽度 + 余量
        
        // 随机生成目标位置 (60% - 90% 的位置)
        var targetPosition = Math.floor(maxSlide * (0.6 + Math.random() * 0.3));
        
        var isDragging = false;
        var startX;
        var slideDistance = 0;
        var hasVerified = false;

        // 设置目标位置
        if (sliderTarget) {
            sliderTarget.style.left = (targetPosition + 19) + 'px'; // 目标位置
        }

        // 重置状态
        handle.style.transition = '';
        handle.style.background = '#fff';
        handle.classList.remove('success');
        if (sliderTrack) {
            sliderTrack.style.transition = '';
            sliderTrack.style.width = '0';
        }
        if (sliderText) {
            sliderText.style.display = 'flex';
            sliderText.textContent = '向右拖动滑块到指定位置';
            sliderText.style.color = '#999';
        }
        handle.style.left = '2px';
        slideDistance = 0;
        hasVerified = false;

        // 移除旧的事件监听器（防止重复绑定）
        var newHandle = handle.cloneNode(true);
        handle.parentNode.replaceChild(newHandle, handle);
        handle = newHandle;

        handle.addEventListener('mousedown', startDrag);
        handle.addEventListener('touchstart', startDrag, { passive: false });

        function startDrag(e) {
            if (hasVerified) return;

            e.preventDefault();
            isDragging = true;
            handle.style.transition = '';

            if (e.type === 'mousedown') {
                startX = e.clientX;
                document.addEventListener('mousemove', drag);
                document.addEventListener('mouseup', endDrag);
            } else {
                startX = e.touches[0].clientX;
                document.addEventListener('touchmove', drag, { passive: false });
                document.addEventListener('touchend', endDrag);
            }
        }

        function drag(e) {
            if (!isDragging || hasVerified) return;

            var clientX = e.type === 'touchmove' ? e.touches[0].clientX : e.clientX;
            var deltaX = clientX - startX;

            if (deltaX > 0) {
                slideDistance = Math.min(deltaX, maxSlide);
                // 滑块位置：left = slideDistance + 初始偏移
                handle.style.left = (slideDistance + 2) + 'px';
                // 轨迹宽度 = 滑块中心位置 + 滑块半径
                if (sliderTrack) {
                    sliderTrack.style.width = (slideDistance + 20) + 'px';
                }
            }

            // 检查是否滑动到目标位置（允许±5px 误差）
            if (slideDistance >= targetPosition - 5) {
                hasVerified = true;
                isDragging = false;
                handle.style.background = '#41B883';
                handle.classList.add('success');
                if (sliderText) {
                    sliderText.textContent = '验证通过';
                    sliderText.style.color = '#41B883';
                }
                if (sliderTrack) {
                    sliderTrack.style.width = (slideDistance + 20) + 'px';
                }

                // 验证成功，提交表单
                setTimeout(function() {
                    closeCaptchaModal();
                    submitForm();
                }, 500);
            }
        }

        function endDrag() {
            if (!isDragging) return;
            isDragging = false;

            if (!hasVerified) {
                // 未滑动到终点，重置滑块位置
                handle.style.transition = 'left 0.3s ease, background 0.2s';
                handle.style.left = '2px';
                handle.style.background = '#fff';
                if (sliderTrack) {
                    sliderTrack.style.transition = 'width 0.3s ease';
                    sliderTrack.style.width = '0';
                }
                
                // 重新生成随机目标位置
                var newTargetPosition = Math.floor(maxSlide * (0.6 + Math.random() * 0.3));
                if (sliderTarget) {
                    sliderTarget.style.left = (newTargetPosition + 19) + 'px';
                }
                targetPosition = newTargetPosition;
                
                // 更新提示文字
                if (sliderText) {
                    sliderText.textContent = '再试一次，向右拖动滑块';
                }
                
                setTimeout(function() {
                    handle.style.transition = '';
                    if (sliderTrack) sliderTrack.style.transition = '';
                    // 恢复提示文字
                    if (sliderText) {
                        sliderText.textContent = '向右拖动滑块到指定位置';
                    }
                }, 500);
            }

            // 移除事件监听
            document.removeEventListener('mousemove', drag);
            document.removeEventListener('mouseup', endDrag);
            document.removeEventListener('touchmove', drag);
            document.removeEventListener('touchend', endDrag);
        }
    }

    // 提交表单函数
    function submitForm() {
        var $form = jQuery(form);
        var $message = jQuery('.fla-message');
        var $submitBtn = jQuery('.fla-submit-btn');

        $message.removeClass('fla-success fla-error').hide();

        // 验证邮箱
        var $emailInput = jQuery('input[name="email"]');
        var email = $emailInput.val().trim();
        if (!isValidEmail(email)) {
            showInputError($emailInput, '请输入有效的邮箱地址');
            $emailInput.focus();
            return;
        }

        // 验证网站地址
        var $urlInput = jQuery('input[name="site_url"]');
        var url = $urlInput.val().trim();
        if (!isValidUrl(url)) {
            showInputError($urlInput, '请输入有效的网站地址');
            $urlInput.focus();
            return;
        }

        // 禁用提交按钮
        $submitBtn.prop('disabled', true).html('<span class="fla-loading"></span>' + (flaFrontend.submitting || '提交中...'));

        // 收集表单数据
        var formData = new FormData(form);
        formData.append('action', 'fla_submit_application');
        formData.append('nonce', flaFrontend.nonce);

        // 发送 AJAX 请求
        jQuery.ajax({
            url: flaFrontend.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $message.addClass('fla-success').text(response.data.message).show();
                    form.reset();
                } else {
                    $message.addClass('fla-error').text(response.data.message || flaFrontend.error).show();
                }
            },
            error: function() {
                $message.addClass('fla-error').text(flaFrontend.error).show();
            },
            complete: function() {
                $submitBtn.prop('disabled', false).text('提交申请');
            }
        });
    }

    // 验证邮箱格式
    function isValidEmail(email) {
        var regex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        return regex.test(email);
    }

    // 验证 URL 格式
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
            var originalHint = $input.attr('placeholder') || '';
            if (originalHint && originalHint.includes('邮箱')) {
                $hint.text('例如：gr@grbj.cn，审核结果将通过此邮箱通知您');
            } else if (originalHint && originalHint.includes('网站') && originalHint.includes('地址')) {
                $hint.text('例如：https://www.grbj.cn');
            }
        }
    }

    fetchBtn.addEventListener('click', function() {
        var websiteUrl = siteUrlInput ? siteUrlInput.value.trim() : '';

        if (!websiteUrl) {
            showMessage('请先输入网站地址', 'error');
            return;
        }

        try {
            new URL(websiteUrl);
        } catch (e) {
            showMessage('请输入有效的网站地址（包含 http://或 https://）', 'error');
            return;
        }

        fetchBtn.disabled = true;
        fetchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> 正在获取中...';

        var apiUrl = '<?php echo esc_url_raw(rest_url('fla/v1/fetch-metadata')); ?>';

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': '<?php echo wp_create_nonce('wp_rest'); ?>'
            },
            body: JSON.stringify({
                url: websiteUrl
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.data.title && siteNameInput) {
                    siteNameInput.value = data.data.title;
                }
                if (data.data.description && descriptionInput) {
                    descriptionInput.value = data.data.description;
                }
                if (data.data.ico_url && logoUrlInput) {
                    logoUrlInput.value = data.data.ico_url;
                }

                showMessage('获取成功！', 'success');
                fetchBtn.innerHTML = '<i class="fas fa-check-circle"></i> 获取成功';

                if (!data.data.title || !data.data.description) {
                    setTimeout(function() {
                        showMessage('部分信息获取为空，请手动补充', 'warning');
                    }, 1000);
                }
            } else {
                showMessage('失败：' + (data.message || '未知错误'), 'error');
                fetchBtn.innerHTML = '<i class="fas fa-info-circle"></i> 获取失败';
            }
        })
        .catch(error => {
            showMessage('请求失败：' + error.message, 'error');
            fetchBtn.innerHTML = '<i class="fas fa-info-circle"></i> 获取失败';
        })
        .finally(function() {
            setTimeout(function() {
                fetchBtn.disabled = false;
                fetchBtn.innerHTML = '<i class="fas fa-info-circle"></i> 获取网站信息（请先填写网站地址）';
            }, 3000);
        });
    });

    function showMessage(text, type) {
        if (!messageDiv || !messageText) return;

        messageText.textContent = text;
        messageDiv.style.display = 'flex';

        messageDiv.className = 'fla-info-message';
        if (type === 'success') {
            messageDiv.style.backgroundColor = '#28a745';
            messageDiv.style.color = '#fff';
        } else if (type === 'error') {
            messageDiv.style.backgroundColor = '#dc3545';
            messageDiv.style.color = '#fff';
        } else {
            messageDiv.style.backgroundColor = '#ffc107';
            messageDiv.style.color = '#333';
        }

        setTimeout(function() {
            messageDiv.style.display = 'none';
        }, 5000);
    }
})();
</script>
