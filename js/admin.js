/**
 * Friend Link Application - Admin JavaScript
 * 友链申请后台脚本 - 正式版 1.0.0
 */
(function($) {
'use strict';

// ==========================================================================
// 配置常量
// ==========================================================================

var RESULTS_KEY = 'fla_link_check_results';
var LAST_PAGE_KEY = 'fla_last_page';
var LAST_CHECK_KEY = 'fla_last_check_time';

// ==========================================================================
// 工具函数
// ==========================================================================

/**
 * 获取保存的检测结果
 * @returns {Object} 检测结果对象
 */
function getSavedResults() {
	try {
		var data = sessionStorage.getItem(RESULTS_KEY);
		return data ? JSON.parse(data) : {};
	} catch(e) {
		return {};
	}
}

/**
 * 保存检测结果
 * @param {Object} results 检测结果对象
 */
function saveResults(results) {
	try {
		sessionStorage.setItem(RESULTS_KEY, JSON.stringify(results));
	} catch(e) {
		// 存储失败时静默处理
	}
}

/**
 * 根据响应时间获取颜色类
 * @param {number} time 响应时间（毫秒）
 * @returns {string} CSS 类名
 */
function getTimeClass(time) {
	if (time < 500) return 'time-fast';
	if (time < 1000) return 'time-normal';
	return 'time-slow';
}

/**
 * 关闭模态框
 */
function closeModal() {
	$('.fla-modal-overlay').remove();
	$('body').css('overflow', '');
}

/**
 * 显示模态框
 * @param {string} title 模态框标题
 * @param {string} content 模态框内容
 * @param {string} maxWidth 最大宽度（可选）
 */
function showModal(title, content, maxWidth) {
	var style = maxWidth ? ' style="max-width:' + maxWidth + '"' : '';
	var html = '<div class="fla-modal-overlay"><div class="fla-modal"' + style + '>' +
		'<div class="fla-modal-header"><h2>' + title + '</h2>' +
		'<button type="button" class="fla-modal-close">&times;</button></div>' +
		'<div class="fla-modal-body">' + content + '</div></div></div>';
	
	$('body').append(html);
	$('body').css('overflow', 'hidden');
}

// ==========================================================================
// 状态检测功能
// ==========================================================================

/**
 * 检测是否应该自动检测
 * @returns {boolean} 是否需要自动检测
 */
function shouldAutoCheck() {
	var currentUrl = window.location.href;
	var lastPage = sessionStorage.getItem(LAST_PAGE_KEY) || '';
	var lastCheckTime = parseInt(sessionStorage.getItem(LAST_CHECK_KEY) || '0');
	var now = Date.now();

	var isPluginPage = currentUrl.indexOf('page=friend-link-applications') !== -1;

	if (!isPluginPage) {
		sessionStorage.setItem(LAST_PAGE_KEY, currentUrl);
		return false;
	}

	if (!lastPage) {
		sessionStorage.setItem(LAST_PAGE_KEY, currentUrl);
		sessionStorage.setItem(LAST_CHECK_KEY, now.toString());
		return true;
	}

	var lastPageIsPlugin = lastPage.indexOf('page=friend-link-applications') !== -1;

	if (lastPageIsPlugin) {
		var lastStatusMatch = lastPage.match(/status=([^&]*)/);
		var currentStatusMatch = currentUrl.match(/status=([^&]*)/);
		var lastStatus = lastStatusMatch ? lastStatusMatch[1] : '';
		var currentStatus = currentStatusMatch ? currentStatusMatch[1] : '';

		if (lastStatus !== currentStatus) {
			sessionStorage.setItem(LAST_PAGE_KEY, currentUrl);
			return false;
		}

		if (now - lastCheckTime < 5000) {
			sessionStorage.setItem(LAST_PAGE_KEY, currentUrl);
			return false;
		}
	}

	sessionStorage.setItem(LAST_PAGE_KEY, currentUrl);
	sessionStorage.setItem(LAST_CHECK_KEY, now.toString());
	return true;
}

/**
 * 恢复保存的结果到界面
 */
function restoreResults() {
	var results = getSavedResults();

	$('.fla-btn-check[data-url]').each(function() {
		var $btn = $(this);
		var url = $btn.data('url');
		var $row = $btn.closest('tr');
		var $statusCell = $row.find('.fla-check-status');
		var $backlinkCell = $row.find('.fla-backlink-result');

		if (results[url]) {
			var data = results[url];

			if (data.status === 'ok') {
				var timeClass = getTimeClass(data.response_time);
				$statusCell.find('.fla-check-text').html(
					'<span class="fla-status-ok">✓ 正常</span>' +
					'<span class="fla-response-time ' + timeClass + '">' + data.response_time + 'ms</span>'
				);
			} else {
				$statusCell.find('.fla-check-text').html('<span class="fla-status-error">✗ 异常</span>');
			}

			if (data.has_backlink) {
				$backlinkCell.html('<span class="fla-backlink-yes">✓ 已添加</span>');
			} else {
				$backlinkCell.html('<span class="fla-backlink-no">✗ 未添加</span>');
			}
		}
	});
}

/**
 * 单个友链检测函数
 * @param {jQuery} $btn 检测按钮元素
 */
function checkSingleLink($btn) {
	var $row = $btn.closest('tr');
	var $statusCell = $row.find('.fla-check-status');
	var $backlinkCell = $row.find('.fla-backlink-result');
	var url = $btn.data('url');
	var flaData = window.flaAdmin || {};

	if ($btn.prop('disabled')) {
		return;
	}

	$btn.prop('disabled', true).text('检测中...');
	$statusCell.find('.fla-check-text').html('<span class="fla-checking">检测中...</span>');
	$backlinkCell.text('-');

	$.ajax({
		url: flaData.ajax_url || '/wp-admin/admin-ajax.php',
		type: 'POST',
		data: {
			action: 'fla_check_link_status',
			nonce: flaData.nonce || '',
			url: url,
			our_url: flaData.site_url || ''
		},
		success: function(response) {
			if (response.success) {
				var data = response.data;

				var results = getSavedResults();
				results[url] = data;
				saveResults(results);

				if (data.status === 'ok') {
					var timeClass = getTimeClass(data.response_time);
					$statusCell.find('.fla-check-text').html(
						'<span class="fla-status-ok">✓ 正常</span>' +
						'<span class="fla-response-time ' + timeClass + '">' + data.response_time + 'ms</span>'
					);
				} else {
					$statusCell.find('.fla-check-text').html('<span class="fla-status-error">✗ 异常</span>');
				}

				if (data.has_backlink) {
					$backlinkCell.html('<span class="fla-backlink-yes">✓ 已添加</span>');
				} else {
					$backlinkCell.html('<span class="fla-backlink-no">✗ 未添加</span>');
				}
			} else {
				$statusCell.find('.fla-check-text').html('<span class="fla-status-error">✗ 失败</span>');
				$backlinkCell.text('-');
			}
		},
		error: function() {
			$statusCell.find('.fla-check-text').html('<span class="fla-status-error">✗ 错误</span>');
			$backlinkCell.text('-');
		},
		complete: function() {
			$btn.prop('disabled', false).text('检测');
		}
	});
}

/**
 * 按顺序自动检测所有友链
 */
function autoCheckAllLinksSequentially() {
	var $buttons = $('.fla-btn-check[data-url]');
	var buttons = $buttons.toArray();

	if (buttons.length === 0) {
		return;
	}

	var index = 0;

	function checkNext() {
		if (index >= buttons.length) {
			return;
		}

		var $btn = $(buttons[index]);
		checkSingleLink($btn);

		setTimeout(function() {
			index++;
			checkNext();
		}, 1500);
	}

	checkNext();
}

// ==========================================================================
// 模态框操作
// ==========================================================================

/**
 * 打开拒绝模态框
 */
function openRejectModal(id) {
	var $formContainer = $('#fla-reject-form-' + id);
	if ($formContainer.length) {
		showModal('拒绝申请', $formContainer.html());
	}
}

/**
 * 打开编辑模态框
 */
function openEditModal($btn) {
	var id = $btn.data('id');
	var name = $btn.data('name') || '';
	var url = $btn.data('url') || '';
	var email = $btn.data('email') || '';
	var logo = $btn.data('logo') || '';
	var desc = $btn.data('desc') || '';
	var flaData = window.flaAdmin || {};

	var formHtml = '<form class="fla-edit-form" method="post" action="' + flaData.admin_url + '">' +
		'<input type="hidden" name="action" value="fla_edit">' +
		'<input type="hidden" name="fla_id" value="' + id + '">' +
		'<input type="hidden" name="fla_nonce" value="' + flaData.edit_nonce + '">' +
		'<p><label>网站名称 <span style="color:#e74c3c;">*</span></label><br>' +
		'<input type="text" name="fla_site_name" value="' + name.replace(/"/g, '&quot;') + '" required style="width:100%;"></p>' +
		'<p><label>网站地址 <span style="color:#e74c3c;">*</span></label><br>' +
		'<input type="url" name="fla_site_url" value="' + url.replace(/"/g, '&quot;') + '" required style="width:100%;"></p>' +
		'<p><label>联系邮箱 <span style="color:#e74c3c;">*</span></label><br>' +
		'<input type="email" name="fla_email" value="' + email.replace(/"/g, '&quot;') + '" required style="width:100%;"></p>' +
		'<p><label>Logo 地址</label><br>' +
		'<input type="url" name="fla_logo_url" value="' + logo.replace(/"/g, '&quot;') + '" style="width:100%;"></p>' +
		'<p><label>网站介绍</label><br>' +
		'<textarea name="fla_description" rows="3" style="width:100%;">' + desc + '</textarea></p>' +
		'<p><button type="submit" class="button button-primary">保存</button> ' +
		'<button type="button" class="button" style="margin-left:5px;" onclick="jQuery(\'.fla-modal-overlay\').remove();jQuery(\'body\').css(\'overflow\',\'\');">取消</button></p>' +
		'</form>';

	showModal('编辑申请', formHtml, '500px');
}

/**
 * 打开详情模态框
 */
function openDetailModal(data) {
	var html = '<p><strong>网站名称：</strong>' + (data.site_name || '-') + '</p>' +
		'<p><strong>网站地址：</strong><a href="' + data.site_url + '" target="_blank">' + data.site_url + '</a></p>' +
		'<p><strong>联系邮箱：</strong><a href="mailto:' + data.email + '">' + data.email + '</a></p>' +
		'<p><strong>Logo：</strong>' + (data.logo_url ? '<a href="' + data.logo_url + '" target="_blank">查看</a>' : '未提供') + '</p>' +
		'<p><strong>网站介绍：</strong>' + (data.description || '未提供') + '</p>' +
		'<p><strong>提交时间：</strong>' + data.submitted_at + '</p>' +
		'<p><strong>状态：</strong>' + data.status_label + '</p>' +
		(data.review_note ? '<p><strong>审核备注：</strong>' + data.review_note + '</p>' : '');

	showModal('申请详情', html);
}

// ==========================================================================
// 事件绑定
// ==========================================================================

$(document).ready(function() {
	// 检测按钮点击
	$(document).on('click', '.fla-btn-check', function(e) {
		e.preventDefault();
		e.stopPropagation();
		checkSingleLink($(this));
	});

	// 拒绝按钮点击
	$(document).on('click', '.fla-btn-reject', function(e) {
		e.preventDefault();
		openRejectModal($(this).data('id'));
	});

	// 编辑按钮点击
	$(document).on('click', '.fla-btn-edit', function(e) {
		e.preventDefault();
		openEditModal($(this));
	});

	// 详情按钮点击
	$(document).on('click', '.fla-btn-view', function(e) {
		e.preventDefault();
		openDetailModal($(this).data('detail'));
	});

	// 关闭模态框
	$(document).on('click', '.fla-modal-close, .fla-modal-overlay', function(e) {
		if (e.target === this) {
			closeModal();
		}
	});

	// ESC 关闭
	$(document).keyup(function(e) {
		if (e.key === 'Escape') {
			closeModal();
		}
	});

	// 恢复保存的结果
	restoreResults();

	// 自动检测
	if (shouldAutoCheck()) {
		setTimeout(autoCheckAllLinksSequentially, 500);
	}
});

})(jQuery);
