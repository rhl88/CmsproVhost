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
        /* 无新版时隐藏「更新到 vX」按钮；layui 只有 .layui-hide，这里补一个本地 hidden */
        .hidden { display: none !important; }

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
        .svc-actions .btn-update { background: #ff7d00; border: 1px solid #ff7d00; color: #fff; }
        .svc-actions .btn-update:hover:not(.layui-btn-disabled) { background: #e06f00; border-color: #e06f00; color: #fff; }
        .svc-ver { display: inline-flex; align-items: center; gap: 6px; margin-right: 8px; }
        .svc-ver .cur { color: var(--svc-sub); }
        .svc-ver .can { color: #ff7d00; font-weight: 600; }
        .svc-meta-bar .btn-mini { height: 24px; line-height: 22px; padding: 0 10px; font-size: 12px; border-radius: 4px; }
        .svc-meta-bar .btn-mini.upd { background: #ff7d00; border-color: #ff7d00; color: #fff; }

        /* ── 服务设置弹层 ── */
        .set-wrap { padding: 0 18px 14px; }
        .set-tabs { margin: 0; }
        .set-tabs .layui-tab-title { border-bottom: 1px solid var(--svc-line); }
        .set-tabs .layui-tab-title li { font-size: 13px; color: var(--svc-sub); }
        .set-tabs .layui-tab-title li.layui-this { color: var(--svc-primary); font-weight: 600; }
        .set-pane { padding-top: 14px; }
        .set-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
        .set-item { border: 1px solid var(--svc-line); border-radius: 8px; padding: 10px 12px; background: #fafbfc; min-width: 0; }
        .set-item .k { font-size: 12px; color: var(--svc-sub); }
        .set-item .v { margin-top: 5px; font-size: 13px; color: var(--svc-text); word-break: break-all; font-family: Consolas, Monaco, monospace; }
        .set-bar { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 10px; }
        .set-bar .layui-btn { height: 32px; line-height: 32px; border-radius: 6px; padding: 0 12px; font-size: 12px; }
        .set-bar .layui-input { height: 32px; border-radius: 6px; }
        .set-file { font-size: 12px; color: var(--svc-sub); font-family: Consolas, Monaco, monospace; word-break: break-all; }
        .set-editor { width: 100%; height: 322px; resize: vertical; border: 1px solid #e5e6eb; border-radius: 8px; padding: 10px 12px; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.7; background: #fbfcfd; color: #1f2329; box-sizing: border-box; }
        .set-editor:focus { border-color: var(--svc-primary); outline: none; }
        .set-log { height: 300px; overflow: auto; margin: 0; background: #0f1419; color: #d7dde5; border-radius: 8px; padding: 12px 14px; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.7; white-space: pre-wrap; word-break: break-all; }
        .set-note { font-size: 12px; color: var(--svc-sub); line-height: 1.8; margin-top: 10px; }
        .set-load { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .set-load .cell { border: 1px solid var(--svc-line); border-radius: 8px; padding: 12px 14px; background: #fff; min-width: 0; }
        .set-load .cell .k { font-size: 12px; color: var(--svc-sub); }
        .set-load .cell .v { margin-top: 6px; font-size: 18px; font-weight: 600; color: var(--svc-text); word-break: break-all; }
        .set-load .cell .v small { font-size: 12px; font-weight: 400; color: var(--svc-sub); margin-left: 4px; }
        .set-empty { padding: 28px 0; text-align: center; color: var(--svc-sub); font-size: 13px; }
        .set-sub { display: flex; align-items: center; gap: 8px; margin: 18px 0 10px; font-size: 13px; font-weight: 600; color: var(--svc-text); }
        .set-sub:first-child { margin-top: 0; }
        .set-sub .tip { font-weight: 400; font-size: 12px; color: var(--svc-sub); }
        .set-sub .rt { margin-left: auto; display: flex; gap: 8px; }
        .set-sub .rt .layui-btn { height: 28px; line-height: 28px; padding: 0 10px; font-size: 12px; border-radius: 6px; }
        .set-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
        .set-field { border: 1px solid var(--svc-line); border-radius: 8px; padding: 9px 12px; background: #fafbfc; min-width: 0; }
        .set-field .k { font-size: 12px; color: var(--svc-sub); display: flex; align-items: center; gap: 6px; }
        .set-field .k .unit { color: #a9aeb8; }
        .set-field .k .fa { color: #b8bec9; cursor: help; }
        .set-field .v { margin-top: 6px; }
        .set-field .layui-input { height: 32px; border-radius: 6px; font-family: Consolas, Monaco, monospace; font-size: 12px; }
        .set-actions { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
        .set-actions .layui-btn { height: 32px; line-height: 32px; border-radius: 6px; padding: 0 14px; font-size: 12px; }
        .ext-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .ext-item { display: flex; align-items: center; gap: 8px; border: 1px solid var(--svc-line); border-radius: 8px; padding: 8px 10px; background: #fff; font-size: 12px; }
        .ext-item .nm { font-family: Consolas, Monaco, monospace; color: var(--svc-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ext-item .st { margin-left: auto; flex-shrink: 0; }
        .ext-item .st .on { color: #00b42a; }
        .ext-item .st .off { color: #c9cdd4; }
        .ext-item .st .builtin { color: #86909c; }
        .ext-item .op { flex-shrink: 0; }
        .ext-item .op a { color: var(--svc-primary); cursor: pointer; }
        .ext-item .op a.disabled { color: #c9cdd4; cursor: not-allowed; }
        .bl-list { max-height: 180px; overflow: auto; border: 1px solid var(--svc-line); border-radius: 8px; background: #fff; }
        .bl-row { display: flex; align-items: center; gap: 10px; padding: 8px 12px; font-size: 12px; border-bottom: 1px dashed var(--svc-line); }
        .bl-row:last-child { border-bottom: 0; }
        .bl-row .nm { font-family: Consolas, Monaco, monospace; color: var(--svc-text); }
        .bl-row .sz { margin-left: auto; color: var(--svc-sub); }
        .bl-row .cur { color: #00b42a; font-size: 11px; }
        .df-box { width: 100%; height: 96px; resize: vertical; border: 1px solid #e5e6eb; border-radius: 8px; padding: 9px 12px; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.7; background: #fbfcfd; box-sizing: border-box; }
        @media (max-width: 768px) {
            .set-grid, .set-load, .set-form, .ext-grid { grid-template-columns: 1fr; }
        }

        /* ── 版本更新弹层（layer type 1） ── */
        .upd-ver { display: flex; align-items: center; gap: 10px; margin: 4px 0 14px; }
        .upd-ver .box { flex: 1; min-width: 0; padding: 9px 12px; border: 1px solid #e5e6eb; border-radius: 6px; background: #f7f8fa; font-size: 12px; color: var(--svc-sub); }
        .upd-ver .box b { display: block; font-size: 15px; color: var(--svc-text); margin-top: 3px; font-weight: 600; }
        .upd-ver .box.next { background: #fff7e8; border-color: #ffd591; }
        .upd-ver .box.next b { color: #d25f00; }
        .upd-ver .arrow { color: #ff7d00; font-size: 16px; flex-shrink: 0; }
        .upd-row { font-size: 13px; color: var(--svc-sub); margin-bottom: 10px; }
        .upd-row b { color: var(--svc-text); font-weight: 500; }
        .upd-chg-h { font-size: 12px; color: #4e5969; margin-bottom: 6px; }
        .upd-chg { max-height: 24vh; overflow: auto; background: #f7f8fa; border: 1px solid #e5e6eb; border-radius: 6px; padding: 10px 12px; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.7; white-space: pre-wrap; word-break: break-word; color: #4e5969; }
        .upd-tip { margin-top: 12px; font-size: 12px; color: var(--svc-sub); line-height: 1.8; }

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
            <button type="button" class="layui-btn layui-btn-ghost" id="btnCheckUpdates"><i class="fa fa-arrow-circle-up"></i> 检查更新</button>
            <button type="button" class="layui-btn layui-btn-ghost" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新状态</button>
        </div>
    </div>

    <div class="svc-meta-bar">
        <div class="item"><span class="dot" id="connDot"></span>面板<b id="connText">读取中…</b></div>
        <div class="item">面板版本<b id="panelVersion">—</b><button type="button" class="layui-btn layui-btn-sm btn-mini upd hidden" id="btnPanelUpgrade">更新</button></div>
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
layui.use(['layer', 'jquery', 'element'], function () {
    var layer = layui.layer, $ = layui.jquery, element = layui.element;
    var API = '/admin/cmspro/vhost/api/services';
    var busy = false;
    var services = [];
    var offline = false;
    // 版本更新：面板检查结果 + 各环境组件的检查结果（key → 结果）
    var updates = { panel: null, components: {} };
    var updating = false;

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

    // 组件版本：当前由面板本机探测，可更新版本来自版本服务「面板维护」
    function verBlock(s) {
        var it = updates.components[s.key];
        if (!it) { return ''; }
        var cur = it.current ? ('v' + it.current) : '未探测';
        var html = '<span class="svc-ver"><span class="cur">当前 ' + esc(cur) + '</span>';
        if (it.hasUpdate && it.latest) {
            html += '<span class="can">→ 可更新 v' + esc(it.latest) + '</span>';
        }
        return html + '</span>';
    }

    function actions(s) {
        var dis = offline ? ' layui-btn-disabled' : '';
        var html = '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary' + dis + '" data-config="' + esc(s.key) + '" data-permission="cmspro.vhost.service.view"><i class="fa fa-cogs"></i>设置</button>';
        var it = updates.components[s.key];
        if (it && it.hasUpdate && it.latest) {
            html += '<button type="button" class="layui-btn layui-btn-sm btn-update' + dis + '" data-update-key="' + esc(s.key) + '" data-permission="cmspro.vhost.service.operate"><i class="fa fa-arrow-circle-up"></i>更新到 v' + esc(it.latest) + '</button>';
        }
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
                + '<div class="svc-info">' + verBlock(s) + metaBlock(s) + '</div>'
                + '<div class="svc-actions">' + actions(s) + '</div>'
                + '</div></div>';
        });
        $('#svcGrid').html(html);

        $('#statOn').text(counts.on);
        $('#statOff').text(counts.off);
        $('#statUnknown').text(counts.unknown);

        bindActions();
        hidePermButtons();
        renderPanelUpdate();
    }

    function bindActions() {
        $('#svcGrid').off('click', '[data-config]').on('click', '[data-config]', function () {
            if ($(this).hasClass('layui-btn-disabled')) { return; }
            var key = $(this).data('config');
            var svc = null;
            $.each(services, function (_, s) { if (s.key === key) { svc = s; } });
            if (svc) { openSettings(svc); }
        });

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

    // ══ 服务设置弹层 ══
    var setSvc = null;
    var setDetail = null;
    var setLogLoaded = false;
    var setParamLoaded = false;

    function openSettings(s) {
        setSvc = s;
        setDetail = null;
        setLogLoaded = false;
        setParamLoaded = false;

        var html = ''
            + '<div class="set-wrap">'
            + '<div class="layui-tab layui-tab-brief set-tabs">'
            + '<ul class="layui-tab-title">'
            + '<li class="layui-this" lay-id="info">服务</li>'
            + '<li lay-id="params">参数</li>'
            + '<li lay-id="config">配置文件</li>'
            + '<li lay-id="log">日志</li>'
            + '<li lay-id="load">负载</li>'
            + '</ul>'
            + '<div class="layui-tab-content">'
            + '<div class="layui-tab-item layui-show"><div class="set-pane" id="setInfo"><div class="set-empty">加载中…</div></div></div>'
            + '<div class="layui-tab-item"><div class="set-pane" id="paramBox"><div class="set-empty">切换到本页后自动加载…</div></div></div>'
            + '<div class="layui-tab-item"><div class="set-pane">'
            + '  <div class="set-bar"><span class="set-file" id="cfgFile">—</span><span style="flex:1"></span>'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="cfgReload"><i class="fa fa-refresh"></i> 重新读取</button>'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="cfgSave" data-permission="cmspro.vhost.service.operate"><i class="fa fa-save"></i> 仅保存</button>'
            + '    <button type="button" class="layui-btn" id="cfgSaveReload" data-permission="cmspro.vhost.service.operate"><i class="fa fa-check"></i> 保存并重载</button>'
            + '  </div>'
            + '  <textarea class="set-editor" id="cfgContent" spellcheck="false" placeholder="读取中…"></textarea>'
            + '  <div class="set-note">保存前面板会自动备份原文件；Nginx / PHP / MySQL 会先做语法校验，校验失败立即回滚，不会把坏配置留在盘上。</div>'
            + '</div></div>'
            + '<div class="layui-tab-item"><div class="set-pane">'
            + '  <div class="set-bar">'
            + '    <select id="logType" class="layui-input" style="width:190px;"></select>'
            + '    <input id="logLines" class="layui-input" style="width:90px;" value="200" title="显示行数">'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="logRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="logClear" data-permission="cmspro.vhost.service.operate"><i class="fa fa-eraser"></i> 清空</button>'
            + '    <span class="set-file" id="logFile"></span>'
            + '  </div>'
            + '  <pre class="set-log" id="logBox">切换到本页后自动加载…</pre>'
            + '</div></div>'
            + '<div class="layui-tab-item"><div class="set-pane">'
            + '  <div class="set-bar"><button type="button" class="layui-btn layui-btn-primary" id="loadRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '  <span class="set-file" id="loadTime"></span></div>'
            + '  <div id="loadBox"><div class="set-empty">加载中…</div></div>'
            + '</div></div>'
            + '</div></div></div>';

        layer.open({
            type: 1,
            title: '服务设置 · ' + esc(s.label),
            area: ['960px', '660px'],
            maxmin: true,
            shadeClose: false,
            content: html,
            success: function (layero) {
                layero.find('.set-tabs .layui-tab-title li').on('click', function () {
                    var id = $(this).attr('lay-id');
                    if (id === 'params' && !setParamLoaded) { setParamLoaded = true; loadParams(); }
                    if (id === 'config') { loadConfig(); }
                    if (id === 'log' && !setLogLoaded) { setLogLoaded = true; loadLog(); }
                    if (id === 'load') { loadLoad(); }
                });
                layero.find('#cfgReload').on('click', loadConfig);
                layero.find('#cfgSave').on('click', function () { saveConfig(false); });
                layero.find('#cfgSaveReload').on('click', function () { saveConfig(true); });
                layero.find('#logRefresh').on('click', loadLog);
                layero.find('#logClear').on('click', clearLog);
                layero.find('#loadRefresh').on('click', loadLoad);
                loadDetail();
                loadConfig();
                setTimeout(hidePermButtons, 50);
            },
            end: function () { setSvc = null; setDetail = null; }
        });
    }

    function loadDetail() {
        $.get(API + '/' + setSvc.key + '/detail', function (res) {
            if (!res || res.code !== 0) {
                $('#setInfo').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取服务信息失败') + '</div>');
                return;
            }
            setDetail = res.data || {};
            var d = setDetail;
            var rows = [
                ['运行状态', d.running ? '运行中' : '已停止'],
                ['版本', d.version || '未探测'],
                ['端口', d.port ? String(d.port) : '—'],
                ['二进制', d.bin || '—'],
                ['配置文件', d.config_file || '—'],
                ['数据目录', d.data_dir || '—']
            ];
            var html = '<div class="set-grid">';
            rows.forEach(function (r) {
                html += '<div class="set-item"><div class="k">' + esc(r[0]) + '</div><div class="v">' + esc(r[1]) + '</div></div>';
            });
            html += '</div>';

            var logs = Array.isArray(d.logs) ? d.logs : [];
            if (logs.length) {
                html += '<div class="set-note" style="margin-top:14px;">日志文件</div><div class="set-grid">';
                logs.forEach(function (l) {
                    html += '<div class="set-item"><div class="k">' + esc(l.label || l.key) + (l.exists ? '' : ' · 尚未生成') + '</div><div class="v">' + esc(l.path || '') + '</div></div>';
                });
                html += '</div>';
                var opts = '';
                logs.forEach(function (l) { opts += '<option value="' + esc(l.key) + '">' + esc(l.label || l.key) + '</option>'; });
                $('#logType').html(opts);
            }
            $('#setInfo').html(html);
        }).fail(function (xhr) {
            $('#setInfo').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取服务信息失败') + '</div>');
        });
    }

    function loadConfig() {
        if (!setSvc) { return; }
        $('#cfgContent').val('').attr('placeholder', '读取中…');
        $('#cfgFile').text('—');
        $.get(API + '/' + setSvc.key + '/config', function (res) {
            if (res && res.code === 0) {
                var d = res.data || {};
                $('#cfgContent').val(d.content || '');
                $('#cfgFile').text((d.file || '') + (d.mtime ? ' · ' + d.mtime : ''));
            } else {
                $('#cfgContent').val('').attr('placeholder', (res && res.message) || '读取配置失败');
                layer.msg((res && res.message) || '读取配置失败', { icon: 2, time: 3500 });
            }
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || '读取配置失败';
            $('#cfgContent').val('').attr('placeholder', msg);
            layer.msg(msg, { icon: 2, time: 3500 });
        });
    }

    function saveConfig(reload) {
        if (!setSvc) { return; }
        var content = $('#cfgContent').val();
        if (!content || !String(content).trim()) {
            layer.msg('配置内容不能为空', { icon: 2 });
            return;
        }
        var tip = reload
            ? '保存后会立即重载「' + esc(setSvc.label) + '」，相关站点可能短暂中断，确定继续？'
            : '确定保存「' + esc(setSvc.label) + '」的配置文件？';
        layer.confirm(tip, { icon: 3, title: '保存配置', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg(reload ? '正在保存并重载…' : '正在保存…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/config', { content: content, reload: reload ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '配置已保存', { icon: 1, time: 2500 });
                    loadConfig();
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '保存失败', { icon: 2, time: 6000 });
            });
        });
    }

    function loadLog() {
        if (!setSvc) { return; }
        var type = $('#logType').val() || '';
        var lines = parseInt($('#logLines').val(), 10) || 200;
        $('#logBox').text('加载中…');
        $.get(API + '/' + setSvc.key + '/log', { type: type, lines: lines }, function (res) {
            if (res && res.code === 0) {
                var d = res.data || {};
                $('#logFile').text(d.file || '');
                $('#logBox').text(d.content || '（空）');
                var box = $('#logBox')[0];
                if (box) { box.scrollTop = box.scrollHeight; }
            } else {
                $('#logFile').text('');
                $('#logBox').text((res && res.message) || '读取日志失败');
            }
        }).fail(function (xhr) {
            $('#logBox').text((xhr.responseJSON && xhr.responseJSON.message) || '读取日志失败');
        });
    }

    function fmtMetric(key, val) {
        if (val === null || val === undefined || val === '') { return '—'; }
        var n = Number(val);
        if (key === 'memory_mb') { return isFinite(n) ? n + ' <small>MB</small>' : esc(val); }
        if (key === 'Uptime' || key === 'uptime_in_seconds') {
            if (!isFinite(n)) { return esc(val); }
            var d = Math.floor(n / 86400), h = Math.floor(n % 86400 / 3600), m = Math.floor(n % 3600 / 60);
            return (d ? d + ' 天 ' : '') + (h || d ? h + ' 小时 ' : '') + m + ' 分钟';
        }
        if (key === 'Bytes_received' || key === 'Bytes_sent') {
            if (!isFinite(n)) { return esc(val); }
            if (n < 1048576) { return (n / 1024).toFixed(1) + ' <small>KB</small>'; }
            if (n < 1073741824) { return (n / 1048576).toFixed(1) + ' <small>MB</small>'; }
            return (n / 1073741824).toFixed(2) + ' <small>GB</small>';
        }
        if (isFinite(n) && String(val).trim() !== '') { return n.toLocaleString(); }
        return esc(val);
    }

    function loadLoad() {
        if (!setSvc) { return; }
        $('#loadBox').html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/load', function (res) {
            if (!res || res.code !== 0) {
                $('#loadBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取负载失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var html = '<div class="set-load">';
            html += '<div class="cell"><div class="k">运行状态</div><div class="v">' + (d.running ? '运行中' : '已停止') + '</div></div>';
            if (d.processes !== undefined) {
                html += '<div class="cell"><div class="k">进程数</div><div class="v">' + esc(d.processes) + '</div></div>';
            }
            if (d.memory_mb !== undefined) {
                html += '<div class="cell"><div class="k">内存占用</div><div class="v">' + fmtMetric('memory_mb', d.memory_mb) + '</div></div>';
            }
            var st = d.status || {};
            Object.keys(st).forEach(function (k) {
                html += '<div class="cell"><div class="k">' + esc(k) + '</div><div class="v">' + fmtMetric(k, st[k]) + '</div></div>';
            });
            html += '</div>';
            if (d.note) {
                html += '<div class="set-note">' + esc(d.note) + '</div>';
            }
            $('#loadBox').html(html);
            $('#loadTime').text(d.collected || '');
        }).fail(function (xhr) {
            $('#loadBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取负载失败') + '</div>');
        });
    }

    // ══ 参数与进阶运维 ══
    function fmtBytes(n) {
        n = Number(n) || 0;
        if (n >= 1073741824) { return (n / 1073741824).toFixed(2) + ' GB'; }
        if (n >= 1048576) { return (n / 1048576).toFixed(2) + ' MB'; }
        if (n >= 1024) { return (n / 1024).toFixed(1) + ' KB'; }
        return n + ' B';
    }

    function clearLog() {
        if (!setSvc) { return; }
        var type = $('#logType').val() || '';
        layer.confirm('确定清空「' + esc(setSvc.label) + '」的当前日志？清空后不可恢复。', { icon: 3, title: '清空日志', btn: ['清空', '取消'] }, function (i) {
            layer.close(i);
            $.post(API + '/' + setSvc.key + '/log/clear', { type: type }, function (res) {
                if (res && res.code === 0) {
                    layer.msg((res.message) || '日志已清空', { icon: 1, time: 2200 });
                    loadLog();
                } else {
                    layer.msg((res && res.message) || '清空失败', { icon: 2, time: 3500 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '清空失败', { icon: 2, time: 3500 });
            });
        });
    }

    function loadMemGuard() {
        var box = $('#mgBox');
        if (!box.length) { return; }
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/mysql/mem-guard', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取内存保护状态失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var btn = $('#mgToggle');
            btn.data('enable', !!d.enabled).text(d.enabled ? '关闭' : '开启');
            btn.toggleClass('layui-btn-danger', !!d.enabled);
            $('#mgTip').text(d.note || '');
            var pids = Array.isArray(d.pids) ? d.pids : [];
            var html = '<div class="set-note">' + (d.enabled ? '已开启' : '未开启') + '</div>';
            if (pids.length) {
                html += '<div class="set-grid">';
                pids.forEach(function (pid) {
                    var v = (d.values && d.values[String(pid)]) || '—';
                    html += '<div class="set-item"><div class="k">进程 ' + esc(pid) + '</div><div class="v">' + esc(v) + '</div></div>';
                });
                html += '</div>';
            } else {
                html += '<div class="set-note">MySQL 未运行，启动后会自动应用。</div>';
            }
            box.html(html);
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取内存保护状态失败') + '</div>');
        });
    }

    function toggleMemGuard() {
        var enable = !$('#mgToggle').data('enable');
        var tip = enable
            ? '开启后 mysqld 会被标记为「永不被系统 OOM 杀死」，内存不足时系统会优先杀其他进程，严重时可能影响整机。确定开启？'
            : '关闭后 mysqld 恢复正常优先级/OOM 评分。确定关闭？';
        layer.confirm(tip, { icon: 3, title: enable ? '开启内存保护' : '关闭内存保护', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在应用…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/mysql/mem-guard', { enable: enable ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg(res.message || '已更新', { icon: 1, time: 3000 });
                    loadMemGuard();
                } else {
                    layer.alert((res && res.message) || '设置失败', { icon: 2, title: '设置失败' });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.alert((xhr.responseJSON && xhr.responseJSON.message) || '设置失败', { icon: 2, title: '设置失败' });
            });
        });
    }

    function installExtension() {
        var name = String($('#extName').val() || '').trim().toLowerCase();
        var url = String($('#extUrl').val() || '').trim();
        if (!/^[a-z][a-z0-9_]{1,31}$/.test(name)) { layer.msg('扩展名只能是小写字母、数字、下划线', { icon: 2 }); return; }
        if (!/^https?:\/\//i.test(url)) { layer.msg('请填写 http/https 下载地址', { icon: 2 }); return; }
        layer.confirm('安装「' + esc(name) + '」会下载扩展包并重启 PHP，站点可能短暂中断。确定继续？', { icon: 3, title: '安装扩展包', btn: ['安装', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在下载并安装，PHP 会重启，请稍候…', { icon: 16, time: 0, shade: 0.2 });
            $.ajax({
                url: API + '/php/extensions/install',
                type: 'POST',
                data: { name: name, url: url },
                timeout: 600000,
                success: function (res) {
                    layer.close(load);
                    if (res && res.code === 0) {
                        var d = res.data || {};
                        layer.alert((res.message || '安装完成') + '<br><br>文件：' + esc(d.file || '') + '<br>来源：' + esc(d.source || ''), { icon: 1, title: '安装完成' });
                        $('#extName').val('');
                        $('#extUrl').val('');
                        loadExtensions();
                        loadDetail();
                    } else {
                        layer.alert((res && res.message) || '安装失败', { icon: 2, title: '安装失败' });
                    }
                },
                error: function (xhr) {
                    layer.close(load);
                    layer.alert((xhr.responseJSON && xhr.responseJSON.message) || '安装失败', { icon: 2, title: '安装失败' });
                }
            });
        });
    }

    function loadNginxStatus() {
        var box = $('#nsBox');
        if (!box.length) { return; }
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/nginx/nginx-status', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取连接统计失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var btn = $('#nsToggle');
            btn.data('enable', !!d.enabled).text(d.enabled ? '关闭' : '开启');
            btn.toggleClass('layui-btn-danger', !!d.enabled);
            if (!d.enabled) {
                box.html('<div class="set-note">未开启。开启后 Nginx 会新增一个仅本机可访问的 stub_status 端点，「负载」页即可看到连接数、请求数。</div>');
                return;
            }
            var stats = d.stats || {};
            var keys = Object.keys(stats);
            if (!keys.length) {
                box.html('<div class="set-note">' + esc(d.message || '已开启，等待 Nginx 输出统计…') + '</div>');
                return;
            }
            var names = { Active: '当前连接', accepts: '累计接受', handled: '累计处理', requests: '累计请求', Reading: '读请求头', Writing: '写响应', Waiting: '空闲等待' };
            var html = '<div class="set-grid">';
            keys.forEach(function (k) {
                html += '<div class="set-item"><div class="k">' + esc(names[k] || k) + '</div><div class="v">' + esc(stats[k]) + '</div></div>';
            });
            html += '</div>';
            if (d.message) { html += '<div class="set-note" style="margin-top:8px;">' + esc(d.message) + '</div>'; }
            box.html(html);
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取连接统计失败') + '</div>');
        });
    }

    function toggleNginxStatus(enable) {
        var tip = enable
            ? '开启后会在 nginx.conf 中 include 一个仅监听 127.0.0.1:18081 的统计配置，并热加载 Nginx。继续？'
            : '关闭后统计配置会从 nginx.conf 移除并热加载 Nginx。继续？';
        layer.confirm(tip, { icon: 3, title: enable ? '开启连接统计' : '关闭连接统计', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在应用并重载 Nginx…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/nginx/nginx-status', { enable: enable ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg(res.message || '已更新', { icon: 1, time: 2500 });
                    loadNginxStatus();
                    loadDetail();
                    loadLoad();
                } else {
                    layer.msg((res && res.message) || '设置失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '设置失败', { icon: 2, time: 7000 });
            });
        });
    }

    function migrateDataDir() {
        var path = String($('#ddPath').val() || '').trim();
        if (!path) { layer.msg('请填写新的数据目录绝对路径', { icon: 2 }); return; }
        layer.confirm('把 MySQL 数据目录迁移到「' + esc(path) + '」？<br>迁移期间 MySQL 会停止，所有站点数据库将短暂不可用。',
            { icon: 3, title: '迁移数据目录', btn: ['继续', '取消'] }, function (i) {
                layer.close(i);
                layer.prompt({ title: '输入 MIGRATE 确认执行', formType: 0 }, function (v, idx) {
                    if (String(v).trim() !== 'MIGRATE') {
                        layer.msg('确认串不正确，已取消', { icon: 2 });
                        return;
                    }
                    layer.close(idx);
                    var load = layer.msg('正在停服并复制数据，数据量大时可能需要几分钟，请勿关闭页面…', { icon: 16, time: 0, shade: 0.3 });
                    $.post(API + '/mysql/datadir', { path: path, confirm: 'MIGRATE' }, function (res) {
                        layer.close(load);
                        if (res && res.code === 0) {
                            var d = res.data || {};
                            layer.alert((res.message || '迁移完成') + '<br><br>新目录：' + esc(d.path || path) + '<br>旧目录：' + esc(d.old || '') + '<br><br>' + esc(d.warning || ''), { icon: 1, title: '迁移完成' });
                            loadDetail();
                            loadParams();
                        } else {
                            layer.alert((res && res.message) || '迁移失败', { icon: 2, title: '迁移失败' });
                        }
                    }).fail(function (xhr) {
                        layer.close(load);
                        layer.alert((xhr.responseJSON && xhr.responseJSON.message) || '迁移失败', { icon: 2, title: '迁移失败' });
                    });
                });
            });
    }

    function loadFpmStatus() {
        var box = $('#fpmBox');
        if (!box.length) { return; }
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/php/fpm-status', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取 FPM 状态失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var pools = Array.isArray(d.pools) ? d.pools : [];
            if (!pools.length) {
                box.html('<div class="set-note">' + esc(d.message || '没有可展示的 FPM 状态') + '</div>');
                return;
            }
            var names = { main: '主站池（main）', sites: '站点池（sites）' };
            var html = '';
            pools.forEach(function (p) {
                html += '<div class="set-sub" style="margin-top:4px;">' + esc(names[p.key] || p.key) + '</div>';
                if (p.error) {
                    html += '<div class="set-note" style="color:#f53f3f;">' + esc(p.error) + '</div>';
                    return;
                }
                html += '<div class="set-grid">';
                Object.keys(p).forEach(function (k) {
                    if (k === 'key' || k === 'error') { return; }
                    html += '<div class="set-item"><div class="k">' + esc(k) + '</div><div class="v">' + esc(p[k]) + '</div></div>';
                });
                html += '</div>';
            });
            box.html(html);
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取 FPM 状态失败') + '</div>');
        });
    }

    function loadParams() {
        if (!setSvc) { return; }
        var box = $('#paramBox');
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/params', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取参数失败') + '</div>');
                return;
            }
            renderParams(res.data || {});
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取参数失败') + '</div>');
        });
    }

    function paramField(p) {
        var val = p.value === undefined || p.value === null ? '' : String(p.value);
        var ctrl = '';
        if (p.type === 'select') {
            var opts = '<option value="">（未设置）</option>';
            (p.options || []).forEach(function (o) {
                opts += '<option value="' + esc(o.value) + '"' + (String(o.value) === val ? ' selected' : '') + '>' + esc(o.label) + '</option>';
            });
            ctrl = '<select class="layui-input set-param" data-key="' + esc(p.key) + '">' + opts + '</select>';
        } else {
            ctrl = '<input class="layui-input set-param" data-key="' + esc(p.key) + '" value="' + esc(val) + '"'
                + (p.type === 'number' ? ' type="number"' : '') + '>';
        }
        var unit = p.unit ? ' <span class="unit">（' + esc(p.unit) + '）</span>' : '';
        var tip = p.tip ? ' <i class="fa fa-question-circle" title="' + esc(p.tip) + '"></i>' : '';
        return '<div class="set-field"><div class="k">' + esc(p.label) + unit + tip + '</div><div class="v">' + ctrl + '</div></div>';
    }

    function renderParams(d) {
        var items = d.items || [];
        var html = '';
        if (setSvc.key === 'mysql' || setSvc.key === 'redis') {
            var port = setDetail && setDetail.port ? String(setDetail.port) : '';
            html += '<div class="set-sub">监听端口<span class="tip">修改后面板会同步自身配置并重启服务</span></div>'
                + '<div class="set-bar"><input class="layui-input" id="portInput" style="width:140px;" value="' + esc(port) + '">'
                + '<button type="button" class="layui-btn" id="portSave" data-permission="cmspro.vhost.service.operate"><i class="fa fa-exchange"></i> 保存端口</button>'
                + '<span class="set-file">' + esc(d.file || '') + '</span></div>';
        }
        var groups = [];
        var map = {};
        items.forEach(function (p) {
            var g = p.group || '参数';
            if (!map[g]) { map[g] = []; groups.push(g); }
            map[g].push(p);
        });
        groups.forEach(function (g) {
            html += '<div class="set-sub">' + esc(g) + '</div><div class="set-form">';
            map[g].forEach(function (p) { html += paramField(p); });
            html += '</div>';
        });
        if (groups.length) {
            html += '<div class="set-actions">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="paramSave" data-permission="cmspro.vhost.service.operate"><i class="fa fa-save"></i> 仅保存</button>'
                + '<button type="button" class="layui-btn" id="paramSaveReload" data-permission="cmspro.vhost.service.operate"><i class="fa fa-check"></i> 保存并重载</button>'
                + '<span class="set-file" style="align-self:center;">保存前面板会备份原配置并做语法校验，失败自动回滚</span>'
                + '</div>';
        }

        if (setSvc.key === 'nginx') {
            html += '<div class="set-sub">连接统计<span class="tip">stub_status 只监听 127.0.0.1:18081，不对外暴露</span><span class="rt">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="nsRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
                + '<button type="button" class="layui-btn" id="nsToggle" data-permission="cmspro.vhost.service.operate">开启</button>'
                + '</span></div><div id="nsBox"><div class="set-empty">加载中…</div></div>';
        }

        if (setSvc.key === 'mysql') {
            var dataDir = (setDetail && setDetail.data_dir) ? setDetail.data_dir : '';
            html += '<div class="set-sub">数据目录<span class="tip">停服后整目录复制，耗时取决于数据量；旧目录会保留</span></div>'
                + '<div class="set-bar"><input class="layui-input" id="ddPath" style="flex:1;min-width:260px;" placeholder="新的绝对路径，例如 D:/cmspro/mysql-data" value="">'
                + '<button type="button" class="layui-btn layui-btn-danger" id="ddMigrate" data-permission="cmspro.vhost.service.operate"><i class="fa fa-folder-open"></i> 迁移</button></div>'
                + '<div class="set-note" style="margin:-4px 0 10px;">当前：' + esc(dataDir || '—') + '</div>';
        }

        if (setSvc.key === 'mysql') {
            html += '<div class="set-sub">内存保护<span class="tip" id="mgTip"></span><span class="rt">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="mgRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
                + '<button type="button" class="layui-btn" id="mgToggle" data-permission="cmspro.vhost.service.operate">开启</button>'
                + '</span></div><div id="mgBox"><div class="set-empty">加载中…</div></div>';
        }

        if (setSvc.key === 'mysql') {
            html += '<div class="set-sub">二进制日志<span class="tip" id="blState"></span><span class="rt">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="blRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
                + '<button type="button" class="layui-btn layui-btn-primary" id="blPurge" data-permission="cmspro.vhost.service.operate"><i class="fa fa-trash"></i> 清理旧日志</button>'
                + '<button type="button" class="layui-btn" id="blToggle" data-permission="cmspro.vhost.service.operate">开启</button>'
                + '</span></div><div id="blBox"><div class="set-empty">加载中…</div></div>';
        }

        if (setSvc.key === 'php') {
            html += '<div class="set-sub">PHP 扩展<span class="tip">启停会重启 PHP</span><span class="rt">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="extRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
                + '</span></div><div class="ext-grid" id="extBox"><div class="set-empty">加载中…</div></div>'
                + '<div class="set-bar" style="margin-top:8px;"><input class="layui-input" id="extName" style="width:150px;" placeholder="扩展名，如 redis">'
                + '<input class="layui-input" id="extUrl" style="flex:1;min-width:260px;" placeholder="预编译扩展包地址（dll/so 或 zip/tar.gz）">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="extInstall" data-permission="cmspro.vhost.service.operate"><i class="fa fa-cloud-download"></i> 安装扩展包</button></div>'
                + '<div class="set-note" style="margin:-2px 0 10px;">只安装预编译包，不做源码编译；扩展必须匹配当前 PHP 8.3 的线程安全与架构。</div>';
            if (!setDetail || setDetail.os !== 'windows') {
                html += '<div class="set-sub">FPM 状态<span class="tip">直接读取 php-fpm status，无需开放外网</span><span class="rt">'
                    + '<button type="button" class="layui-btn layui-btn-primary" id="fpmRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
                    + '</span></div><div id="fpmBox"><div class="set-empty">加载中…</div></div>';
            }
            html += '<div class="set-sub">禁用函数<span class="tip">逗号或换行分隔；保存后重启 PHP</span></div>'                + '<textarea class="df-box" id="dfList" placeholder="例如：exec,passthru,shell_exec,system"></textarea>'
                + '<div class="set-actions"><button type="button" class="layui-btn" id="dfSave" data-permission="cmspro.vhost.service.operate"><i class="fa fa-save"></i> 保存并重启 PHP</button></div>'
                + '<div class="set-sub">会话<span class="tip" id="sessTip"></span><span class="rt">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="sessClear" data-permission="cmspro.vhost.service.operate"><i class="fa fa-eraser"></i> 清理过期会话</button>'
                + '</span></div><div id="sessBox"><div class="set-empty">加载中…</div></div>'
                + '<div class="set-sub">phpinfo<span class="rt"><button type="button" class="layui-btn layui-btn-primary" id="phpInfoBtn"><i class="fa fa-info-circle"></i> 查看 phpinfo</button></span></div>';
        }

        $('#paramBox').html(html);

        $('#paramSave').on('click', function () { saveParams(false); });
        $('#paramSaveReload').on('click', function () { saveParams(true); });
        $('#portSave').on('click', function () { savePort(); });
        $('#nsRefresh').on('click', loadNginxStatus);
        $('#nsToggle').on('click', function () { toggleNginxStatus(!$('#nsToggle').data('enable')); });
        $('#ddMigrate').on('click', migrateDataDir);
        $('#mgRefresh').on('click', loadMemGuard);
        $('#mgToggle').on('click', toggleMemGuard);
        $('#extInstall').on('click', installExtension);
        $('#fpmRefresh').on('click', loadFpmStatus);
        $('#blRefresh').on('click', loadBinlogs);
        $('#blPurge').on('click', purgeBinlogs);
        $('#blToggle').on('click', function () {
            var enable = $('#blToggle').data('enable') ? false : true;
            toggleBinlog(enable);
        });
        $('#extRefresh').on('click', loadExtensions);
        $('#dfSave').on('click', saveDisableFunctions);
        $('#sessClear').on('click', clearSession);
        $('#phpInfoBtn').on('click', showPhpInfo);

        if (setSvc.key === 'mysql') { loadBinlogs(); loadMemGuard(); }
        if (setSvc.key === 'nginx') { loadNginxStatus(); }
        if (setSvc.key === 'php') {
            loadExtensions();
            loadDisableFunctions();
            loadSession();
            if (!setDetail || setDetail.os !== 'windows') { loadFpmStatus(); }
        }
        setTimeout(hidePermButtons, 50);
    }

    function collectParams() {
        var values = {};
        $('#paramBox .set-param').each(function () {
            values[$(this).data('key')] = String($(this).val());
        });
        return values;
    }

    function saveParams(reload) {
        if (!setSvc) { return; }
        var tip = reload
            ? '保存后会立即重载「' + esc(setSvc.label) + '」，相关站点可能短暂中断，确定继续？'
            : '确定保存「' + esc(setSvc.label) + '」的参数？';
        layer.confirm(tip, { icon: 3, title: '保存参数', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg(reload ? '正在保存并重载…' : '正在保存…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/params', { values: collectParams(), reload: reload ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '参数已保存', { icon: 1, time: 2500 });
                    loadParams();
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '保存失败', { icon: 2, time: 6000 });
            });
        });
    }

    function savePort() {
        if (!setSvc) { return; }
        var port = parseInt($('#portInput').val(), 10);
        if (!port || port < 1 || port > 65535) { layer.msg('端口必须在 1~65535 之间', { icon: 2 }); return; }
        layer.confirm('修改「' + esc(setSvc.label) + '」端口会重启服务，站点 .env 中的端口需要自行同步，确定继续？', { icon: 3, title: '修改端口', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在修改并重启…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/port', { port: port }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '端口已修改', { icon: 1, time: 5000 });
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '修改失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '修改失败', { icon: 2, time: 6000 });
            });
        });
    }

    function loadBinlogs() {
        $.get(API + '/' + setSvc.key + '/binlogs', function (res) {
            if (!res || res.code !== 0) {
                $('#blBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var on = !!d.enabled;
            $('#blState').text(on ? ('已开启 · ' + fmtBytes(d.total || 0)) : '已关闭');
            $('#blToggle').text(on ? '关闭' : '开启').data('enable', on ? 1 : 0);
            var items = d.items || [];
            if (!on) {
                $('#blBox').html('<div class="set-empty">二进制日志未开启；开启后会记录所有数据变更，便于按时间点恢复。</div>');
                return;
            }
            if (!items.length) {
                $('#blBox').html('<div class="set-empty">暂无二进制日志文件</div>');
                return;
            }
            var html = '<div class="bl-list">';
            items.forEach(function (it) {
                html += '<div class="bl-row"><span class="nm">' + esc(it.name) + '</span>'
                    + (it.current ? '<span class="cur">当前</span>' : '')
                    + '<span class="sz">' + fmtBytes(it.size) + '</span></div>';
            });
            html += '</div>';
            if (d.expire_seconds) {
                html += '<div class="set-note">自动清理周期：' + esc(d.expire_seconds) + ' 秒；目录：' + esc(d.data_dir || '—') + '</div>';
            } else {
                html += '<div class="set-note">日志目录：' + esc(d.data_dir || '—') + '</div>';
            }
            $('#blBox').html(html);
        }).fail(function (xhr) {
            $('#blBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function purgeBinlogs() {
        layer.confirm('清理当前时间之前的二进制日志？清理后无法按这些日志做时间点恢复。', { icon: 3, title: '清理二进制日志', btn: ['清理', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在清理…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/binlogs/purge', {}, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '已清理', { icon: 1, time: 2500 });
                    loadBinlogs();
                } else {
                    layer.msg((res && res.message) || '清理失败', { icon: 2, time: 5000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '清理失败', { icon: 2, time: 5000 });
            });
        });
    }

    function toggleBinlog(enable) {
        layer.confirm((enable ? '开启' : '关闭') + '二进制日志会重启 MySQL，站点数据库会短暂中断，确定继续？', { icon: 3, title: '二进制日志', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在重启 MySQL…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/binlogs/toggle', { enable: enable ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '已切换', { icon: 1, time: 3000 });
                    loadBinlogs();
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '切换失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '切换失败', { icon: 2, time: 6000 });
            });
        });
    }

    function loadExtensions() {
        $.get(API + '/' + setSvc.key + '/extensions', function (res) {
            if (!res || res.code !== 0) {
                $('#extBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            var items = (res.data && res.data.items) || [];
            if (!items.length) { $('#extBox').html('<div class="set-empty">没有可展示的扩展</div>'); return; }
            var html = '';
            items.forEach(function (it) {
                var state = it.loaded ? '<span class="on">已启用</span>' : (it.toggleable ? '<span class="off">未启用</span>' : '<span class="builtin">不可用</span>');
                var op = '';
                if (it.builtin) {
                    op = '<span class="builtin">内置</span>';
                } else if (it.loaded) {
                    op = '<a data-ext="' + esc(it.name) + '" data-enable="0">停用</a>';
                } else if (it.toggleable) {
                    op = '<a data-ext="' + esc(it.name) + '" data-enable="1">启用</a>';
                } else {
                    op = '<a class="disabled">—</a>';
                }
                html += '<div class="ext-item"><span class="nm" title="' + esc(it.name) + '">' + esc(it.name) + '</span>'
                    + '<span class="st">' + state + '</span><span class="op">' + op + '</span></div>';
            });
            $('#extBox').html(html);
            $('#extBox').off('click', 'a[data-ext]').on('click', 'a[data-ext]', function () {
                var name = $(this).data('ext');
                var enable = String($(this).data('enable')) === '1';
                layer.confirm((enable ? '启用' : '停用') + '扩展「' + esc(name) + '」会重启 PHP，相关站点短暂中断，确定继续？', { icon: 3, title: '扩展管理', btn: ['确定', '取消'] }, function (i) {
                    layer.close(i);
                    var load = layer.msg('正在重启 PHP…', { icon: 16, time: 0, shade: 0.1 });
                    $.post(API + '/' + setSvc.key + '/extensions', { name: name, enable: enable ? 1 : 0 }, function (r2) {
                        layer.close(load);
                        if (r2 && r2.code === 0) {
                            layer.msg((r2.message) || '已切换', { icon: 1, time: 3000 });
                            loadExtensions();
                        } else {
                            layer.msg((r2 && r2.message) || '切换失败', { icon: 2, time: 6000 });
                        }
                    }).fail(function (xhr) {
                        layer.close(load);
                        layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '切换失败', { icon: 2, time: 6000 });
                    });
                });
            });
        }).fail(function (xhr) {
            $('#extBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function loadDisableFunctions() {
        $.get(API + '/' + setSvc.key + '/disable-functions', function (res) {
            if (res && res.code === 0) {
                $('#dfList').val((res.data && res.data.list) || '');
            }
        });
    }

    function saveDisableFunctions() {
        var list = $('#dfList').val() || '';
        layer.confirm('保存禁用函数会重启 PHP，相关站点短暂中断，确定继续？', { icon: 3, title: '禁用函数', btn: ['保存并重启', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在保存并重启 PHP…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/disable-functions', { list: list, reload: 1 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '已保存', { icon: 1, time: 3000 });
                    loadDisableFunctions();
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '保存失败', { icon: 2, time: 6000 });
            });
        });
    }

    function loadSession() {
        $.get(API + '/' + setSvc.key + '/session', function (res) {
            if (!res || res.code !== 0) {
                $('#sessBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            var d = res.data || {};
            $('#sessTip').text(d.maxlifetime ? ('有效期 ' + d.maxlifetime + ' 秒') : '');
            if (!d.exists) {
                $('#sessBox').html('<div class="set-empty">会话目录不存在或未配置：' + esc(d.dir || '—') + '</div>');
                return;
            }
            $('#sessBox').html('<div class="set-load">'
                + '<div class="cell"><div class="k">会话文件</div><div class="v">' + esc(d.files || 0) + '</div></div>'
                + '<div class="cell"><div class="k">占用空间</div><div class="v">' + fmtBytes(d.size || 0) + '</div></div>'
                + '<div class="cell"><div class="k">目录</div><div class="v" style="font-size:12px;">' + esc(d.dir || '—') + '</div></div>'
                + '</div>');
        }).fail(function (xhr) {
            $('#sessBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function clearSession() {
        layer.confirm('只清理超过会话有效期的文件，仍活跃的登录会话不受影响。确定继续？', { icon: 3, title: '清理会话', btn: ['清理', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在清理…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/session/clear', { max_age: 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '已清理', { icon: 1, time: 3000 });
                    loadSession();
                } else {
                    layer.msg((res && res.message) || '清理失败', { icon: 2, time: 5000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '清理失败', { icon: 2, time: 5000 });
            });
        });
    }

    function showPhpInfo() {
        var load = layer.msg('正在读取 phpinfo…', { icon: 16, time: 0, shade: 0.1 });
        $.get(API + '/' + setSvc.key + '/info', function (res) {
            layer.close(load);
            if (!res || res.code !== 0) {
                layer.msg((res && res.message) || '读取失败', { icon: 2, time: 4000 });
                return;
            }
            var text = (res.data && res.data.text) || '（空）';
            layer.open({
                type: 1,
                title: 'phpinfo · ' + esc(setSvc.label),
                area: ['900px', '78%'],
                maxmin: true,
                content: '<div style="padding:12px;"><pre class="set-log" style="height:calc(78vh - 120px);">' + esc(text) + '</pre></div>'
            });
        }).fail(function (xhr) {
            layer.close(load);
            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '读取失败', { icon: 2, time: 4000 });
        });
    }

    function loadStatus(showMsg) {        $.get(API, function (res) {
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

    // ── 版本更新 ──────────────────────────────────────────────────
    function renderPanelUpdate() {
        var btn = $('#btnPanelUpgrade');
        var p = updates.panel;
        if (p && p.hasUpdate && p.latest) {
            btn.removeClass('hidden').text('更新到 v' + p.latest);
        } else {
            btn.addClass('hidden');
        }
    }

    function labelOf(key) {
        var name = key;
        $.each(services, function (_, s) { if (s.key === key) { name = s.label; } });
        return name;
    }

    function loadUpdates(showMsg) {
        $.get(API + '/updates', function (res) {
            var data = (res && res.code === 0 && res.data) ? res.data : null;
            if (!data) { return; }
            updates.panel = data.panel || null;
            updates.components = {};
            $.each(data.components || [], function (_, it) {
                if (it && it.key) { updates.components[it.key] = it; }
            });
            renderGrid();
            if (showMsg) {
                var n = 0;
                if (updates.panel && updates.panel.hasUpdate) { n++; }
                $.each(updates.components, function (_, it) { if (it.hasUpdate) { n++; } });
                var text = n ? ('发现 ' + n + ' 个可更新项') : '面板与环境组件都是最新版本';
                // 面板侧没拿到版本服务（离线、接口版本过低、服务里没发布包）时把原因带出来
                if (data.message) { text += '（' + data.message + '）'; }
                layer.msg(text, { icon: n ? 0 : 1, time: 3000 });
            }
        }).fail(function () {
            if (showMsg) { layer.msg('检查更新失败，请确认面板在线', { icon: 2, time: 3000 }); }
        });
    }

    function buildUpdateHtml(kind, info) {
        var size = info.fileSize ? ((info.fileSize / 1048576).toFixed(1) + ' MB') : '未知大小';
        var pkg = (info.fileName ? esc(info.fileName) + ' · ' : '') + size;
        var chg = (info.changelog || '').trim();
        var tip = kind === 'panel'
            ? '升级会下载新面板程序、替换二进制并重启本机面板服务，期间本页「面板连接」会短暂异常，完成后自动恢复；站点、数据库与运行时配置都不受影响。'
            : '升级会下载组件包、停止该服务、替换 runtime 目录后重新启动；站点数据与配置不受影响，旧目录备份为 runtime 下的 .bak-时间戳。更新期间相关站点会短暂不可用。';

        var html = '<div style="padding:16px 18px 4px;">'
            + '<div class="upd-ver">'
            + '<div class="box">当前版本<b>v' + esc(info.current || '未探测') + '</b></div>'
            + '<div class="arrow">→</div>'
            + '<div class="box next">更新到<b>v' + esc(info.latest || '—') + '</b></div>'
            + '</div>'
            + '<div class="upd-row">安装包<b>' + pkg + '</b></div>';
        if (chg) {
            html += '<div class="upd-chg-h">更新内容</div><pre class="upd-chg">' + esc(chg) + '</pre>';
        }
        html += '<div class="upd-tip">' + tip + '</div></div>';
        return html;
    }

    function openUpdateDialog(kind, key) {
        if (busy || updating) { return; }
        var info = kind === 'panel' ? updates.panel : updates.components[key];
        if (!info || !info.latest) {
            layer.msg('请先点右上角「检查更新」获取可用版本', { icon: 0, time: 2000 });
            return;
        }
        var label = kind === 'panel' ? '面板' : labelOf(key);
        layer.open({
            type: 1, title: label + ' 版本更新', shadeClose: false, shade: 0.3,
            area: ['560px', 'auto'],
            content: buildUpdateHtml(kind, info),
            btn: ['立即更新', '稍后再说'],
            yes: function (index) {
                layer.close(index);
                doUpdate(kind, key, label);
            }
        });
    }

    function doUpdate(kind, key, label) {
        if (updating) { return; }
        updating = true;
        var loading = layer.load(1, { shade: [0.3, '#000'] });
        var url = kind === 'panel' ? (API + '/panel/upgrade') : (API + '/' + key + '/upgrade');

        $.post(url, {}, function (res) {
            if (res && res.code === 0) {
                layer.msg((res.message || (label + ' 已开始更新')), { icon: 1, time: 2600 });
                if (kind === 'panel') {
                    // 面板会先停服务再覆盖程序，给它半分钟再拉状态与版本
                    setTimeout(function () { loadStatus(false); loadUpdates(false); }, 30000);
                    return;
                }
                setTimeout(function () { loadStatus(false); loadUpdates(false); }, 1500);
            } else {
                layer.msg((res && res.message) || (label + ' 更新失败'), { icon: 2, time: 4000 });
            }
        }, 'json').fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || (label + ' 更新失败');
            layer.msg(msg, { icon: 2, time: 4000 });
        }).always(function () {
            layer.close(loading);
            updating = false;
        });
    }

    $('#btnCheckUpdates').on('click', function () {
        var btn = $(this).prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 检查中…');
        loadUpdates(true);
        setTimeout(function () {
            btn.prop('disabled', false).html('<i class="fa fa-arrow-circle-up"></i> 检查更新');
        }, 4000);
    });

    $('#btnPanelUpgrade').on('click', function () { openUpdateDialog('panel'); });

    $('#svcGrid').on('click', '[data-update-key]', function () {
        if ($(this).hasClass('layui-btn-disabled')) { return; }
        openUpdateDialog('component', $(this).data('updateKey'));
    });

    skeleton();
    loadStatus(false);
    loadUpdates(false);
});
</script>
</body>
</html>
