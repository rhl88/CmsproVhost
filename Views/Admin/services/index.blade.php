<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>服务管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        .svc-head { display: flex; flex-wrap: wrap; gap: 10px 28px; align-items: center; font-size: 13px; color: #4e5969; padding: 4px 0 16px; }
        .svc-head b { color: #1f2329; font-weight: 500; }
        .svc-head .mono { font-family: Consolas, Monaco, monospace; }
        .svc-card { border: 1px solid #e6e6e6; border-radius: 4px; padding: 16px 18px 14px; background: #fff; height: 100%; box-sizing: border-box; }
        .svc-card .svc-title { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
        .svc-card .svc-name { font-size: 15px; font-weight: 600; color: #1f2329; }
        .svc-card .svc-desc { font-size: 12px; color: #86909c; line-height: 1.7; min-height: 38px; }
        .svc-card .svc-meta { font-size: 12px; color: #4e5969; margin: 8px 0 12px; word-break: break-all; }
        .svc-card .svc-actions .layui-btn { margin: 0 6px 6px 0; }
        .svc-notes { margin-top: 16px; font-size: 12px; line-height: 1.9; color: #8a8f99; }
        .svc-offline { margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            服务管理
            <a class="layui-btn layui-btn-xs layui-btn-primary" id="btnRefresh" style="float:right;margin-top:10px;">
                <i class="fa fa-refresh"></i> 刷新状态
            </a>
        </div>
        <div class="layui-card-body">
            <div class="svc-head">
                <span>连接地址：<b class="mono" id="apiUrl">—</b></span>
                <span>连通状态：<b id="onlineState">读取中…</b></span>
                <span>面板版本：<b id="panelVersion">—</b></span>
                <span>接口版本：<b id="apiVersion">—</b></span>
                <span>系统：<b id="panelOs">—</b></span>
                <span>PHP 版本：<b id="phpVersions">—</b></span>
            </div>

            <div id="offlineBox" class="layui-elem-quote svc-offline" style="display:none;color:#ff5722;"></div>

            <div class="layui-row layui-col-space15" id="svcGrid"></div>

            <div class="svc-notes" id="svcNotes"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'jquery'], function () {
    var layer = layui.layer, $ = layui.jquery;
    var API = '/admin/cmspro/vhost/api/services';
    var busy = false;
    var services = [];

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function hidePermButtons() {
        $('[data-permission]').each(function () {
            var code = $(this).data('permission');
            if (typeof window.hasPermission === 'function' && !window.hasPermission(code)) $(this).hide();
        });
    }

    function badge(running) {
        if (running === true) { return '<span class="layui-badge layui-bg-green">运行中</span>'; }
        if (running === false) { return '<span class="layui-badge layui-bg-gray">已停止</span>'; }
        return '<span class="layui-badge layui-bg-orange">未知</span>';
    }

    function renderGrid() {
        var html = '';
        $.each(services, function (_, s) {
            html += ''
                + '<div class="layui-col-md3 layui-col-sm6">'
                + '<div class="svc-card">'
                + '<div class="svc-title"><span class="svc-name">' + esc(s.label) + '</span>' + badge(s.running) + '</div>'
                + '<div class="svc-desc">' + esc(s.desc) + '</div>'
                + '<div class="svc-meta">' + (s.meta || '') + '</div>'
                + '<div class="svc-actions">'
                + '<button type="button" class="layui-btn layui-btn-xs" data-svc="' + esc(s.key) + '" data-action="start" data-permission="cmspro.vhost.service.operate">启动</button>'
                + '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary" data-svc="' + esc(s.key) + '" data-action="stop" data-permission="cmspro.vhost.service.operate">停止</button>'
                + '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal" data-svc="' + esc(s.key) + '" data-action="restart" data-permission="cmspro.vhost.service.operate">重启</button>'
                + '</div>'
                + '</div></div>';
        });
        $('#svcGrid').html(html);
        bindActions();
        hidePermButtons();
    }

    function bindActions() {
        // 用委托绑定，避免每次刷新重复注册
        $('#svcGrid').off('click', '[data-svc]').on('click', '[data-svc]', function () {
            var svc = $(this).data('svc');
            var action = $(this).data('action');
            var label = { start: '启动', stop: '停止', restart: '重启' }[action] || '';
            var name = '';
            $.each(services, function (_, s) { if (s.key === svc) { name = s.label; } });
            var run = function (index) {
                if (index) { layer.close(index); }
                if (busy) { return; }
                busy = true;
                $.post(API + '/' + svc + '/' + action, {}, function (res) {
                    if (res && res.code === 0) {
                        layer.msg(name + ' 已' + label, { icon: 1, time: 1500 });
                        loadStatus(false);
                    } else {
                        layer.msg((res && res.message) || (label + '失败'), { icon: 2, time: 3500 });
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || (label + '失败');
                    layer.msg(msg, { icon: 2, time: 3500 });
                }).always(function () { busy = false; });
            };

            var warn = {
                stop: '停止「' + name + '」会中断正在提供服务的站点，确定继续？',
                restart: '重启「' + name + '」会让站点短暂不可用，确定继续？'
            }[action];
            if (warn) {
                layer.confirm(warn, { icon: 3, title: '操作确认', btn: ['确定', '取消'] }, function (i) { run(i); });
            } else {
                run();
            }
        });
    }

    function loadStatus(showMsg) {
        $.get(API, function (res) {
            var data = (res && res.code === 0 && res.data) ? res.data : null;
            if (!data) {
                $('#onlineState').attr('style', 'color:#ff5722;').text('读取失败');
                return;
            }

            $('#apiUrl').text(data.api_url || '—');
            $('#onlineState').attr('style', data.online ? 'color:#00b42a;' : 'color:#ff5722;')
                .text(data.online ? '正常' : '不可达');
            $('#panelVersion').text((data.panel && data.panel.version) || '—');
            $('#apiVersion').text(data.panel && data.panel.api_version ? 'v' + data.panel.api_version : '—');
            $('#panelOs').text((data.panel && data.panel.os) || '—');
            $('#phpVersions').text((data.php && data.php.length)
                ? $.map(data.php, function (p) { return p.name || ('PHP ' + p.version); }).join(' / ')
                : '—');

            if (data.online) {
                $('#offlineBox').hide();
            } else {
                $('#offlineBox').show().html('面板不可达：' + esc(data.message || '请检查「应用设置 → 连接设置」的面板地址与接口密钥，以及面板是否已启动。'));
            }

            services = data.services || [];
            $.each(services, function (_, s) {
                if (s.key === 'php') {
                    s.meta = (data.php && data.php.length)
                        ? '已装版本：' + esc($.map(data.php, function (p) { return p.name || ('PHP ' + p.version); }).join('、'))
                        : '';
                }
            });
            renderGrid();

            $('#svcNotes').html($.map(data.notes || [], function (n) { return '<div>· ' + esc(n) + '</div>'; }).join(''));

            if (showMsg) {
                layer.msg('状态已刷新', { icon: 1, time: 1200 });
            }
        }).fail(function () {
            $('#onlineState').attr('style', 'color:#ff5722;').text('请求失败');
            $('#offlineBox').show().html('无法请求服务状态接口，请确认已登录且网络正常。');
        });
    }

    $('#btnRefresh').on('click', function () { loadStatus(true); });

    loadStatus(false);
});
</script>
</body>
</html>
