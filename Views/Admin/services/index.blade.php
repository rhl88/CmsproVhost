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
        .set-field { border: 1px solid var(--svc-line); border-radius: 8px; padding: 9px 12px; background: #fafbfc; min-width: 0; display: flex; align-items: center; gap: 10px; }
        .set-field .k { font-size: 12px; color: var(--svc-sub); display: flex; align-items: center; gap: 4px; width: 104px; flex-shrink: 0; }
        .set-field .k .unit { color: #a9aeb8; }
        .set-field .k .field-tips { color: #b8bec9; cursor: help; }
        .set-field .v { flex: 1; min-width: 0; }
        .set-field .layui-input { height: 32px; border-radius: 6px; font-family: Consolas, Monaco, monospace; font-size: 12px; }
        .set-actions { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }
        .set-actions .layui-btn { height: 32px; line-height: 32px; border-radius: 6px; padding: 0 14px; font-size: 12px; }
        .set-wrap { width: 100%; height: 100%; box-sizing: border-box; overflow: auto; padding: 0 16px 16px; }
        .set-flex { display: flex; padding: 0; overflow: hidden; height: 646px; }
        .set-menu { width: 132px; flex-shrink: 0; background: #f7f8fa; border-right: 1px solid var(--svc-line); overflow-y: auto; padding: 8px 0; }
        .set-menu ul { list-style: none; margin: 0; padding: 0 8px; }
        .set-menu li { padding: 10px 14px; font-size: 13px; color: var(--svc-text); cursor: pointer; border-radius: 6px; margin-bottom: 2px; white-space: nowrap; }
        .set-menu li:hover { background: #eef1f4; }
        .set-menu li.on { color: var(--svc-primary); background: #eef6f3; font-weight: 600; }
        .set-body { flex: 1; min-width: 0; overflow-y: auto; padding: 16px 18px 22px; box-sizing: border-box; }
        .set-topline { display: flex; align-items: center; gap: 12px; padding-bottom: 12px; margin-bottom: 12px; border-bottom: 1px solid var(--svc-line); font-size: 13px; }
        .set-topline .run { color: var(--svc-primary); font-weight: 600; }
        .set-topline .run.off { color: #f53f3f; }
        .set-topline .layui-btn { height: 30px; line-height: 30px; padding: 0 14px; font-size: 12px; border-radius: 6px; }
        .set-guard { display: flex; align-items: center; gap: 8px; margin-top: 16px; font-size: 13px; }
        .bt-table { border: 1px solid var(--svc-line); border-radius: 8px; overflow: hidden; background: #fff; }
        .bt-table .tr { display: grid; align-items: center; gap: 10px; padding: 0 14px; font-size: 12px; min-height: 40px; border-bottom: 1px dashed var(--svc-line); }
        .bt-table .tr:last-child { border-bottom: 0; }
        .bt-table .tr.th { background: #f7f8fa; color: var(--svc-sub); min-height: 36px; }
        .bt-table .op a { cursor: pointer; color: var(--svc-primary); }
        .bt-table .op a.danger { color: #f53f3f; }
        .kv-table { border: 1px solid var(--svc-line); border-radius: 8px; overflow: hidden; background: #fff; font-size: 12px; }
        .kv-table .row { display: grid; grid-template-columns: 200px 1fr; border-bottom: 1px solid var(--svc-line); }
        .kv-table .row:last-child { border-bottom: 0; }
        .kv-table .row > div { padding: 9px 14px; }
        .kv-table .row .k { background: #f7f8fa; color: var(--svc-sub); }
        .kv-table .row .v { color: var(--svc-text); word-break: break-all; font-family: Consolas, Monaco, monospace; }
        .set-log-dark { background: #1f2329; color: #d6dbe1; border-radius: 8px; padding: 12px 14px; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.75; height: 460px; overflow: auto; white-space: pre-wrap; word-break: break-all; margin: 0; }
        .ext-chips { display: flex; width: max-content; border: 1px solid var(--svc-line); border-radius: 6px; overflow: hidden; margin-bottom: 10px; }
        .ext-chips button { border: 0; background: #fff; padding: 6px 16px; font-size: 12px; color: var(--svc-sub); cursor: pointer; }
        .ext-chips button + button { border-left: 1px solid var(--svc-line); }
        .ext-chips button.on { color: var(--svc-primary); background: #f2f8f7; font-weight: 600; }
        .cfg-wrap { display: flex; height: 432px; border: 1px solid var(--svc-line); border-radius: 8px; overflow: hidden; background: #fbfcfd; box-sizing: border-box; }
        .cfg-nums { height: 100%; box-sizing: border-box; padding: 10px 8px; background: #f7f8fa; color: #c9cdd4; font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.7; text-align: right; min-width: 46px; overflow: hidden; -webkit-user-select: none; user-select: none; white-space: pre; }
        .cfg-wrap .set-editor { border: 0; border-radius: 0; flex: 1; height: 100%; min-height: 0; resize: none; }
        .red-note { color: #f53f3f; font-size: 12px; line-height: 1.9; margin: 4px 0; }
        .pi-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
        .pi-card { border: 1px solid var(--svc-line); border-radius: 8px; padding: 10px 12px; background: #fff; }
        .pi-card .hd { font-size: 12px; color: var(--svc-sub); margin-bottom: 8px; font-weight: 600; }
        .pi-card .it { display: flex; justify-content: space-between; font-size: 12px; padding: 4px 0; border-bottom: 1px dashed #f2f3f5; }
        .pi-card .it:last-child { border-bottom: 0; }
        .pi-card .yes { color: #f53f3f; }
        .pi-card .no { color: #16baaa; }
        .ext-table { border: 1px solid var(--svc-line); border-radius: 8px; overflow: hidden; background: #fff; }
        .ext-table .tr { display: grid; grid-template-columns: 150px 96px 1fr 64px 70px; align-items: center; gap: 8px; padding: 0 14px; font-size: 12px; min-height: 40px; border-bottom: 1px dashed var(--svc-line); }
        .ext-table .tr:last-child { border-bottom: 0; }
        .ext-table .tr.th { background: #f7f8fa; color: var(--svc-sub); min-height: 36px; }
        .ext-table .nm { font-family: Consolas, Monaco, monospace; color: var(--svc-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ext-table .ds { color: var(--svc-sub); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ext-table .st { text-align: center; }
        .ext-table .st .st-yes { color: #00b42a; }
        .ext-table .st .st-no { color: #c9cdd4; }
        .ext-table .op a { cursor: pointer; }
        .ext-table .op .ext-do { color: #00b42a; }
        .ext-table .op .ext-undo { color: #f53f3f; }
        .ext-table .op .mut { color: #86909c; }
        .set-notes { margin: 10px 2px 0; padding-left: 18px; font-size: 12px; color: var(--svc-sub); line-height: 1.9; }
        .df-list { border: 1px solid var(--svc-line); border-radius: 8px; overflow: auto; max-height: 320px; background: #fff; }
        .df-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 14px; font-size: 12px; border-bottom: 1px dashed var(--svc-line); }
        .df-row:last-child { border-bottom: 0; }
        .df-row .nm { font-family: Consolas, Monaco, monospace; color: var(--svc-text); }
        .df-row .ds { color: var(--svc-sub); }
        .df-row a { color: #00b42a; cursor: pointer; flex-shrink: 0; }
        .bl-list { max-height: 180px; overflow: auto; border: 1px solid var(--svc-line); border-radius: 8px; background: #fff; }
        .bl-row { display: flex; align-items: center; gap: 10px; padding: 8px 12px; font-size: 12px; border-bottom: 1px dashed var(--svc-line); }
        .bl-row:last-child { border-bottom: 0; }
        .bl-row .nm { font-family: Consolas, Monaco, monospace; color: var(--svc-text); }
        .bl-row .sz { margin-left: auto; color: var(--svc-sub); }
        .bl-row .cur { color: #00b42a; font-size: 11px; }
        @media (max-width: 768px) {
            .set-grid, .set-load, .set-form { grid-template-columns: 1fr; }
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
    var REDIS_API = '/admin/cmspro/vhost/api/redis';
    var busy = false;
    var services = [];
    var offline = false;
    // 版本更新：面板检查结果 + 各环境组件的检查结果（key → 结果）
    var updates = { panel: null, components: {} };
    var updating = false;

    // 服务重启会短暂打断当前后台页面（请求本身就跑在 PHP/Nginx 后面）。
    // 面板已改为「先响应、2 秒后再重启」，这里等到服务恢复再自动刷新。
    function waitServiceBack(key, action) {
        var needWait = (key === 'php' && (action === 'restart' || action === 'reload'))
            || (key === 'nginx' && action === 'restart');
        var stopped = (key === 'php' || key === 'nginx') && action === 'stop';
        if (!needWait && !stopped) { return false; }
        if (stopped) {
            layer.msg('服务已停止，当前后台页面将无法继续访问；请在面板控制台重新启动。', { icon: 0, time: 6000 });
            return true;
        }
        var tip = layer.msg('服务正在重启，恢复后页面会自动刷新…', { icon: 16, time: 0, shade: 0.1 });
        var tries = 0;
        var poll = function () {
            tries++;
            $.ajax({ url: API, type: 'GET', cache: false, timeout: 3000 })
                .done(function (res) {
                    if (res && res.code === 0) { location.reload(); return; }
                    retry();
                })
                .fail(function () { retry(); });
        };
        var retry = function () {
            if (tries >= 30) {
                layer.close(tip);
                layer.msg('等待服务恢复超时，请到面板控制台查看服务状态。', { icon: 2, time: 6000 });
                return;
            }
            setTimeout(poll, 2000);
        };
        setTimeout(poll, 2500);
        return true;
    }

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
                        layer.msg((res && res.message) || (name + ' 已' + label), { icon: 1, time: 1500 });
                        if (!waitServiceBack(svc, action)) {
                            setTimeout(function () { loadStatus(false); }, 300);
                        }
                    } else {
                        layer.msg((res && res.message) || (label + '失败'), { icon: 2, time: 3500 });
                    }
                }).fail(function (xhr) {
                    if ((xhr.status === 502 || xhr.status === 0) && waitServiceBack(svc, action)) {
                        return;
                    }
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

    // ══ 服务设置弹层（左侧菜单 + 右侧内容，对齐宝塔面板） ══
    var setSvc = null;
    var setDetail = null;
    var setPage = '';
    var extItems = [];
    var extTab = 'list';
    var dfFuncs = [];
    var redisDb = 0;
    var redisPage = 1;
    var redisKeyword = '';

    var SVC_PAGES = {
        mysql: [['info', '服务'], ['config', '配置文件'], ['datadir', '存储位置'], ['port', '端口配置'],
            ['mysqlstatus', '当前状态'], ['params', '性能调整'], ['errlog', '错误日志'], ['slowlog', '慢日志'],
            ['binlogs', '二进制日志'], ['memguard', '内存保护']],
        nginx: [['info', '服务'], ['config', '配置文件'], ['nginxstatus', '负载状态'], ['params', '性能调整'], ['errlog', '错误日志']],
        redis: [['info', '服务'], ['params', '性能调整'], ['config', '配置文件'], ['redisload', '负载状态'],
            ['persist', '设置持久化'], ['log', '日志'], ['redisadmin', 'Redis管理']],
        php: [['info', '服务'], ['exts', '安装扩展'], ['cfgmod', '配置修改'], ['upload', '上传限制'],
            ['timeout', '超时限制'], ['config', '配置文件'], ['fpmconfig', 'FPM配置文件'], ['dfns', '禁用函数'],
            ['phpparams', '性能调整'], ['phpload', '负载状态'], ['session', 'Session配置'], ['log', '日志'],
            ['slowlog', '慢日志'], ['phpinfo', 'phpinfo']]
    };

    function isWinHost() {
        return !setDetail || !setDetail.os || setDetail.os === 'windows';
    }

    // Windows 没有 php-fpm，FPM 相关页仅在 Linux 显示
    function setPages(s) {
        return (SVC_PAGES[s.key] || [['info', '服务']]).filter(function (p) {
            if (s.key === 'php' && isWinHost() && (p[0] === 'fpmconfig' || p[0] === 'phpparams' || p[0] === 'phpload')) {
                return false;
            }
            return true;
        });
    }

    function openSettings(s) {
        setSvc = s;
        setDetail = null;
        setPage = '';

        var html = '<div class="set-wrap set-flex">'
            + '<div class="set-menu"><ul id="setMenu"></ul></div>'
            + '<div class="set-body" id="setBody"><div class="set-empty">加载中…</div></div>'
            + '</div>';

        layer.open({
            type: 1,
            title: '服务设置 · ' + esc(s.label),
            area: ['1020px', '730px'],
            maxmin: true,
            shadeClose: false,
            content: html,
            success: function (layero) {
                var fitSet = function () {
                    var h = layero.height() - 40;
                    if (h > 200) { layero.find('.set-flex').height(h); }
                };
                fitSet();
                $(window).on('resize.svcset', fitSet);
                layero.find('#setMenu').on('click', 'li', function () { switchPage($(this).data('page')); });
                layero.find('#setBody').on('click', '[data-act]', function () {
                    if ($(this).hasClass('layui-btn-disabled')) { return; }
                    svcAction($(this).data('act'));
                });
                loadDetail(function () {
                    var pages = setPages(s);
                    layero.find('#setMenu').html($.map(pages, function (p) {
                        return '<li data-page="' + p[0] + '">' + esc(p[1]) + '</li>';
                    }).join(''));
                    switchPage(pages[0][0]);
                });
            },
            end: function () { $(window).off('resize.svcset'); setSvc = null; setDetail = null; setPage = ''; }
        });
    }

    function switchPage(id) {
        if (!setSvc) { return; }
        setPage = id;
        $('#setMenu li').removeClass('on').filter('[data-page="' + id + '"]').addClass('on');
        $('#setBody').scrollTop(0).html('<div class="set-empty">加载中…</div>');
        renderSetPage(id);
        setTimeout(hidePermButtons, 30);
    }

    function renderSetPage(id) {
        var map = {
            info: pageInfo,
            config: pageConfig,
            datadir: pageDatadir,
            port: pagePort,
            mysqlstatus: pageMysqlStatus,
            params: pageParams,
            errlog: function () { pageLog('error'); },
            slowlog: function () { pageLog('slow'); },
            log: function () { pageLog('error'); },
            binlogs: pageBinlogs,
            memguard: pageMemGuard,
            nginxstatus: pageNginxStatus,
            redisload: pageRedisLoad,
            persist: pagePersist,
            redisadmin: pageRedisAdmin,
            exts: pageExts,
            cfgmod: function () { pageParamsGroup('配置修改', '配置修改'); },
            upload: pageUpload,
            timeout: pageTimeout,
            fpmconfig: pageFpmConfig,
            dfns: pageDfns,
            phpparams: pageFpmParams,
            phpload: pagePhpLoad,
            session: pageSession,
            phpinfo: pagePhpInfo
        };
        (map[id] || pageInfo)();
    }

    function toplineHtml() {
        var d = setDetail || {};
        var run = d.running === true;
        var disOn = run ? ' layui-btn-disabled' : '';
        var disOff = run ? '' : ' layui-btn-disabled';
        return '<div class="set-topline" id="setTopline">'
            + '<span class="run' + (run ? '' : ' off') + '">' + (run ? '● 运行中' : '● 已停止') + '</span>'
            + '<span style="color:#86909c;">' + (d.version ? ('v' + esc(d.version)) : '') + (d.port ? (' · 端口 ' + esc(d.port)) : '') + '</span>'
            + '<span style="flex:1"></span>'
            + '<button type="button" class="layui-btn' + disOn + '" data-act="start" data-permission="cmspro.vhost.service.operate">启动</button>'
            + '<button type="button" class="layui-btn layui-btn-danger' + disOff + '" data-act="stop" data-permission="cmspro.vhost.service.operate">停止</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" data-act="restart" data-permission="cmspro.vhost.service.operate">重启</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" data-act="reload" data-permission="cmspro.vhost.service.operate">重载配置</button>'
            + '</div>';
    }

    function svcAction(act) {
        if (!setSvc || busy) { return; }
        var label = { start: '启动', stop: '停止', restart: '重启', reload: '重载配置' }[act] || act;
        var warn = {
            stop: '停止「' + setSvc.label + '」会中断正在提供服务的站点，确定继续？',
            restart: '重启「' + setSvc.label + '」会让相关站点短暂不可用，确定继续？',
            reload: '重载「' + setSvc.label + '」配置会让相关站点短暂不可用，确定继续？'
        }[act];
        var go = function (i) {
            if (i) { layer.close(i); }
            busy = true;
            var load = layer.msg('正在' + label + '…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/' + act, {}, function (res) {
                layer.close(load);
                busy = false;
                if (res && res.code === 0) {
                    layer.msg(res.message || (label + '成功'), { icon: 1, time: 2000 });
                    if (!waitServiceBack(setSvc.key, act)) {
                        loadDetail();
                        loadStatus(false);
                        $('#setTopline').replaceWith(toplineHtml());
                    }
                } else {
                    layer.msg((res && res.message) || (label + '失败'), { icon: 2, time: 5000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                busy = false;
                // 极端情况下响应还没写完服务就被重启，浏览器会拿到 502/连接被拒；
                // 此时配置可能已经落盘，按“重启中”处理，等服务恢复后刷新确认。
                if ((xhr.status === 502 || xhr.status === 0) && waitServiceBack(setSvc.key, act)) {
                    return;
                }
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || (label + '失败'), { icon: 2, time: 5000 });
            });
        };
        if (warn) { layer.confirm(warn, { icon: 3, title: '操作确认', btn: ['确定', '取消'] }, go); } else { go(); }
    }

    // ── 各菜单页 ───────────────────────────────────────────────
    function pageInfo() {
        var html = toplineHtml() + '<div id="setInfo"><div class="set-empty">加载中…</div></div>';
        if (setSvc.key === 'mysql') {
            html += '<div class="set-sub">进程守护<span class="tip">进程异常退出后自动拉起，不提供单独开关</span></div>'
                + '<div class="set-note">' + (isWinHost()
                    ? 'Windows 下由面板注册的系统服务（SCM）托管 mysqld，进程异常退出后由服务管理器自动重启；如需关闭守护，请到面板控制台操作。'
                    : 'Linux 下由面板以守护方式托管 mysqld，进程异常退出后自动拉起；如需关闭守护，请到面板控制台操作。') + '</div>';
        }
        $('#setBody').html(html);
        loadDetail();
    }

    function pageConfig() {
        var html = '<div class="set-bar"><span class="set-file" id="cfgFile">—</span><span style="flex:1"></span>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="cfgHist"><i class="fa fa-history"></i> 历史文件</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="cfgReload"><i class="fa fa-refresh"></i> 重新读取</button>'
            + '<button type="button" class="layui-btn" id="cfgSave" data-permission="cmspro.vhost.service.operate">保存</button></div>'
            + '<div class="cfg-wrap"><div class="cfg-nums" id="cfgNums">1</div>'
            + '<textarea class="set-editor" id="cfgContent" spellcheck="false" placeholder="读取中…"></textarea></div>'
            + '<div class="set-note">保存前面板会自动备份原文件（可在「历史文件」中恢复）；Nginx / PHP / MySQL 会先做语法校验，校验失败立即回滚。支持 Ctrl+S 保存。</div>';
        $('#setBody').html(html);
        $('#cfgReload').on('click', loadConfig);
        $('#cfgSave').on('click', function () { saveConfig(true); });
        $('#cfgHist').on('click', showConfigBackups);
        $('#cfgContent')
            .on('input', updateCfgNums)
            .on('scroll', function () { $('#cfgNums')[0].scrollTop = this.scrollTop; })
            .on('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 's') {
                    e.preventDefault();
                    saveConfig(true);
                }
            });
        loadConfig();
    }

    function updateCfgNums() {
        var content = $('#cfgContent').val() || '';
        var n = content.split('\n').length;
        var out = [];
        for (var i = 1; i <= n; i++) { out.push(i); }
        $('#cfgNums').text(out.join('\n'));
        $('#cfgNums')[0].scrollTop = $('#cfgContent')[0].scrollTop;
    }

    function pageDatadir() {
        var cur = (setDetail && setDetail.data_dir) || '';
        var html = '<div class="set-sub">存储位置<span class="tip">停服后整目录复制，耗时取决于数据量</span></div>'
            + '<div class="set-bar"><input class="layui-input" id="ddPath" style="flex:1;min-width:320px;" value="' + esc(cur) + '">'
            + '<button type="button" class="layui-btn layui-btn-danger" id="ddMigrate" data-permission="cmspro.vhost.service.operate">迁移</button></div>'
            + '<p class="red-note">1. 迁移过程中网站会无法访问，请谨慎操作。</p>'
            + '<p class="red-note">2. 迁移前请先备份数据库；旧目录会保留，确认无误后可自行删除。</p>'
            + '<div class="set-note">当前数据目录：<span id="ddCur">' + esc(cur || '—') + '</span></div>';
        $('#setBody').html(html);
        $('#ddMigrate').on('click', migrateDataDir);
    }

    function pagePort() {
        var port = (setDetail && setDetail.port) || '';
        var html = '<div class="set-sub">端口配置<span class="tip">修改会重启服务，站点 .env 中的端口需自行同步</span></div>'
            + '<div class="set-bar"><input class="layui-input" id="portInput" style="width:160px;" value="' + esc(port) + '">'
            + '<button type="button" class="layui-btn" id="portSave" data-permission="cmspro.vhost.service.operate">修改</button></div>'
            + '<div class="set-note">当前监听端口：' + esc(port || '—') + '</div>';
        $('#setBody').html(html);
        $('#portSave').on('click', savePort);
    }

    function pageMysqlStatus() {
        $('#setBody').html('<div class="set-bar"><button type="button" class="layui-btn layui-btn-primary" id="msRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<span class="set-file" id="msTime"></span></div>'
            + '<div id="msBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-sub" style="margin-top:14px;">性能指标</div>'
            + '<div id="msMetrics"><div class="set-empty">加载中…</div></div>');
        $('#msRefresh').on('click', loadMysqlStatus);
        loadMysqlStatus();
    }

    function loadMysqlStatus() {
        $('#msBox').html('<div class="set-empty">加载中…</div>');
        $.get(API + '/mysql/mysql-status', function (res) {
            if (!res || res.code !== 0) {
                $('#msBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取状态失败') + '</div>');
                $('#msMetrics').empty();
                return;
            }
            var d = res.data || {};
            var start = d.uptime ? new Date(Date.now() - Number(d.uptime) * 1000) : null;
            var rows = [
                ['启动时间', start ? fmtDate(start) + '（已运行 ' + fmtMetric('Uptime', d.uptime) + '）' : '—'],
                ['总连接次数', Number(d.connections || 0).toLocaleString()],
                ['发送', fmtBytes(d.bytes_sent || 0)],
                ['接收', fmtBytes(d.bytes_received || 0)],
                ['每秒查询', (d.qps === undefined ? '—' : d.qps)],
                ['每秒事务', (d.tps === undefined ? '—' : d.tps)],
                ['File', d.binlog_file || '—'],
                ['Position', d.binlog_pos || '—']
            ];
            var html = '<div class="kv-table">';
            rows.forEach(function (r) {
                html += '<div class="row"><div class="k">' + esc(r[0]) + '</div><div class="v">' + esc(r[1]) + '</div></div>';
            });
            html += '</div>';
            $('#msBox').html(html);
            $('#msTime').text('采集时间 ' + fmtDate(new Date()));

            var metrics = d.metrics || [];
            if (!metrics.length) {
                $('#msMetrics').html('<div class="set-empty">面板未返回指标</div>');
                return;
            }
            var mh = '<div class="bt-table" style="grid-template-columns:none;">'
                + '<div class="tr th" style="grid-template-columns:1.1fr 1fr 1.8fr;"><span>字段</span><span>当前值</span><span>注意</span></div>';
            metrics.forEach(function (m) {
                mh += '<div class="tr" style="grid-template-columns:1.1fr 1fr 1.8fr;"><span>' + esc(m.field || '') + '</span>'
                    + '<span>' + esc(m.current || '') + '</span>'
                    + '<span style="color:#86909c;">' + esc(m.note || '') + '</span></div>';
            });
            mh += '</div>';
            $('#msMetrics').html(mh);
        }).fail(function (xhr) {
            $('#msBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取状态失败') + '</div>');
        });
    }

    function fmtDate(d) {
        var p = function (n) { return (n < 10 ? '0' : '') + n; };
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate()) + ' ' + p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
    }

    function pageParams() {
        var html = '';
        if (setSvc.key === 'mysql') {
            html += '<div class="set-sub">优化方案<span class="tip">按服务器内存规格套用建议值，保存后重启数据库生效</span></div>'
                + '<div class="set-bar"><select class="layui-input" id="optPreset" style="width:200px;">'
                + '<option value="">请选择服务器内存大小</option>'
                + '<option value="1">1 GB</option><option value="2">2 GB</option><option value="4">4 GB</option>'
                + '<option value="8">8 GB</option><option value="16">16 GB</option><option value="32">32 GB</option>'
                + '</select><span class="set-file" id="memEst"></span></div>';
        }
        html += '<div id="paramBox"><div class="set-empty">加载中…</div></div>';
        $('#setBody').html(html);
        if (setSvc.key === 'mysql') {
            $('#optPreset').on('change', function () {
                var gb = parseInt($(this).val(), 10);
                if (gb) { applyMysqlPreset(gb); }
            });
        }
        loadParams(setSvc.key === 'nginx' ? '性能调整,上传' : (setSvc.key === 'mysql' ? '性能调整,日志' : '性能调整'));
    }

    // 只渲染指定分组（PHP 配置修改 / 会话 / 持久化等）
    function pageParamsGroup(group, title) {
        $('#setBody').html('<div class="set-sub">' + esc(title || group) + '</div>'
            + '<div id="paramBox"><div class="set-empty">加载中…</div></div>');
        loadParams(group);
    }

    function pageUpload() {
        $('#setBody').html('<div class="set-sub">上传限制<span class="tip">影响站点可上传的单个文件大小，保存后重载 PHP 生效</span></div>'
            + '<div id="paramBox"><div class="set-empty">加载中…</div></div>');
        loadParamsKeys(['upload_max_filesize', 'post_max_size'], 'M');
    }

    function pageTimeout() {
        $('#setBody').html('<div class="set-sub">超时限制<span class="tip">脚本最长执行时间，保存后重载 PHP 生效</span></div>'
            + '<div id="paramBox"><div class="set-empty">加载中…</div></div>');
        loadParamsKeys(['max_execution_time', 'max_input_time'], '');
    }

    function pageLog(type) {
        var label = (setSvc.key === 'redis') ? '日志' : (type === 'slow' ? '慢日志' : '错误日志');
        $('#setBody').html('<div class="set-bar"><span class="set-file" id="logFile">—</span><span style="flex:1"></span>'
            + '<span style="font-size:12px;color:#86909c;">行数</span><input class="layui-input" id="logLines" style="width:80px;" value="200">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="logRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="logClear" data-permission="cmspro.vhost.service.operate">清空日志</button></div>'
            + '<div class="set-sub">' + esc(label) + '</div>'
            + '<pre class="set-log-dark" id="logBox">加载中…</pre>');
        $('#logRefresh').on('click', function () { loadLogInto(type); });
        $('#logClear').on('click', function () { clearLogType(type); });
        loadLogInto(type);
    }

    function loadLogInto(type) {
        if (!setSvc) { return; }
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

    function clearLogType(type) {
        layer.confirm('确定清空当前日志？清空后不可恢复。', { icon: 3, title: '清空日志', btn: ['清空', '取消'] }, function (i) {
            layer.close(i);
            $.post(API + '/' + setSvc.key + '/log/clear', { type: type }, function (res) {
                if (res && res.code === 0) {
                    layer.msg(res.message || '日志已清空', { icon: 1, time: 2000 });
                    loadLogInto(type);
                } else {
                    layer.msg((res && res.message) || '清空失败', { icon: 2, time: 3500 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '清空失败', { icon: 2, time: 3500 });
            });
        });
    }

    function pageBinlogs() {
        $('#setBody').html('<div class="set-bar"><span class="set-file" id="blState">—</span><span style="flex:1"></span>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="blRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="blPurge" data-permission="cmspro.vhost.service.operate">清理旧日志</button>'
            + '<button type="button" class="layui-btn" id="blToggle" data-permission="cmspro.vhost.service.operate">开启</button></div>'
            + '<div id="blBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-note">删除某个日志会连同它之前的日志一起清理（PURGE BINARY LOGS TO 语义），无法用于时间点恢复。</div>');
        $('#blRefresh').on('click', loadBinlogs);
        $('#blPurge').on('click', purgeBinlogs);
        $('#blToggle').on('click', function () { toggleBinlog(!$('#blToggle').data('enable')); });
        loadBinlogs();
    }

    function pageMemGuard() {
        $('#setBody').html('<div class="set-sub">内存保护<span class="tip" id="mgTip"></span><span class="rt">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="mgRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<button type="button" class="layui-btn" id="mgToggle" data-permission="cmspro.vhost.service.operate">开启</button>'
            + '</span></div><div id="mgBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-note">开启后 mysqld 会被标记为「尽量避免被系统 OOM 杀死」。内存严重不足时系统仍可能强制终止，请同时关注整机内存水位。</div>');
        $('#mgRefresh').on('click', loadMemGuard);
        $('#mgToggle').on('click', toggleMemGuard);
        loadMemGuard();
    }

    function pageNginxStatus() {
        $('#setBody').html('<div class="set-sub">运行状态<span class="tip">stub_status 只监听 127.0.0.1:18081，不对外暴露</span><span class="rt">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="nsRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<button type="button" class="layui-btn" id="nsToggle" data-permission="cmspro.vhost.service.operate">开启</button></span></div>'
            + '<div id="nsBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-sub" style="margin-top:14px;">进程与资源</div><div id="ngRes"><div class="set-empty">加载中…</div></div>');
        $('#nsRefresh').on('click', function () { loadNginxStatus(); loadNginxRes(); });
        $('#nsToggle').on('click', function () { toggleNginxStatus(!$('#nsToggle').data('enable')); });
        loadNginxStatus();
        loadNginxRes();
    }

    function loadNginxRes() {
        $.get(API + '/nginx/load', function (res) {
            if (!res || res.code !== 0) {
                $('#ngRes').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var rows = [
                ['Worker 进程数', d.processes === undefined ? '—' : d.processes],
                ['内存占用', d.memory_mb === undefined ? '—' : fmtBytes(Number(d.memory_mb) * 1048576)]
            ];
            var st = d.status || {};
            Object.keys(st).forEach(function (k) { rows.push([k, st[k]]); });
            var html = '<div class="kv-table">';
            rows.forEach(function (r) {
                html += '<div class="row"><div class="k">' + esc(r[0]) + '</div><div class="v">' + esc(r[1]) + '</div></div>';
            });
            $('#ngRes').html(html + '</div>');
        }).fail(function (xhr) {
            $('#ngRes').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function pageRedisLoad() {
        $('#setBody').html('<div class="set-bar"><button type="button" class="layui-btn layui-btn-primary" id="loadRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<span class="set-file" id="loadTime"></span></div>'
            + '<div id="loadBox"><div class="set-empty">加载中…</div></div>');
        $('#loadRefresh').on('click', loadLoad);
        loadLoad();
    }

    function pagePersist() {
        $('#setBody').html('<div id="paramBox"><div class="set-empty">加载中…</div></div>'
            + '<ul class="set-notes"><li>RDB 快照可配置多条 save 规则，格式：秒数 变更次数，多组用空格分隔。</li>'
            + '<li>开启 AOF 后会以追加方式记录写命令，恢复更完整但占用更多磁盘。</li>'
            + '<li>修改持久化配置需重启 Redis 生效，缓存的会话数据可能短暂不可用。</li></ul>');
        loadParams('持久化');
        $('#setBody').append('<div class="set-note">符合任意一个 RDB 条件即会触发一次快照；关闭快照可将 save 置空。</div>');
    }

    function pageRedisAdmin() {
        var dbOpts = '';
        for (var i = 0; i < 16; i++) { dbOpts += '<option value="' + i + '">db' + i + '</option>'; }
        $('#setBody').html('<div class="set-bar">'
            + '<select class="layui-input" id="rkDb" style="width:110px;">' + dbOpts + '</select>'
            + '<input class="layui-input" id="rkKeyword" style="width:220px;" placeholder="按键名模糊搜索">'
            + '<button type="button" class="layui-btn" id="rkSearch">搜索</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="rkRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '<span style="flex:1"></span><span class="set-file" id="rkTotal"></span></div>'
            + '<div id="rkBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-bar" style="justify-content:flex-end;margin-top:10px;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="rkPrev">上一页</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="rkNext">下一页</button></div>');
        $('#rkDb').val(String(redisDb));
        $('#rkSearch').on('click', function () { redisKeyword = String($('#rkKeyword').val() || ''); redisPage = 1; loadRedisKeys(); });
        $('#rkKeyword').on('keydown', function (e) { if (e.key === 'Enter') { $('#rkSearch').click(); } });
        $('#rkRefresh').on('click', function () { redisPage = 1; loadRedisKeys(); });
        $('#rkDb').on('change', function () { redisDb = parseInt($(this).val(), 10) || 0; redisPage = 1; loadRedisKeys(); });
        $('#rkPrev').on('click', function () { if (redisPage > 1) { redisPage--; loadRedisKeys(); } });
        $('#rkNext').on('click', function () { redisPage++; loadRedisKeys(); });
        loadRedisKeys();
    }

    function loadRedisKeys() {
        $('#rkBox').html('<div class="set-empty">加载中…</div>');
        $.get(REDIS_API + '/keys', { db: redisDb, keyword: redisKeyword, page: redisPage, per_page: 20 }, function (res) {
            if (!res || res.code !== 0) {
                $('#rkBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取键列表失败') + '</div>');
                return;
            }
            var d = res.data || {};
            var items = d.items || [];
            var total = Number(d.total || 0);
            $('#rkTotal').text('共 ' + total + ' 个键' + (d.truncated ? '（已截断，仅扫描前 5000 个）' : '') + ' · 第 ' + redisPage + ' 页');
            if (!items.length) {
                $('#rkBox').html('<div class="set-empty">没有匹配的键</div>');
                return;
            }
            var html = '<div class="bt-table">'
                + '<div class="tr th" style="grid-template-columns:2.2fr .7fr .7fr 1.1fr;"><span>键名</span><span>类型</span><span>TTL</span><span>操作</span></div>';
            items.forEach(function (it) {
                var ttl = (it.ttl === -1 || it.ttl === undefined) ? '永久' : (it.ttl + ' 秒');
                html += '<div class="tr" style="grid-template-columns:2.2fr .7fr .7fr 1.1fr;">'
                    + '<span style="word-break:break-all;">' + esc(it.key) + '</span>'
                    + '<span>' + esc(it.type || '—') + '</span><span>' + esc(ttl) + '</span>'
                    + '<span class="op"><a data-rk-view="' + esc(it.key) + '">查看</a> <a class="danger" data-rk-del="' + esc(it.key) + '">删除</a></span></div>';
            });
            $('#rkBox').html(html + '</div>');
            $('#rkBox').off('click', 'a[data-rk-view]').on('click', 'a[data-rk-view]', function () { redisKeyView($(this).data('rk-view')); });
            $('#rkBox').off('click', 'a[data-rk-del]').on('click', 'a[data-rk-del]', function () { redisKeyDelete($(this).data('rk-del')); });
        }).fail(function (xhr) {
            $('#rkBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取键列表失败') + '</div>');
        });
    }

    function redisKeyView(key) {
        var load = layer.msg('读取…', { icon: 16, time: 0, shade: 0.1 });
        $.get(REDIS_API + '/keys', { db: redisDb, keyword: key, page: 1, per_page: 100 }, function (res) {
            layer.close(load);
            var items = (res && res.data && res.data.items) || [];
            var hit = null;
            items.forEach(function (it) { if (it.key === key) { hit = it; } });
            if (!hit) { layer.msg('键不存在或已过期', { icon: 2 }); return; }
            layer.open({
                type: 1,
                title: '键值 · ' + esc(key),
                area: ['640px', '420px'],
                content: '<div style="padding:12px;">'
                    + '<div class="set-note" style="margin-top:0;">类型 ' + esc(hit.type || '—') + ' · TTL ' + esc(hit.ttl) + '</div>'
                    + '<div class="red-note" id="rkWarn" style="display:none;">值超过面板回读长度（200 字符），已截断显示；为避免覆盖原数据，此键禁止在线保存。</div>'
                    + '<textarea class="set-editor" id="rkValue" style="height:220px;" spellcheck="false"></textarea>'
                    + '<div class="set-bar" style="margin-top:10px;justify-content:flex-end;">'
                    + '<button type="button" class="layui-btn layui-btn-primary" id="rkvClose">关闭</button>'
                    + '<button type="button" class="layui-btn" id="rkvSave" data-permission="cmspro.vhost.service.operate">保存</button></div></div>',
                success: function (layero) {
                    var val = hit.value === undefined ? '' : String(hit.value);
                    layero.find('#rkValue').val(val);
                    if (val.length >= 200) {
                        layero.find('#rkWarn').show();
                        layero.find('#rkvSave').addClass('layui-btn-disabled').prop('disabled', true);
                    }
                    layero.find('#rkvClose').on('click', function () { layer.closeAll(); });
                    layero.find('#rkvSave').on('click', function () {
                        $.post(REDIS_API + '/key/update', { db: redisDb, key: key, value: layero.find('#rkValue').val() }, function (r2) {
                            if (r2 && r2.code === 0) { layer.msg('已更新', { icon: 1 }); loadRedisKeys(); } else { layer.msg((r2 && r2.message) || '更新失败', { icon: 2 }); }
                        }).fail(function (xhr) { layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '更新失败', { icon: 2 }); });
                    });
                    setTimeout(hidePermButtons, 30);
                }
            });
        }).fail(function (xhr) {
            layer.close(load);
            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '读取失败', { icon: 2 });
        });
    }

    function redisKeyDelete(key) {
        layer.confirm('删除键「' + esc(key) + '」？删除后不可恢复。', { icon: 3, title: '删除键', btn: ['删除', '取消'] }, function (i) {
            layer.close(i);
            $.post(REDIS_API + '/key/delete', { db: redisDb, key: key }, function (res) {
                if (res && res.code === 0) { layer.msg(res.message || '已删除', { icon: 1 }); loadRedisKeys(); } else { layer.msg((res && res.message) || '删除失败', { icon: 2 }); }
            }).fail(function (xhr) { layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '删除失败', { icon: 2 }); });
        });
    }

    function pageExts() {
        $('#setBody').html('<div class="ext-chips" id="extTabs">'
            + '<button type="button" data-t="list" class="' + (extTab === 'list' ? 'on' : '') + '">安装列表</button>'
            + '<button type="button" data-t="installed" class="' + (extTab === 'installed' ? 'on' : '') + '">已安装扩展</button>'
            + '<button type="button" data-t="pecl" class="' + (extTab === 'pecl' ? 'on' : '') + '">pecl扩展安装</button>'
            + '</div><div id="extsPane"><div class="set-empty">加载中…</div></div>');
        $('#extTabs').on('click', 'button', function () {
            extTab = String($(this).data('t'));
            $('#extTabs button').removeClass('on');
            $(this).addClass('on');
            renderExtensionTable();
        });
        loadExtensions();
    }

    function pageFpmConfig() {
        $('#setBody').html('<div class="set-sub">FPM 配置文件</div>'
            + '<div class="set-note">面板当前把 PHP 主配置（php.ini）放在「配置文件」页维护；php-fpm.conf 的池参数尚未由面板接管，请到服务器上编辑：</div>'
            + '<div class="kv-table"><div class="row"><div class="k">配置文件</div><div class="v">/etc/php-fpm.d/www.conf 或 /www/server/php/{版本}/etc/php-fpm.conf</div></div>'
            + '<div class="row"><div class="k">面板主配置</div><div class="v">' + esc((setDetail && setDetail.config_file) || '—') + '</div></div></div>'
            + '<ul class="set-notes"><li>修改 php-fpm.conf 后需重载 PHP-FPM 生效。</li><li>池参数（max_children 等）可在「性能调整」页查看建议值。</li></ul>');
    }

    function pageDfns() {
        $('#setBody').html('<div class="set-sub">禁用函数<span class="tip">禁用后站点脚本无法调用这些函数，可提升环境安全性</span></div>'
            + '<div id="dfnsPane"><div class="set-empty">加载中…</div></div>');
        loadDisableFunctions();
    }

    function pageFpmParams() {
        var fields = [
            ['并发方案', 'select', '按内存规格生成建议值'],
            ['连接方式', 'select', 'tcp / unix socket'],
            ['连接信息', 'text', '监听地址与端口'],
            ['运行模式', 'select', 'static / dynamic / ondemand'],
            ['max_children', 'number', 'FPM 最大子进程数'],
            ['start_servers', 'number', '动态模式起始进程数'],
            ['min_spare_servers', 'number', '最少空闲进程数'],
            ['max_spare_servers', 'number', '最多空闲进程数']
        ];
        var html = '<div class="set-sub">性能调整<span class="tip">当前面板尚未接管 php-fpm.conf 池参数</span></div>'
            + '<div class="set-note" style="color:#f53f3f;">面板当前版本通过「配置文件」维护 php.ini；php-fpm.conf 的池参数暂未开放在线修改，下列为宝塔同款表单的建议参考值，实际修改请到 FPM配置文件 页手动编辑。</div>'
            + '<div class="set-form">';
        fields.forEach(function (f) {
            var ctrl;
            if (f[1] === 'select') {
                ctrl = '<select class="layui-input" disabled><option>（未接管）</option></select>';
            } else if (f[1] === 'number') {
                ctrl = '<input class="layui-input" type="number" disabled placeholder="—">';
            } else {
                ctrl = '<input class="layui-input" disabled placeholder="—">';
            }
            html += '<div class="set-field"><div class="k"><span>' + esc(f[0]) + '</span><i class="fa fa-question-circle field-tips" data-tip="' + esc(f[2]) + '"></i></div><div class="v">' + ctrl + '</div></div>';
        });
        html += '</div><ul class="set-notes">'
            + '<li>max_children 建议按「可用内存 / 单进程内存」估算，单进程约 40~80MB。</li>'
            + '<li>dynamic 模式适合访问波动较大的站点，static 模式适合稳定高并发。</li>'
            + '<li>unix socket 比 tcp 少一次网络栈开销，但只能本机使用。</li>'
            + '<li>修改池参数后需重载 PHP-FPM，站点会短暂中断。</li></ul>';
        $('#setBody').html(html);
        $('#setBody').off('mouseenter mouseleave', '.field-tips')
            .on('mouseenter', '.field-tips', function () {
                layer.tips($(this).data('tip'), this, { tips: [3, '#1f2329'], time: 0, maxWidth: 260 });
            })
            .on('mouseleave', '.field-tips', function () { layer.closeAll('tips'); });
    }

    function pagePhpLoad() {
        $('#setBody').html('<div class="set-sub">负载状态<span class="tip">直接读取 php-fpm status，无需开放外网</span><span class="rt">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="fpmRefresh"><i class="fa fa-refresh"></i> 刷新</button></span></div>'
            + '<div id="fpmBox"><div class="set-empty">加载中…</div></div>');
        $('#fpmRefresh').on('click', loadFpmStatus);
        loadFpmStatus();
    }

    function pageSession() {
        $('#setBody').html('<div class="set-sub">Session 存储<span class="tip">存储模式为 files 时使用本地目录</span></div>'
            + '<div id="paramBox"><div class="set-empty">加载中…</div></div>'
            + '<div class="set-sub">清理 Session 文件<span class="tip" id="sessTip"></span></div>'
            + '<div class="set-bar"><button type="button" class="layui-btn layui-btn-primary" id="sessClear" data-permission="cmspro.vhost.service.operate"><i class="fa fa-eraser"></i> 清理过期会话</button></div>'
            + '<div id="sessBox"><div class="set-empty">加载中…</div></div>'
            + '<ul class="set-notes"><li>只清理超过会话有效期的文件，仍活跃的登录会话不受影响。</li>'
            + '<li>存储模式改为 redis / memcached 时，链接地址、端口、密码需在「配置文件」中维护。</li>'
            + '<li>修改存储模式会重启 PHP，站点短暂中断。</li></ul>');
        $('#sessClear').on('click', clearSession);
        loadParams('会话');
        loadSession();
    }

    function pagePhpInfo() {
        $('#setBody').html('<div class="set-bar"><button type="button" class="layui-btn layui-btn-primary" id="piFull"><i class="fa fa-info-circle"></i> 查看完整 phpinfo</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="piRefresh"><i class="fa fa-refresh"></i> 刷新</button></div>'
            + '<div id="piBox"><div class="set-empty">加载中…</div></div>');
        $('#piFull').on('click', showPhpInfo);
        $('#piRefresh').on('click', loadPhpInfo);
        loadPhpInfo();
    }

    function loadPhpInfo() {
        $('#piBox').html('<div class="set-empty">加载中…</div>');
        $.get(API + '/php/info', function (res) {
            if (!res || res.code !== 0) {
                $('#piBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取 phpinfo 失败') + '</div>');
                return;
            }
            var d = res.data || {};
            $.get(API + '/php/extensions', function (r2) {
                var loaded = {};
                ((r2 && r2.data && r2.data.items) || []).forEach(function (it) { if (it.loaded) { loaded[String(it.name).toLowerCase()] = true; } });
                var groups = [
                    ['缓存器', ['opcache', 'xcache', 'apc', 'redis', 'memcache', 'memcached']],
                    ['加密解密库', ['openssl', 'sodium', 'mcrypt']],
                    ['数据库驱动', ['pdo_mysql', 'mysqli', 'pdo_sqlite', 'pdo_pgsql', 'pgsql']]
                ];
                var html = '<div class="kv-table">';
                [['PHP版本', d.version || '—'], ['安装位置', d.extension_dir || '—'], ['php.ini', d.ini || '—'], ['已加载配置', '见完整 phpinfo']].forEach(function (r) {
                    html += '<div class="row"><div class="k">' + esc(r[0]) + '</div><div class="v">' + esc(r[1]) + '</div></div>';
                });
                html += '</div><div class="pi-grid" style="margin-top:12px;">';
                groups.forEach(function (g) {
                    html += '<div class="pi-card"><div class="hd">' + esc(g[0]) + '</div>';
                    g[1].forEach(function (n) {
                        var on = !!loaded[n];
                        html += '<div class="it"><span>' + esc(n) + '</span><span class="' + (on ? 'yes' : 'no') + '">' + (on ? 'yes' : 'no') + '</span></div>';
                    });
                    html += '</div>';
                });
                html += '</div>';
                $('#piBox').html(html);
            });
        }).fail(function (xhr) {
            $('#piBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取 phpinfo 失败') + '</div>');
        });
    }

    function showConfigBackups() {
        layer.open({
            type: 1,
            title: '历史配置文件 · ' + esc(setSvc.label),
            area: ['620px', '460px'],
            content: '<div id="bkBox" style="padding:14px;"><div class="set-empty">加载中…</div></div>',
            success: function () {
                $.get(API + '/' + setSvc.key + '/config/backups', function (res) {
                    if (!res || res.code !== 0) {
                        $('#bkBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取历史文件失败') + '</div>');
                        return;
                    }
                    var d = res.data || {};
                    var items = d.items || [];
                    if (!items.length) {
                        $('#bkBox').html('<div class="set-empty">暂无历史文件；保存配置后会自动生成备份。</div>');
                        return;
                    }
                    var html = '<div class="set-note" style="margin-top:0;">共 ' + items.length + ' 个备份，恢复前面板会再备份一次当前文件。</div><div class="bt-table">'
                        + '<div class="tr th" style="grid-template-columns:1fr 120px 110px;"><span>文件名</span><span>大小</span><span>操作</span></div>';
                    items.forEach(function (it) {
                        html += '<div class="tr" style="grid-template-columns:1fr 120px 110px;">'
                            + '<span style="word-break:break-all;">' + esc(it.name) + '</span>'
                            + '<span>' + fmtBytes(it.size || 0) + '</span>'
                            + '<span class="op"><a data-bk="' + esc(it.name) + '">恢复</a></span></div>';
                    });
                    $('#bkBox').html(html + '</div>');
                    $('#bkBox').off('click', 'a[data-bk]').on('click', 'a[data-bk]', function () {
                        var name = $(this).data('bk');
                        layer.confirm('用「' + esc(name) + '」覆盖当前配置并重载服务？', { icon: 3, title: '恢复配置', btn: ['恢复', '取消'] }, function (i) {
                            layer.close(i);
                            var load = layer.msg('正在恢复…', { icon: 16, time: 0, shade: 0.1 });
                            $.post(API + '/' + setSvc.key + '/config/restore', { backup: name, reload: 1 }, function (r2) {
                                layer.close(load);
                                if (r2 && r2.code === 0) {
                                    layer.msg(r2.message || '已恢复', { icon: 1, time: 2500 });
                                    if (setSvc.key === 'php') {
                                        waitServiceBack('php', 'restart');
                                        return;
                                    }
                                    if ($('#cfgContent').length) { loadConfig(); }
                                    loadDetail();
                                } else {
                                    layer.msg((r2 && r2.message) || '恢复失败', { icon: 2, time: 6000 });
                                }
                            }).fail(function (xhr) {
                                layer.close(load);
                                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '恢复失败', { icon: 2, time: 6000 });
                            });
                        });
                    });
                }).fail(function (xhr) {
                    $('#bkBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取历史文件失败') + '</div>');
                });
            }
        });
    }    function loadDetail(cb) {
        if (!setSvc) { return; }
        $.get(API + '/' + setSvc.key + '/detail', function (res) {
            if (!res || res.code !== 0) {
                $('#setInfo').html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取服务信息失败') + '</div>');
                if (typeof cb === 'function') { cb(); }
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
            var html = '<div class="kv-table">';
            rows.forEach(function (r) {
                html += '<div class="row"><div class="k">' + esc(r[0]) + '</div><div class="v">' + esc(r[1]) + '</div></div>';
            });
            html += '</div>';

            var logs = Array.isArray(d.logs) ? d.logs : [];
            if (logs.length) {
                html += '<div class="set-sub" style="margin-top:14px;">日志文件</div><div class="kv-table">';
                logs.forEach(function (l) {
                    html += '<div class="row"><div class="k">' + esc(l.label || l.key) + (l.exists ? '' : ' · 尚未生成') + '</div><div class="v">' + esc(l.path || '') + '</div></div>';
                });
                html += '</div>';
            }
            $('#setInfo').html(html);
            if ($('#setTopline').length) { $('#setTopline').replaceWith(toplineHtml()); }
            if (typeof cb === 'function') { cb(); }
        }).fail(function (xhr) {
            $('#setInfo').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取服务信息失败') + '</div>');
            if (typeof cb === 'function') { cb(); }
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
                updateCfgNums();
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
                    if (reload && setSvc.key === 'php') {
                        waitServiceBack('php', 'restart');
                        return;
                    }
                    loadConfig();
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                if (reload && setSvc.key === 'php' && (xhr.status === 502 || xhr.status === 0)) {
                    waitServiceBack('php', 'restart');
                    return;
                }
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '保存失败', { icon: 2, time: 6000 });
            });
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
                        layer.alert((res.message || '安装完成') + '<br><br>文件：' + esc(d.file || '') + '<br>来源：' + esc(d.source || ''), { icon: 1, title: '安装完成' }, function () {
                            $('#extName').val('');
                            $('#extUrl').val('');
                            waitServiceBack('php', 'restart');
                        });
                    } else {
                        layer.alert((res && res.message) || '安装失败', { icon: 2, title: '安装失败' });
                    }
                },
                error: function (xhr) {
                    layer.close(load);
                    if (xhr.status === 502 || xhr.status === 0) {
                        layer.alert('扩展包已处理，PHP 正在重启；页面会在服务恢复后自动刷新。', { icon: 1, title: '安装完成' }, function () {
                            waitServiceBack('php', 'restart');
                        });
                        return;
                    }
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

    function loadParams(group) {
        if (!setSvc) { return; }
        var box = $('#paramBox');
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/params', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取参数失败') + '</div>');
                return;
            }
            renderParams(res.data || {}, group || '');
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取参数失败') + '</div>');
        });
    }

    // 上传限制 / 超时限制：只取指定 key，按数字 + 单位展示
    function loadParamsKeys(keys, unit) {
        if (!setSvc) { return; }
        var box = $('#paramBox');
        box.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/params', function (res) {
            if (!res || res.code !== 0) {
                box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取参数失败') + '</div>');
                return;
            }
            var items = ((res.data && res.data.items) || []).filter(function (p) { return keys.indexOf(p.key) >= 0; });
            var html = '<div class="set-form">';
            items.forEach(function (p) {
                var raw = String(p.value === undefined || p.value === null ? '' : p.value);
                var num = raw.replace(/[^\d.-]/g, '');
                if (unit === 'M') { num = String(Math.max(0, Math.round(parseSizeText(raw) / 1048576))); }
                var tip = p.tip ? '<i class="fa fa-question-circle field-tips" data-tip="' + esc(p.tip) + '"></i>' : '';
                html += '<div class="set-field"><div class="k"><span>' + esc(p.label) + '</span>' + (p.unit ? '<span class="unit">（' + esc(p.unit) + '）</span>' : '') + tip + '</div>'
                    + '<div class="v" style="display:flex;align-items:center;gap:8px;">'
                    + '<input class="layui-input set-param" style="width:160px;" data-key="' + esc(p.key) + '"' + (unit ? ' data-unit="' + unit + '"' : '') + ' value="' + esc(num) + '">'
                    + (unit ? '<span style="font-size:12px;color:#86909c;">' + esc(unit) + 'B</span>' : '')
                    + '</div></div>';
            });
            html += '</div><div class="set-actions">'
                + '<button type="button" class="layui-btn" id="paramSaveReload" data-permission="cmspro.vhost.service.operate">保存</button>'
                + '<span class="set-file" style="align-self:center;">保存后会重载 PHP，站点短暂中断</span></div>';
            box.html(html);
            box.off('mouseenter mouseleave', '.field-tips')
                .on('mouseenter', '.field-tips', function () {
                    var tip = $(this).data('tip');
                    if (tip) { layer.tips(tip, this, { tips: [3, '#1f2329'], time: 0, maxWidth: 260 }); }
                })
                .on('mouseleave', '.field-tips', function () { layer.closeAll('tips'); });
            $('#paramSaveReload').on('click', function () { saveParams(true); });
            setTimeout(hidePermButtons, 30);
        }).fail(function (xhr) {
            box.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取参数失败') + '</div>');
        });
    }

    // MySQL 优化方案：按内存规格套用建议值（经验值，保存后重启生效）
    function applyMysqlPreset(gb) {
        var mb = gb * 1024;
        var map = {
            innodb_buffer_pool_size: Math.round(mb / 2) + 'M',
            key_buffer_size: Math.min(256, Math.max(32, Math.round(mb / 16))) + 'M',
            tmp_table_size: Math.min(64, Math.max(16, Math.round(mb / 64))) + 'M',
            innodb_log_buffer_size: Math.min(64, Math.max(8, Math.round(mb / 128))) + 'M',
            max_allowed_packet: '64M',
            sort_buffer_size: '512K',
            read_buffer_size: '512K',
            read_rnd_buffer_size: '512K',
            join_buffer_size: '512K',
            thread_stack: '256K',
            binlog_cache_size: '32K',
            table_open_cache: gb >= 8 ? 2048 : (gb >= 4 ? 1024 : 512),
            thread_cache_size: gb >= 8 ? 128 : 64,
            max_connections: 300
        };
        Object.keys(map).forEach(function (k) {
            var el = $('#paramBox .set-param[data-key="' + k + '"]');
            if (el.length) { el.val(map[k]); }
        });
        updateMemEstimate();
    }

    function parseSizeText(v) {
        var m = String(v || '').trim().toUpperCase().match(/^([\d.]+)\s*([KMGT]?)/);
        if (!m) { return 0; }
        var n = parseFloat(m[1]) || 0;
        var unit = { K: 1024, M: 1048576, G: 1073741824, T: 1099511627776 }[m[2]] || 1;
        return n * unit;
    }

    function updateMemEstimate() {
        var sum = 0;
        var perConn = ['sort_buffer_size', 'read_buffer_size', 'read_rnd_buffer_size', 'join_buffer_size', 'binlog_cache_size'];
        $('#paramBox .set-param').each(function () {
            var key = String($(this).data('key'));
            if (perConn.indexOf(key) >= 0) { sum += parseSizeText($(this).val()) * 300; return; }
            if (['innodb_buffer_pool_size', 'key_buffer_size', 'tmp_table_size', 'innodb_log_buffer_size', 'thread_stack', 'max_allowed_packet'].indexOf(key) >= 0) {
                sum += parseSizeText($(this).val());
            }
        });
        $('#memEst').text('预计最大使用内存约 ' + fmtBytes(sum));
    }

    function paramField(p) {
        var val = p.value === undefined || p.value === null ? '' : String(p.value);
        // 旧面板或配置项不存在时用 schema 默认值兜底，避免空输入框提交后被校验拦截。
        if (val === '' && p.default !== undefined && p.default !== null) { val = String(p.default); }
        var ctrl = '';
        if (p.type === 'select') {
            var opts = '<option value="">（未设置）</option>';
            (p.options || []).forEach(function (o) {
                opts += '<option value="' + esc(o.value) + '"' + (String(o.value) === val ? ' selected' : '') + '>' + esc(o.label) + '</option>';
            });
            ctrl = '<select class="layui-input set-param" data-key="' + esc(p.key) + '">' + opts + '</select>';
        } else {
            // number 类型必须是浏览器能解析的纯数字；配置里本来就存在 1k、auto
            // 这类合法写法（gzip_min_length / worker_processes），若原样塞进
            // type=number 会被浏览器拒绝并报 "The specified value ... cannot be parsed"。
            var numeric = /^-?\d+(\.\d+)?$/.test(String(val).trim());
            var inputType = (p.type === 'number' && numeric) ? ' type="number"' : ' type="text"';
            ctrl = '<input class="layui-input set-param" data-key="' + esc(p.key) + '" value="' + esc(val) + '"'
                + inputType + '>';
        }
        var unit = p.unit ? ' <span class="unit">（' + esc(p.unit) + '）</span>' : '';
        var tip = p.tip ? ' <i class="fa fa-question-circle field-tips" data-tip="' + esc(p.tip) + '"></i>' : '';
        return '<div class="set-field"><div class="k"><span>' + esc(p.label) + '</span>' + unit + tip + '</div><div class="v">' + ctrl + '</div></div>';
    }

    function renderParams(d, group) {
        var want = group ? String(group).split(',') : [];
        var items = (d.items || []).filter(function (p) { return !want.length || want.indexOf(p.group) >= 0; });
        var html = '';
        if (!items.length) {
            html += '<div class="set-empty">面板没有返回该分组的参数</div>';
        }
        var map = {};
        var groups = [];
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
        if (items.length) {
            var reloadLabel = (setSvc.key === 'mysql') ? '保存并重启数据库' : (setSvc.key === 'redis' ? '保存并重启服务' : '保存并重载');
            html += '<div class="set-actions">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="paramSave" data-permission="cmspro.vhost.service.operate">仅保存</button>'
                + '<button type="button" class="layui-btn" id="paramSaveReload" data-permission="cmspro.vhost.service.operate">' + reloadLabel + '</button>'
                + '<span class="set-file" style="align-self:center;">' + esc(d.file || '') + '</span>'
                + '</div>';
        }
        if (setSvc.key === 'redis' && group === '性能调整') {
            html += '<p class="red-note">bind 建议只保留 127.0.0.1；改成 0.0.0.0 会让 Redis 暴露到公网，务必同时设置 requirepass 强密码。</p>';
        }

        $('#paramBox').html(html);

        $('#paramBox').off('mouseenter mouseleave', '.field-tips')
            .on('mouseenter', '.field-tips', function () {
                var tip = $(this).data('tip');
                if (!tip) { return; }
                layer.tips(tip, this, { tips: [3, '#1f2329'], time: 0, maxWidth: 260 });
            })
            .on('mouseleave', '.field-tips', function () { layer.closeAll('tips'); });

        $('#paramSave').on('click', function () { saveParams(false); });
        $('#paramSaveReload').on('click', function () { saveParams(true); });
        if (setSvc.key === 'mysql') { updateMemEstimate(); }
        setTimeout(hidePermButtons, 50);
    }
    function collectParams() {
        var values = {};
        $('#paramBox .set-param').each(function () {
            var v = String($(this).val());
            var unit = $(this).data('unit');
            if (unit && !String(v).trim()) { return; }
            values[$(this).data('key')] = unit ? (v + unit) : v;
        });
        return values;
    }

    function saveParams(reload) {
        if (!setSvc) { return; }
        var verb = (setSvc.key === 'mysql') ? '重启数据库' : (setSvc.key === 'redis' ? '重启服务' : '重载');
        var tip = reload
            ? '保存后会立即' + verb + '「' + esc(setSvc.label) + '」，相关站点可能短暂中断，确定继续？'
            : '确定保存「' + esc(setSvc.label) + '」的参数？';
        layer.confirm(tip, { icon: 3, title: '保存参数', btn: ['确定', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg(reload ? ('正在保存并' + verb + '…') : '正在保存…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/params', { values: collectParams(), reload: reload ? 1 : 0 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '参数已保存', { icon: 1, time: 2500 });
                    if (reload && setSvc.key === 'php') {
                        waitServiceBack('php', 'restart');
                        return;
                    }
                    switchPage(setPage || 'params');
                    loadDetail();
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                if (reload && setSvc.key === 'php' && (xhr.status === 502 || xhr.status === 0)) {
                    waitServiceBack('php', 'restart');
                    return;
                }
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
            var html = '<div class="bt-table">'
                + '<div class="tr th" style="grid-template-columns:2fr .8fr 1.2fr .8fr;"><span>文件名</span><span>大小</span><span>最后修改时间</span><span>操作</span></div>';
            items.forEach(function (it) {
                html += '<div class="tr" style="grid-template-columns:2fr .8fr 1.2fr .8fr;">'
                    + '<span style="word-break:break-all;">' + esc(it.name) + (it.current ? ' <span style="color:#16baaa;">当前</span>' : '') + '</span>'
                    + '<span>' + fmtBytes(it.size) + '</span>'
                    + '<span>' + esc(it.modified || it.mtime || '—') + '</span>'
                    + '<span class="op">' + (it.current ? '<span style="color:#c9cdd4;">—</span>' : '<a class="danger" data-bl-del="' + esc(it.name) + '">删除</a>') + '</span></div>';
            });
            html += '</div>';
            if (d.expire_seconds) {
                html += '<div class="set-note">自动清理周期：' + esc(d.expire_seconds) + ' 秒；目录：' + esc(d.data_dir || '—') + '</div>';
            } else {
                html += '<div class="set-note">日志目录：' + esc(d.data_dir || '—') + '</div>';
            }
            $('#blBox').html(html);
            $('#blBox').off('click', 'a[data-bl-del]').on('click', 'a[data-bl-del]', function () {
                deleteBinlog($(this).data('bl-del'));
            });
        }).fail(function (xhr) {
            $('#blBox').html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function deleteBinlog(name) {
        layer.confirm('删除二进制日志「' + esc(name) + '」会连同它之前的日志一起清理，无法再按这些日志做时间点恢复。确定继续？',
            { icon: 3, title: '删除二进制日志', btn: ['删除', '取消'] }, function (i) {
                layer.close(i);
                var load = layer.msg('正在删除…', { icon: 16, time: 0, shade: 0.1 });
                $.post(API + '/mysql/binlogs/delete', { name: name }, function (res) {
                    layer.close(load);
                    if (res && res.code === 0) {
                        layer.msg(res.message || '已删除', { icon: 1, time: 2500 });
                        loadBinlogs();
                    } else {
                        layer.msg((res && res.message) || '删除失败', { icon: 2, time: 6000 });
                    }
                }).fail(function (xhr) {
                    layer.close(load);
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '删除失败', { icon: 2, time: 6000 });
                });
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

    var extItems = [];
    var dfFuncs = [];
    var extDescMap = {
        opcache: ['缓存器', '用于加速 PHP 脚本执行'],
        xcache: ['缓存器', 'PHP 脚本缓存器'],
        apc: ['缓存器', 'PHP 脚本缓存器'],
        redis: ['缓存器', '基于内存可持久化的 Key-Value 数据库'],
        memcache: ['缓存器', '强大的内存缓存器'],
        memcached: ['缓存器', '比 memcache 支持更多高级功能'],
        imagick: ['图像处理', 'Imagick 高性能图形库'],
        gd: ['图像处理', 'GD 图像处理库'],
        fileinfo: ['通用扩展', '识别文件的 MIME 类型'],
        xdebug: ['调试器', '开源的 PHP 程序调试器'],
        imap: ['邮件服务', '邮件收发相关扩展'],
        curl: ['通用扩展', 'HTTP/HTTPS 网络请求'],
        mbstring: ['通用扩展', '多字节字符串处理'],
        zip: ['通用扩展', 'Zip 压缩包读写'],
        openssl: ['通用扩展', 'SSL/TLS 加密通信'],
        pdo_mysql: ['数据库', 'MySQL 数据库连接（PDO）'],
        mysqli: ['数据库', 'MySQL 数据库连接'],
        intl: ['通用扩展', '国际化与本地化支持'],
        soap: ['通用扩展', 'SOAP 协议支持'],
        sockets: ['通用扩展', '套接字通信支持'],
        ftp: ['通用扩展', 'FTP 客户端支持'],
        bcmath: ['通用扩展', '任意精度数学运算'],
        sodium: ['通用扩展', '现代加密算法库'],
        xml: ['通用扩展', 'XML 解析支持']
    };
    function extMeta(name) {
        return extDescMap[String(name).toLowerCase()] || ['扩展', '—'];
    }

    function loadExtensions() {
        var pane = $('#extsPane');
        pane.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/extensions', function (res) {
            if (!res || res.code !== 0) {
                pane.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            extItems = (res.data && res.data.items) || [];
            renderExtensionTable();
        }).fail(function (xhr) {
            pane.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function renderExtensionTable() {
        var pane = $('#extsPane');
        if (extTab === 'installed') {
            var names = extItems.filter(function (it) { return it.loaded; }).map(function (it) { return it.name; });
            var list = '<div class="df-list">';
            if (!names.length) { list += '<div class="df-row"><span class="ds">没有已安装的扩展</span></div>'; }
            names.forEach(function (n) { list += '<div class="df-row"><span class="nm">' + esc(n) + '</span></div>'; });
            pane.html(list + '</div><ul class="set-notes"><li>列表来自当前 php.ini 已加载的扩展。</li><li>需要安装或卸载扩展请切回「安装列表」。</li></ul>');
            return;
        }
        if (extTab === 'pecl') {
            pane.html('<div class="set-bar"><input class="layui-input" id="extName" style="width:150px;" placeholder="扩展名，如 redis">'
                + '<input class="layui-input" id="extUrl" style="flex:1;min-width:260px;" placeholder="预编译扩展包地址（dll/so 或 zip/tar.gz）">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="extInstall" data-permission="cmspro.vhost.service.operate"><i class="fa fa-cloud-download"></i> 安装扩展包</button></div>'
                + '<ul class="set-notes"><li>面板只安装预编译扩展包，不在服务器上做源码编译（pecl build 需要编译工具链且耗时不可控）。</li>'
                + '<li>扩展包须匹配当前 PHP 版本、线程安全（TS/NTS）与 CPU 架构。</li>'
                + '<li>安装完成后会自动写入 php.ini 并重启 PHP，站点短暂中断。</li></ul>');
            pane.find('#extInstall').on('click', installExtension);
            setTimeout(hidePermButtons, 50);
            return;
        }
        var rows = extItems;
        var html = '<div class="ext-table">'
            + '<div class="tr th"><span>名称</span><span>类型</span><span>说明</span><span>状态</span><span>操作</span></div>';
        if (!rows.length) {
            html += '<div class="tr"><span style="grid-column:1/-1;text-align:center;color:#86909c;padding:16px 0;">面板未返回扩展列表</span></div>';
        }
        rows.forEach(function (it) {
            var meta = extMeta(it.name);
            var st = it.loaded ? '<span class="st-yes">✔</span>' : '<span class="st-no">✘</span>';
            var op;
            if (it.builtin) { op = '<span class="mut">内置</span>'; }
            else if (it.loaded) { op = '<a class="ext-undo" data-ext="' + esc(it.name) + '" data-enable="0">卸载</a>'; }
            else if (it.toggleable) { op = '<a class="ext-do" data-ext="' + esc(it.name) + '" data-enable="1">安装</a>'; }
            else { op = '<span class="mut">—</span>'; }
            html += '<div class="tr"><span class="nm" title="' + esc(it.name) + '">' + esc(it.name) + '</span>'
                + '<span>' + esc(meta[0]) + '</span><span class="ds">' + esc(meta[1]) + '</span>'
                + '<span class="st">' + st + '</span><span class="op">' + op + '</span></div>';
        });
        html += '</div>'
            + '<ul class="set-notes"><li>点击「安装 / 卸载」会重启 PHP，站点短暂中断。</li>'
            + '<li>Redis 扩展仅支持一个 PHP 版本安装使用。</li>'
            + '<li>opcache、xcache、apc 只安装其中一个，否则可能导致站点程序异常。</li>'
            + '<li>需要离线安装预编译扩展包时，切到「pecl扩展安装」。</li></ul>';
        pane.html(html);
        pane.off('click', 'a[data-ext]').on('click', 'a[data-ext]', function () {
            var name = $(this).data('ext');
            var enable = String($(this).data('enable')) === '1';
            layer.confirm((enable ? '安装' : '卸载') + '扩展「' + esc(name) + '」会重启 PHP，相关站点短暂中断，确定继续？', { icon: 3, title: '扩展管理', btn: ['确定', '取消'] }, function (i) {
                layer.close(i);
                var load = layer.msg('正在重启 PHP…', { icon: 16, time: 0, shade: 0.1 });
                $.post(API + '/' + setSvc.key + '/extensions', { name: name, enable: enable ? 1 : 0 }, function (r2) {
                    layer.close(load);
                    if (r2 && r2.code === 0) {
                        layer.msg((r2.message) || '已切换', { icon: 1, time: 3000 });
                        waitServiceBack('php', 'restart');
                    } else {
                        layer.msg((r2 && r2.message) || '切换失败', { icon: 2, time: 6000 });
                    }
                }).fail(function (xhr) {
                    layer.close(load);
                    if (xhr.status === 502 || xhr.status === 0) {
                        waitServiceBack('php', 'restart');
                        return;
                    }
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '切换失败', { icon: 2, time: 6000 });
                });
            });
        });
        setTimeout(hidePermButtons, 50);
    }

    function loadDisableFunctions() {
        var pane = $('#dfnsPane');
        pane.html('<div class="set-empty">加载中…</div>');
        $.get(API + '/' + setSvc.key + '/disable-functions', function (res) {
            if (!res || res.code !== 0) {
                pane.html('<div class="set-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取失败') + '</div>');
                return;
            }
            dfFuncs = String((res.data && res.data.list) || '').split(/[,\n]/)
                .map(function (s) { return s.trim(); }).filter(Boolean);
            renderDisableFunctions();
        }).fail(function (xhr) {
            pane.html('<div class="set-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取失败') + '</div>');
        });
    }

    function renderDisableFunctions() {
        var pane = $('#dfnsPane');
        var html = '<div class="set-bar"><input class="layui-input" id="dfInput" style="flex:1;min-width:260px;" placeholder="添加要被禁止的函数名，如：exec">'
            + '<button type="button" class="layui-btn" id="dfSave" data-permission="cmspro.vhost.service.operate"><i class="fa fa-save"></i> 保存</button></div>'
            + '<div class="df-list">';
        if (!dfFuncs.length) {
            html += '<div class="df-row"><span class="ds">尚未禁用任何函数</span></div>';
        }
        dfFuncs.forEach(function (f) {
            html += '<div class="df-row"><span class="nm">' + esc(f) + '</span><a data-fn="' + esc(f) + '">删除</a></div>';
        });
        html += '</div>'
            + '<ul class="set-notes"><li>在此处可以禁用指定函数的调用，以增强环境安全性。</li><li>强烈建议禁用 exec、system 等危险函数。</li><li>保存后 PHP 会重启，站点短暂中断。</li></ul>';
        pane.html(html);
        pane.find('#dfSave').on('click', saveDisableFunctions);
        pane.off('click', 'a[data-fn]').on('click', 'a[data-fn]', function () {
            var fn = String($(this).data('fn'));
            layer.confirm('删除禁用函数「' + esc(fn) + '」会重启 PHP，确定继续？', { icon: 3, title: '禁用函数', btn: ['确定', '取消'] }, function (i) {
                layer.close(i);
                postDisableFunctions(dfFuncs.filter(function (x) { return x !== fn; }));
            });
        });
        setTimeout(hidePermButtons, 50);
    }

    function saveDisableFunctions() {
        var add = String($('#dfInput').val() || '').trim();
        var list = dfFuncs.slice();
        if (add) {
            if (!/^[A-Za-z_][A-Za-z0-9_]*$/.test(add)) { layer.msg('函数名不合法', { icon: 2 }); return; }
            if (list.indexOf(add) < 0) { list.push(add); }
        }
        postDisableFunctions(list);
    }

    function postDisableFunctions(list) {
        layer.confirm('保存禁用函数会重启 PHP，相关站点短暂中断，确定继续？', { icon: 3, title: '禁用函数', btn: ['保存并重启', '取消'] }, function (i) {
            layer.close(i);
            var load = layer.msg('正在保存并重启 PHP…', { icon: 16, time: 0, shade: 0.1 });
            $.post(API + '/' + setSvc.key + '/disable-functions', { list: list.join(','), reload: 1 }, function (res) {
                layer.close(load);
                if (res && res.code === 0) {
                    layer.msg((res.message) || '已保存', { icon: 1, time: 3000 });
                    waitServiceBack('php', 'restart');
                } else {
                    layer.msg((res && res.message) || '保存失败', { icon: 2, time: 6000 });
                }
            }).fail(function (xhr) {
                layer.close(load);
                if (xhr.status === 502 || xhr.status === 0) {
                    waitServiceBack('php', 'restart');
                    return;
                }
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

