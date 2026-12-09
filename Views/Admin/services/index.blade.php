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
        :root {
            --svc-primary: #16baaa;
            --svc-primary-dark: #0f9c8f;
            --svc-text: #1f2329;
            --svc-sub: #86909c;
            --svc-line: #eceff3;
            --svc-bg: #f7f9fb;
        }
        body { background: var(--svc-bg); }
        .svc-wrap { padding: 16px 16px 24px; }

        /* ── 顶部横幅 ── */
        .svc-hero {
            position: relative; overflow: hidden;
            border-radius: 10px;
            background: linear-gradient(120deg, #16baaa 0%, #14a79d 45%, #2f7cf6 100%);
            color: #fff;
            padding: 20px 24px;
            display: flex; flex-wrap: wrap; gap: 16px;
            align-items: center; justify-content: space-between;
            box-shadow: 0 8px 22px rgba(22, 186, 170, .22);
        }
        .svc-hero::after {
            content: ""; position: absolute; right: -70px; top: -90px;
            width: 240px; height: 240px; border-radius: 50%;
            background: rgba(255, 255, 255, .12);
        }
        .svc-hero::before {
            content: ""; position: absolute; right: 90px; bottom: -110px;
            width: 200px; height: 200px; border-radius: 50%;
            background: rgba(255, 255, 255, .08);
        }
        .svc-hero-main { position: relative; z-index: 1; }
        .svc-hero-title { font-size: 22px; font-weight: 600; letter-spacing: .5px; display: flex; align-items: center; gap: 10px; }
        .svc-hero-title .fa { font-size: 22px; opacity: .9; }
        .svc-hero-sub { margin-top: 6px; font-size: 13px; color: rgba(255, 255, 255, .82); }
        .svc-hero-sub .mono { font-family: Consolas, Monaco, monospace; color: #fff; }
        .svc-hero-side { position: relative; z-index: 1; display: flex; align-items: center; gap: 18px; }
        .svc-summary { display: flex; gap: 10px; }
        .svc-summary .chip {
            min-width: 66px; text-align: center; padding: 8px 12px;
            border-radius: 8px; background: rgba(255, 255, 255, .16);
            border: 1px solid rgba(255, 255, 255, .22);
            backdrop-filter: blur(4px);
        }
        .svc-summary .chip b { display: block; font-size: 18px; line-height: 1.2; }
        .svc-summary .chip span { font-size: 12px; color: rgba(255, 255, 255, .85); }
        .svc-hero .layui-btn-ghost {
            border: 1px solid rgba(255, 255, 255, .55); color: #fff;
            background: rgba(255, 255, 255, .12); border-radius: 8px;
            height: 34px; line-height: 32px; padding: 0 14px;
        }
        .svc-hero .layui-btn-ghost:hover { background: rgba(255, 255, 255, .22); }

        /* ── 面板信息条 ── */
        .svc-meta-bar {
            margin: 14px 0 0; background: #fff; border: 1px solid var(--svc-line);
            border-radius: 10px; padding: 14px 20px;
            display: flex; flex-wrap: wrap; gap: 10px 34px;
            font-size: 13px; color: var(--svc-sub);
            box-shadow: 0 2px 8px rgba(31, 35, 41, .04);
        }
        .svc-meta-bar .item { display: flex; align-items: center; gap: 8px; }
        .svc-meta-bar .item b { color: var(--svc-text); font-weight: 500; }
        .svc-meta-bar .dot { width: 6px; height: 6px; border-radius: 50%; background: #c9cdd4; }
        .svc-meta-bar .dot.ok { background: #00b42a; }
        .svc-meta-bar .dot.bad { background: #f53f3f; }

        /* ── 离线提示 ── */
        .svc-alert {
            margin-top: 14px; border-radius: 10px; padding: 12px 16px;
            background: #fff4ec; border: 1px solid #ffd8bf; color: #d25f00;
            font-size: 13px; line-height: 1.7; display: none;
        }
        .svc-alert .fa { margin-right: 6px; }

        /* ── 服务卡片 ── */
        .svc-grid { margin-top: 16px; }
        .svc-card {
            position: relative; background: #fff;
            border: 1px solid var(--svc-line); border-radius: 10px;
            padding: 18px 18px 16px; height: 100%; box-sizing: border-box;
            box-shadow: 0 2px 10px rgba(31, 35, 41, .05);
            transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
            overflow: hidden;
        }
        .svc-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 26px rgba(31, 35, 41, .10);
            border-color: #dfe3e8;
        }
        .svc-card.is-off { opacity: .8; }
        .svc-card::before {
            content: ""; position: absolute; left: 0; top: 0; right: 0; height: 3px;
            background: var(--accent, var(--svc-primary));
        }
        .svc-top { display: flex; align-items: center; justify-content: space-between; }
        .svc-ico {
            width: 40px; height: 40px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: #fff;
            background: linear-gradient(135deg, var(--accent, var(--svc-primary)), var(--accent2, #16baaa));
            box-shadow: 0 6px 14px rgba(22, 186, 170, .18);
        }
        .svc-state {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: 12px; padding: 4px 10px; border-radius: 999px;
            background: #f2f3f5; color: #86909c;
        }
        .svc-state .pt { width: 7px; height: 7px; border-radius: 50%; background: #c9cdd4; }
        .svc-state.on { background: #e8ffea; color: #00b42a; }
        .svc-state.on .pt { background: #00b42a; animation: svcPulse 1.8s infinite; }
        .svc-state.off { background: #ffece8; color: #f53f3f; }
        .svc-state.off .pt { background: #f53f3f; }
        @keyframes svcPulse {
            0% { box-shadow: 0 0 0 0 rgba(0, 180, 42, .45); }
            70% { box-shadow: 0 0 0 6px rgba(0, 180, 42, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 180, 42, 0); }
        }
        .svc-name { margin-top: 14px; font-size: 16px; font-weight: 600; color: var(--svc-text); display: flex; align-items: center; gap: 8px; }
        .svc-name .code { font-size: 11px; font-weight: 400; color: var(--svc-sub); background: #f2f3f5; border-radius: 4px; padding: 2px 7px; font-family: Consolas, Monaco, monospace; }
        .svc-desc { margin-top: 8px; font-size: 12px; color: var(--svc-sub); line-height: 1.75; min-height: 42px; }
        .svc-info { margin: 10px 0 14px; padding-top: 12px; border-top: 1px dashed var(--svc-line); font-size: 12px; color: var(--svc-sub); min-height: 36px; display: flex; align-items: center; }
        .svc-info .kv { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .svc-info .tag {
            display: inline-block; padding: 2px 8px; border-radius: 4px;
            background: #f2f8f7; color: #0f9c8f; font-family: Consolas, Monaco, monospace; font-size: 11px;
        }
        .svc-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .svc-actions .layui-btn {
            height: 32px; line-height: 32px; padding: 0 14px; border-radius: 6px; font-size: 12px;
        }
        .svc-actions .layui-btn .fa { margin-right: 4px; }
        .svc-actions .layui-btn-primary { border-color: #e5e6eb; color: #4e5969; }
        .svc-actions .layui-btn-primary:hover { border-color: var(--svc-primary); color: var(--svc-primary); }
        .svc-actions .btn-stop { background: #fff; border: 1px solid #ffe0dd; color: #f53f3f; }
        .svc-actions .btn-stop:hover { background: #fff1f0; border-color: #ffbdb5; color: #f53f3f; }
        .svc-actions .layui-btn-disabled { opacity: .45; cursor: not-allowed; pointer-events: none; }

        /* ── 底部提示 ── */
        .svc-notes {
            margin-top: 16px; background: #fff; border: 1px solid var(--svc-line);
            border-radius: 10px; padding: 14px 18px;
            font-size: 12px; line-height: 1.9; color: var(--svc-sub);
        }
        .svc-notes .hd { color: var(--svc-text); font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .svc-notes .hd .fa { color: var(--svc-primary); margin-right: 6px; }

        /* ── 骨架屏 ── */
        .sk-card { background: #fff; border: 1px solid var(--svc-line); border-radius: 10px; padding: 18px; height: 190px; }
        .sk-line { height: 12px; border-radius: 6px; margin-bottom: 12px; background: linear-gradient(90deg, #f2f3f5 25%, #e9ebef 37%, #f2f3f5 63%); background-size: 400% 100%; animation: skShine 1.4s ease infinite; }
        .sk-line.w60 { width: 60%; } .sk-line.w40 { width: 40%; } .sk-line.w80 { width: 80%; }
        @keyframes skShine { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }

        @media (prefers-reduced-motion: reduce) {
            * { animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
        @media (max-width: 768px) {
            .svc-hero { padding: 16px 18px; }
            .svc-hero-side { width: 100%; justify-content: space-between; }
        }
    </style>
</head>
<body>
<div class="pear-container svc-wrap">
    <div class="svc-hero">
        <div class="svc-hero-main">
            <div class="svc-hero-title"><i class="fa fa-cogs"></i> 服务管理</div>
            <div class="svc-hero-sub">
                由本机 CmsProPC 面板托管的基础服务 · 连接地址 <span class="mono" id="heroApi">—</span>
            </div>
        </div>
        <div class="svc-hero-side">
            <div class="svc-summary">
                <div class="chip"><b id="statOn">—</b><span>运行中</span></div>
                <div class="chip"><b id="statOff">—</b><span>已停止</span></div>
                <div class="chip"><b id="statUnknown">—</b><span>未知</span></div>
            </div>
            <button type="button" class="layui-btn layui-btn-ghost" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新状态</button>
        </div>
    </div>

    <div class="svc-meta-bar">
        <div class="item"><span class="dot" id="connDot"></span>面板<b id="connText">读取中…</b></div>
        <div class="item">面板版本<b id="panelVersion">—</b></div>
        <div class="item">接口版本<b id="apiVersion">—</b></div>
        <div class="item">系统<b id="panelOs">—</b></div>
        <div class="item">PHP 版本<b id="phpVersions">—</b></div>
    </div>

    <div class="svc-alert" id="offlineBox"><i class="fa fa-exclamation-triangle"></i><span id="offlineText"></span></div>

    <div class="layui-row layui-col-space16 svc-grid" id="svcGrid"></div>

    <div class="svc-notes" id="svcNotes"></div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'jquery'], function () {
    var layer = layui.layer, $ = layui.jquery;
    var API = '/admin/cmspro/vhost/api/services';
    var busy = false;
    var services = [];
    var offline = false;

    var LOOK = {
        nginx: { icon: 'fa-server', accent: '#16baaa', accent2: '#3ecfc1', code: 'nginx' },
        php:   { icon: 'fa-code',   accent: '#7c6cf7', accent2: '#a89bff', code: 'php-fpm / php-cgi' },
        mysql: { icon: 'fa-database', accent: '#ff9f43', accent2: '#ffc069', code: 'mysqld' },
        redis: { icon: 'fa-bolt',   accent: '#f5484a', accent2: '#ff8a8c', code: 'redis-server' }
    };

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

    function skeleton() {
        var html = '';
        for (var i = 0; i < 4; i++) {
            html += '<div class="layui-col-md3 layui-col-sm6"><div class="sk-card">'
                + '<div class="sk-line w40"></div><div class="sk-line w60" style="height:18px;margin-top:18px;"></div>'
                + '<div class="sk-line w80"></div><div class="sk-line w60"></div><div class="sk-line w40"></div>'
                + '</div></div>';
        }
        $('#svcGrid').html(html);
    }

    function stateBadge(running) {
        if (running === true) { return '<span class="svc-state on"><i class="pt"></i>运行中</span>'; }
        if (running === false) { return '<span class="svc-state off"><i class="pt"></i>已停止</span>'; }
        return '<span class="svc-state"><i class="pt"></i>未知</span>';
    }

    function metaBlock(s) {
        if (s.key === 'php') {
            var tags = $.map(s.phpTags || [], function (t) { return '<span class="tag">' + esc(t) + '</span>'; }).join('');
            return '<div class="kv">已装版本 ' + (tags || '<span style="color:#c9cdd4;">面板未返回</span>') + '</div>';
        }
        return '<div class="kv">' + esc(s.metaText || '版本与端口请到面板控制台查看') + '</div>';
    }

    function actions(s) {
        var dis = offline ? ' layui-btn-disabled' : '';
        var html = '';
        if (s.running === true) {
            html += '<button type="button" class="layui-btn layui-btn-sm' + dis + '" data-svc="' + esc(s.key) + '" data-action="restart" data-permission="cmspro.vhost.service.operate"><i class="fa fa-refresh"></i>重启</button>';
            html += '<button type="button" class="layui-btn layui-btn-sm btn-stop' + dis + '" data-svc="' + esc(s.key) + '" data-action="stop" data-permission="cmspro.vhost.service.operate"><i class="fa fa-stop"></i>停止</button>';
        } else {
            html += '<button type="button" class="layui-btn layui-btn-sm' + dis + '" data-svc="' + esc(s.key) + '" data-action="start" data-permission="cmspro.vhost.service.operate"><i class="fa fa-play"></i>启动</button>';
            html += '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary' + dis + '" data-svc="' + esc(s.key) + '" data-action="restart" data-permission="cmspro.vhost.service.operate"><i class="fa fa-refresh"></i>重启</button>';
        }
        return html;
    }

    function renderGrid() {
        var counts = { on: 0, off: 0, unknown: 0 };
        var html = '';
        $.each(services, function (_, s) {
            if (s.running === true) { counts.on++; } else if (s.running === false) { counts.off++; } else { counts.unknown++; }
            var look = LOOK[s.key] || { icon: 'fa-cube', accent: '#16baaa', accent2: '#3ecfc1', code: s.key };
            html += ''
                + '<div class="layui-col-md3 layui-col-sm6">'
                + '<div class="svc-card' + (s.running === false ? ' is-off' : '') + '" style="--accent:' + look.accent + ';--accent2:' + look.accent2 + ';">'
                + '<div class="svc-top">'
                + '<div class="svc-ico"><i class="fa ' + look.icon + '"></i></div>'
                + stateBadge(s.running)
                + '</div>'
                + '<div class="svc-name">' + esc(s.label) + '<span class="code">' + esc(look.code) + '</span></div>'
                + '<div class="svc-desc">' + esc(s.desc) + '</div>'
                + '<div class="svc-info">' + metaBlock(s) + '</div>'
                + '<div class="svc-actions">' + actions(s) + '</div>'
                + '</div></div>';
        });
        $('#svcGrid').html(html);

        $('#statOn').text(counts.on);
        $('#statOff').text(counts.off);
        $('#statUnknown').text(counts.unknown);

        bindActions();
        hidePermButtons();
    }

    function bindActions() {
        $('#svcGrid').off('click', '[data-svc]').on('click', '[data-svc]', function () {
            if ($(this).hasClass('layui-btn-disabled')) { return; }
            var svc = $(this).data('svc');
            var action = $(this).data('action');
            var label = { start: '启动', stop: '停止', restart: '重启' }[action] || '';
            var name = svc;
            $.each(services, function (_, s) { if (s.key === svc) { name = s.label; } });

            var run = function (index) {
                if (index) { layer.close(index); }
                if (busy) { return; }
                busy = true;
                $.post(API + '/' + svc + '/' + action, {}, function (res) {
                    if (res && res.code === 0) {
                        layer.msg(name + ' 已' + label, { icon: 1, time: 1500 });
                        setTimeout(function () { loadStatus(false); }, 300);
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
                restart: '重启「' + name + '」会让相关站点短暂不可用，确定继续？'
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
                $('#connDot').attr('class', 'dot bad');
                $('#connText').text('读取失败');
                return;
            }

            offline = !data.online;
            var url = data.api_url || '—';
            $('#heroApi').text(url);
            $('#connDot').attr('class', 'dot ' + (data.online ? 'ok' : 'bad'));
            $('#connText').text(data.online ? '连接正常' : '不可达');
            $('#panelVersion').text((data.panel && data.panel.version) || '—');
            $('#apiVersion').text(data.panel && data.panel.api_version ? 'v' + data.panel.api_version : '—');
            $('#panelOs').text((data.panel && data.panel.os) || '—');

            var phpNames = $.map(data.php || [], function (p) { return p.name || ('PHP ' + p.version); });
            $('#phpVersions').text(phpNames.length ? phpNames.join(' / ') : '—');

            if (data.online) {
                $('#offlineBox').hide();
            } else {
                $('#offlineText').text('面板不可达：' + (data.message || '请检查「应用设置 → 连接设置」的面板地址与接口密钥，以及面板是否已启动。'));
                $('#offlineBox').show();
            }

            services = data.services || [];
            $.each(services, function (_, s) {
                s.phpTags = (s.key === 'php') ? phpNames : [];
            });
            renderGrid();

            $('#svcNotes').html('<div class="hd"><i class="fa fa-lightbulb-o"></i>操作说明</div>'
                + $.map(data.notes || [], function (n) { return '<div>· ' + esc(n) + '</div>'; }).join(''));

            if (showMsg) {
                layer.msg('状态已刷新', { icon: 1, time: 1200 });
            }
        }).fail(function () {
            offline = true;
            $('#connDot').attr('class', 'dot bad');
            $('#connText').text('请求失败');
            $('#offlineText').text('无法请求服务状态接口，请确认已登录且网络正常。');
            $('#offlineBox').show();
        });
    }

    $('#btnRefresh').on('click', function () {
        skeleton();
        loadStatus(true);
    });

    skeleton();
    loadStatus(false);
});
</script>
</body>
</html>
