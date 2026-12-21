<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        :root {
            --db-primary: #16baaa;
            --db-text: #1f2329;
            --db-sub: #86909c;
            --db-line: #eceff3;
        }
        body { background: #f7f9fb; }
        .db-wrap { padding: 16px; }
        .layui-table-cell { height: auto; line-height: 24px; }
        .db-card { border: 1px solid var(--db-line); border-radius: 10px; background: #fff; box-shadow: 0 2px 10px rgba(31,35,41,.05); }

        /* ── 工具栏 ── */
        .db-toolbar {
            display: flex; flex-wrap: wrap; gap: 12px; align-items: center;
            justify-content: space-between; padding: 16px 18px 8px;
        }
        .db-toolbar .left { display: flex; gap: 8px; align-items: center; }
        .db-toolbar .right { display: flex; gap: 8px; align-items: center; margin-left: auto; }
        .db-toolbar .layui-input { height: 34px; border-radius: 6px; }
        .db-toolbar .layui-btn { height: 34px; line-height: 34px; border-radius: 6px; padding: 0 14px; font-size: 12px; }
        .db-toolbar .btn-primary { background: var(--db-primary); }
        .db-toolbar .btn-root { border: 1px solid #ffd8bf; background: #fff7f0; color: #d25f00; }
        .db-toolbar .btn-root:hover { background: #fff1e6; color: #b84d00; }
        .db-toolbar .btn-ghost { border: 1px solid #e5e6eb; background: #fff; color: #4e5969; }
        .db-table-wrap { padding: 0 18px 18px; }
        .db-pane-tips { font-size: 12px; color: #8a8f99; line-height: 1.9; padding: 0 18px 16px; }
        .db-pane-tips .fa { color: var(--db-primary); margin-right: 4px; }

        /* ── 备份管理弹层 ── */
        .bak-head { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 14px 18px 12px; border-bottom: 1px dashed var(--db-line); }
        .bak-head .title { font-size: 13px; font-weight: 600; color: var(--db-text); }
        .bak-head .title small { font-weight: 400; color: var(--db-sub); margin-left: 6px; }
        .bak-head .ops { display: flex; gap: 8px; align-items: center; }
        .bak-head .layui-btn { height: 32px; line-height: 32px; border-radius: 6px; padding: 0 12px; font-size: 12px; }
        .bak-body { padding: 12px 18px 18px; }
        .bak-table { width: 100%; border-collapse: collapse; font-size: 12px; }
        .bak-table th { text-align: left; color: var(--db-sub); font-weight: 500; padding: 8px 10px; border-bottom: 1px solid var(--db-line); background: #fafbfc; }
        .bak-table td { padding: 9px 10px; border-bottom: 1px solid #f4f6f8; color: var(--db-text); vertical-align: middle; }
        .bak-table tr:hover td { background: #fafcfc; }
        .bak-name { font-family: Consolas, Monaco, monospace; color: var(--db-text); word-break: break-all; }
        .bak-size { color: var(--db-sub); white-space: nowrap; }
        .bak-ops a { margin-right: 8px; font-size: 12px; }
        .bak-ops a.danger { color: #f53f3f; }
        .bak-ops a.disabled { color: #c9cdd4; cursor: not-allowed; }
        .bak-empty { padding: 36px 0; text-align: center; color: var(--db-sub); font-size: 13px; }
        .bak-tip { margin-top: 12px; font-size: 12px; color: #8a8f99; line-height: 1.8; }
        .bak-auto { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #4e5969; }
        .bak-auto input { width: 14px; height: 14px; }

        /* ── 弹层内的字段块 ── */
        .pw-box { font-family: Consolas, Monaco, monospace; font-size: 13px; color: var(--db-text); background: #f7f9fb; border: 1px solid var(--db-line); border-radius: 6px; padding: 8px 10px; word-break: break-all; }
        .env-box { font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.8; color: #4e5969; background: #f7f9fb; border: 1px solid var(--db-line); border-radius: 6px; padding: 10px 12px; white-space: pre-wrap; word-break: break-all; }
        .dlg-label { width: 78px; }
        .dlg-block { margin-left: 108px; }
        .dlg-tip { font-size: 12px; color: #8a8f99; line-height: 1.8; }
        .dlg-section-title { font-size: 13px; font-weight: 600; color: var(--db-text); margin: 4px 0 10px; display: flex; align-items: center; gap: 6px; }
        .dlg-section-title .fa { color: var(--db-primary); }
        .dlg-divider { border-top: 1px dashed var(--db-line); margin: 12px 0 14px; }
        .notice-box { background: #fff7f0; border: 1px solid #ffd8bf; border-radius: 8px; padding: 12px 14px; color: #b84d00; font-size: 12px; line-height: 1.9; }
        .notice-box ul { margin: 6px 0 0 16px; padding: 0; }
        .notice-box li { list-style: disc; }

        /* ── Redis ── */
        .redis-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 16px 18px 0; }
        .redis-head .left { display: flex; gap: 10px; align-items: center; font-size: 13px; color: var(--db-sub); }
        .redis-head .right { display: flex; gap: 8px; }
        .redis-head .layui-btn { height: 32px; line-height: 32px; border-radius: 6px; font-size: 12px; padding: 0 12px; }
        .redis-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; padding: 16px 18px 0; }
        .redis-stat { border: 1px solid var(--db-line); border-radius: 10px; padding: 14px 16px; background: #fff; }
        .redis-stat .lb { font-size: 12px; color: var(--db-sub); display: flex; align-items: center; gap: 6px; }
        .redis-stat .lb .fa { color: var(--db-primary); }
        .redis-stat .vl { margin-top: 8px; font-size: 22px; font-weight: 600; color: var(--db-text); line-height: 1.2; word-break: break-all; }
        .redis-stat .vl small { font-size: 12px; font-weight: 400; color: var(--db-sub); margin-left: 4px; }
        .redis-stat .ft { margin-top: 6px; font-size: 12px; color: var(--db-sub); }
        .redis-sub { padding: 18px 18px 0; }
        .redis-sub .hd { font-size: 13px; font-weight: 600; color: var(--db-text); margin-bottom: 10px; }
        .redis-keyspace { padding: 0 18px 18px; }
        .redis-empty { padding: 18px; }
        .redis-info-link { margin-left: 4px; font-size: 12px; color: var(--db-primary); cursor: pointer; }
        .redis-info-link:hover { text-decoration: underline; }
        .redis-dbbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; padding: 14px 18px 6px; }
        .redis-dbtabs { display: flex; gap: 4px; flex-wrap: wrap; }
        .redis-dbtab {
            min-width: 46px; text-align: center; padding: 6px 10px; font-size: 13px; color: #4e5969;
            border: 1px solid var(--db-line); border-radius: 6px; background: #fff; cursor: pointer; user-select: none;
        }
        .redis-dbtab:hover { border-color: var(--db-primary); color: var(--db-primary); }
        .redis-dbtab.active { background: var(--db-primary); border-color: var(--db-primary); color: #fff; }
        .redis-dbtab .cnt { font-size: 11px; opacity: .75; margin-left: 3px; }
        .redis-search { display: flex; gap: 8px; align-items: center; }
        .redis-search .layui-input { width: 280px; height: 34px; border-radius: 6px; }
        .redis-search .layui-btn { height: 34px; line-height: 34px; border-radius: 6px; padding: 0 12px; }
        .redis-table-wrap { padding: 8px 18px 18px; }
        .redis-key-empty { padding: 24px 0; }
        .key-cell { font-family: Consolas, Monaco, monospace; font-size: 12px; color: var(--db-text); word-break: break-all; cursor: pointer; }
        .key-cell:hover { color: var(--db-primary); }
        .val-cell { font-family: Consolas, Monaco, monospace; font-size: 12px; color: #6b7280; max-width: 360px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; display: block; }
        .ttl-cell { font-size: 12px; color: #4e5969; }
        .ttl-cell.perm { color: #86909c; }
        .key-type { display: inline-block; font-size: 11px; padding: 1px 7px; border-radius: 4px; background: #f2f3f5; color: #4e5969; font-family: Consolas, Monaco, monospace; }
        .key-ops a { margin-right: 6px; }

        @media (max-width: 992px) { .redis-stats { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 576px) { .redis-stats { grid-template-columns: 1fr; } }
        @media (prefers-reduced-motion: reduce) { * { animation-duration: .01ms !important; transition-duration: .01ms !important; } }
    </style>
</head>
<body>
<div class="pear-container db-wrap">
    <div class="db-card">
        <div class="layui-tab layui-tab-brief" lay-filter="dbTabs" style="margin:0;">
            <ul class="layui-tab-title" style="padding:0 16px;">
                <li class="layui-this" lay-id="mysql"><i class="fa fa-database"></i> MySQL</li>
                <li lay-id="redis"><i class="fa fa-bolt"></i> Redis</li>
            </ul>
            <div class="layui-tab-content" style="padding:0;">

                {{-- MySQL --}}
                <div class="layui-tab-item layui-show">
                    <div class="db-toolbar">
                        <div class="left">
                            <div class="layui-input-inline" style="width:240px;">
                                <input type="text" id="keyword" placeholder="库名或账号关键字" class="layui-input" autocomplete="off">
                            </div>
                            <button type="button" class="layui-btn btn-primary" id="btnSearch"><i class="fa fa-search"></i> 查询</button>
                            <button type="button" class="layui-btn btn-ghost" id="btnReset">重置</button>
                        </div>
                        <div class="right">
                            <button type="button" class="layui-btn btn-primary" id="btnCreateDb" data-permission="cmspro.vhost.database.operate"><i class="fa fa-plus"></i> 创建数据库</button>
                            <button type="button" class="layui-btn btn-root" id="btnRoot" data-permission="cmspro.vhost.database.view"><i class="fa fa-key"></i> ROOT 账号</button>
                            <button type="button" class="layui-btn btn-ghost" id="btnRefresh"><i class="fa fa-refresh"></i></button>
                        </div>
                    </div>
                    <div class="db-table-wrap">
                        <table id="dbTable" lay-filter="dbTable"></table>
                    </div>
                    <div class="db-pane-tips">
                        <i class="fa fa-info-circle"></i>
                        库名、账号、密码来自面板数据库记录；「所属站点」为空表示该库未与站点关联。删除会同时 DROP 库与账号，不可恢复。<br>
                        「备份」打开备份中心，可立即备份、下载、恢复、删除，以及上传 SQL 文件导入当前库。
                    </div>
                </div>

                {{-- Redis --}}
                <div class="layui-tab-item">
                    <div class="redis-head">
                        <div class="left">
                            运行状态：<span id="redisState" class="layui-badge layui-bg-gray">读取中…</span>
                            <span style="color:#c9cdd4;">|</span>
                            <span id="redisPortText">端口 —</span>
                            <a href="javascript:;" id="btnRedisInfo" class="redis-info-link" data-permission="cmspro.vhost.database.view">服务信息</a>
                        </div>
                        <div class="right">
                            <button type="button" class="layui-btn layui-btn-primary" id="btnRedisRefresh"><i class="fa fa-refresh"></i> 刷新</button>
                            <button type="button" class="layui-btn" data-redis-action="start" data-permission="cmspro.vhost.database.operate">启动</button>
                            <button type="button" class="layui-btn layui-btn-primary" data-redis-action="stop" data-permission="cmspro.vhost.database.operate">停止</button>
                            <button type="button" class="layui-btn layui-btn-primary" data-redis-action="restart" data-permission="cmspro.vhost.database.operate">重启</button>
                        </div>
                    </div>

                    <div class="redis-dbbar">
                        <div class="redis-dbtabs" id="redisDbTabs"></div>
                        <div class="redis-search">
                            <input type="text" id="redisKeyword" class="layui-input" placeholder="加 * 号可模糊搜索，如：*test*" autocomplete="off">
                            <button type="button" class="layui-btn layui-btn-primary" id="btnRedisSearch"><i class="fa fa-search"></i></button>
                            <button type="button" class="layui-btn layui-btn-primary" id="btnRedisReset">重置</button>
                            <button type="button" class="layui-btn layui-btn-danger" id="btnRedisBatchDel" data-permission="cmspro.vhost.database.operate">批量删除</button>
                        </div>
                    </div>

                    <div class="redis-table-wrap">
                        <table id="redisKeyTable" lay-filter="redisKeyTable"></table>
                        <div id="redisKeyEmpty" class="redis-key-empty" style="display:none;">
                            <div class="notice-box" style="margin:0;">
                                <b><i class="fa fa-exclamation-triangle"></i> 面板暂未开放 Redis 键浏览接口</b><br>
                                键列表、值预览、编辑与删除需要 CmsProPC 面板提供 <b>GET /host/v1/redis/keys</b>、<b>POST /host/v1/redis/key/delete</b>、<b>POST /host/v1/redis/key/update</b>。
                                运行状态、启停与「服务信息」仍可正常使用。
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery', 'element'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, element = layui.element, $ = layui.jquery;
    var API = '/admin/cmspro/vhost/api/databases';
    var ROOT = '/admin/cmspro/vhost/api/database-root';
    var REDIS = '/admin/cmspro/vhost/api/redis';
    var busy = false;
    var sitesLoaded = false;
    var sites = [];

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

    function copyText(text, btn) {
        text = String(text || '');
        if (!text) { return; }
        var done = function () {
            layer.msg('已复制', { icon: 1, time: 1200 });
            if (btn) {
                var $b = $(btn);
                $b.text('已复制').css('color', '#00b42a');
                setTimeout(function () { $b.text('复制').css('color', ''); }, 1200);
            }
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(done, function () {
                layer.msg('复制失败，请手动选中复制', { icon: 2 });
            });
        } else {
            var tmp = $('<textarea>').val(text).appendTo('body').select();
            document.execCommand('copy');
            tmp.remove();
            done();
        }
    }

    // ══ MySQL 表格 ══
    function renderTable() {
        table.render({
            elem: '#dbTable',
            url: API,
            method: 'get',
            page: true,
            limit: 20,
            limits: [20, 50, 100],
            request: { pageName: 'page', limitName: 'per_page' },
            parseData: function (res) {
                var data = (res && res.data) || {};
                return {
                    code: res ? res.code : 1,
                    msg: (res && res.message) || '',
                    count: data.total || 0,
                    data: data.items || []
                };
            },
            cols: [[
                { field: 'name', title: '库名', minWidth: 150, templet: function (d) {
                    return '<span style="font-family:Consolas,Monaco,monospace;">' + esc(d.name) + '</span>';
                } },
                { field: 'username', title: '账号', minWidth: 150, templet: function (d) {
                    return '<span style="font-family:Consolas,Monaco,monospace;">' + esc(d.username) + '</span>';
                } },
                { field: 'password', title: '密码', width: 100, templet: function () { return '<span style="color:#8a8f99;">••••••</span>'; } },
                { field: 'site_name', title: '所属站点', minWidth: 160, templet: function (d) {
                    return d.siteid > 0
                        ? esc(d.site_name || ('站点 #' + d.siteid))
                        : '<span style="color:#8a8f99;">未绑定站点</span>';
                } },
                { field: 'port', title: '端口', width: 76, align: 'center' },
                { field: 'addtime', title: '创建时间', width: 160 },
                { title: '操作', width: 268, align: 'center', fixed: 'right', templet: function () { return opsTpl; } }
            ]]
        });
    }

    var opsTpl = ''
        + '<a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="detail" data-permission="cmspro.vhost.database.view">查看</a>'
        + '<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="password" data-permission="cmspro.vhost.database.operate">改密</a>'
        + '<a class="layui-btn layui-btn-xs" lay-event="backup" data-permission="cmspro.vhost.database.operate">备份</a>'
        + '<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.vhost.database.operate">删除</a>';

    table.on('tool(dbTable)', function (obj) {
        var d = obj.data || {};
        if (obj.event === 'detail') { openDetail(d); }
        if (obj.event === 'password') { openReset(d); }
        if (obj.event === 'backup') { openBackups(d); }
        if (obj.event === 'del') { doDelete(d); }
    });

    function openDetail(d) {
        var env = '# DB\nDB_CONNECTION=mysql\nDB_HOST=' + esc(d.host || '127.0.0.1')
            + '\nDB_PORT=' + esc(d.port || 3306)
            + '\nDB_DATABASE=' + esc(d.name || '')
            + '\nDB_USERNAME=' + esc(d.username || '')
            + '\nDB_PASSWORD=' + esc(d.password || '');
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">库名</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(d.name) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">账号</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(d.username) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">密码</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(d.password) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">连接</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(d.host || '127.0.0.1') + ':' + esc(d.port || 3306) + '　字符集 ' + esc(d.charset || 'utf8mb4') + '</div></div></div>'
            + '<div class="layui-form-item layui-form-text"><label class="layui-form-label dlg-label">.env 片段</label><div class="layui-input-block dlg-block"><div class="env-box" id="envBox">' + env + '</div></div></div>'
            + '</div>'
            + '<div style="text-align:right;padding:0 22px 16px;">'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnCopyPass">复制密码</button>'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnCopyEnv">复制 .env</button>'
            + '</div>';

        layer.open({
            type: 1,
            title: '数据库连接信息',
            area: ['640px', '600px'],
            shadeClose: true,
            content: html,
            success: function (layero) {
                layero.find('#btnCopyPass').on('click', function () { copyText(d.password, this); });
                layero.find('#btnCopyEnv').on('click', function () {
                    copyText(layero.find('#envBox').text(), this);
                });
            }
        });
    }

    function openReset(d) {
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">库名</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(d.name) + '</div></div></div>'
            + '<div class="layui-form" lay-filter="resetForm">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">生成方式</label><div class="layui-input-block dlg-block">'
            + '<input type="radio" name="mode" value="generate" title="自动生成（16 位）" checked>'
            + '<input type="radio" name="mode" value="manual" title="手动输入">'
            + '</div></div>'
            + '<div class="layui-form-item" id="manualWrap" style="display:none;"><label class="layui-form-label dlg-label">新密码</label><div class="layui-input-block dlg-block">'
            + '<input type="text" class="layui-input" id="newPass" maxlength="64" placeholder="至少 8 位，建议字母数字混合" autocomplete="off">'
            + '</div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">同步站点</label><div class="layui-input-block dlg-block">'
            + '<input type="checkbox" name="sync_env" lay-skin="primary" title="同时写入站点 .env 的 DB_PASSWORD">'
            + '</div></div>'
            + '</div>'
            + '</div>';

        layer.open({
            type: 1,
            title: '重设数据库密码',
            area: ['560px', 'auto'],
            shadeClose: false,
            btn: ['确定重设', '取消'],
            content: html,
            success: function (layero) {
                form.render(null, 'resetForm');
                layero.find('input[name="mode"]').on('ifChecked', function () {
                    layero.find('#manualWrap').toggle($(this).val() === 'manual');
                });
            },
            yes: function (index, layero) {
                if (busy) { return; }
                var mode = layero.find('input[name="mode"]:checked').val();
                var manual = $.trim(layero.find('#newPass').val() || '');
                if (mode === 'manual' && manual.length < 8) {
                    layer.msg('手动密码至少 8 位', { icon: 2 });
                    return;
                }
                busy = true;
                $.ajax({
                    url: API + '/' + d.id + '/password',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        password: mode === 'manual' ? manual : '',
                        sync_env: layero.find('input[name="sync_env"]').prop('checked') ? 1 : 0
                    },
                    success: function (res) {
                        if (res && res.code === 0 && res.data && res.data.database) {
                            layer.close(index);
                            showNewPassword(d, res.data);
                            table.reload('dbTable');
                        } else {
                            layer.msg((res && res.message) || '重设失败', { icon: 2, time: 3000 });
                        }
                    },
                    error: function (xhr) {
                        var msg = (xhr.responseJSON && (xhr.responseJSON.message || xhr.responseJSON.errors))
                            ? (xhr.responseJSON.message || '参数校验失败')
                            : '重设失败';
                        layer.msg(msg, { icon: 2, time: 3000 });
                    },
                    complete: function () { busy = false; }
                });
            }
        });
    }

    function showNewPassword(d, payload) {
        var db = payload.database || {};
        var pass = String(db.password || '');
        var warns = [];
        if (payload.warning) { warns.push(esc(payload.warning)); }
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">库名</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(db.name || d.name) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">新密码</label><div class="layui-input-block dlg-block"><div class="pw-box" id="newPassBox">' + esc(pass) + '</div></div></div>'
            + '<div class="layui-form-item"><div class="layui-input-block dlg-block">'
            + '<span class="layui-badge ' + (payload.env_synced ? 'layui-bg-green' : 'layui-bg-gray') + '">' + (payload.env_synced ? '已同步站点 .env' : '未同步站点 .env') + '</span>'
            + '</div></div>'
            + (warns.length ? '<div class="dlg-tip dlg-block" style="color:#ff5722;">' + warns.join('<br>') + '</div>' : '')
            + '<div class="dlg-tip dlg-block">新密码只在此处显示一次，请立即复制并更新站点 .env。</div>'
            + '</div>';

        layer.open({
            type: 1,
            title: '密码已重设',
            area: ['600px', 'auto'],
            shadeClose: false,
            btn: ['复制密码', '关闭'],
            content: html,
            success: function (layero) {
                layero.find('.layui-layer-btn0').on('click', function () { copyText(pass, this); });
            }
        });
    }

    // ══ 备份管理 ══
    var bakDb = null;

    function fmtSize(n) {
        n = Number(n || 0);
        if (n < 1024) { return n + ' B'; }
        if (n < 1048576) { return (n / 1024).toFixed(1) + ' KB'; }
        if (n < 1073741824) { return (n / 1048576).toFixed(1) + ' MB'; }
        return (n / 1073741824).toFixed(2) + ' GB';
    }

    function bakRowsHtml(items) {
        if (!items.length) {
            return '<div class="bak-empty"><i class="fa fa-inbox"></i><br>暂无备份，点右上角「立即备份」生成第一个备份</div>';
        }
        var html = '<table class="bak-table"><thead><tr>'
            + '<th>备份文件</th><th style="width:90px;">大小</th><th style="width:152px;">备份时间</th>'
            + '<th style="width:66px;">状态</th><th style="width:168px;">操作</th></tr></thead><tbody>';
        items.forEach(function (it) {
            var exists = it.exists !== false;
            html += '<tr>'
                + '<td><span class="bak-name">' + esc(it.name) + '</span></td>'
                + '<td class="bak-size">' + fmtSize(it.size) + '</td>'
                + '<td class="bak-size">' + esc(it.addtime || it.mtime || '') + '</td>'
                + '<td>' + (exists ? '<span style="color:#00b42a;">正常</span>' : '<span style="color:#f53f3f;">已丢失</span>') + '</td>'
                + '<td class="bak-ops">'
                + (exists ? '<a href="javascript:;" data-bak="download" data-id="' + it.id + '">下载</a>' : '<a class="disabled">下载</a>')
                + (exists ? '<a href="javascript:;" data-bak="restore" data-id="' + it.id + '">恢复</a>' : '<a class="disabled">恢复</a>')
                + '<a href="javascript:;" class="danger" data-bak="delete" data-id="' + it.id + '">删除</a>'
                + '</td></tr>';
        });
        return html + '</tbody></table>';
    }

    function openBackups(d) {
        bakDb = d;
        var html = ''
            + '<div class="bak-head">'
            + '  <div class="title">' + esc(d.name) + '<small>共 <span id="bakCount">0</span> 个备份</small></div>'
            + '  <div class="ops">'
            + '    <label class="bak-auto"><input type="checkbox" id="bakAuto" checked> 恢复/导入前自动备份</label>'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="bakRefresh"><i class="fa fa-refresh"></i> 刷新</button>'
            + '    <button type="button" class="layui-btn layui-btn-primary" id="bakUploadBtn"><i class="fa fa-upload"></i> 导入 SQL</button>'
            + '    <button type="button" class="layui-btn" id="bakNow"><i class="fa fa-database"></i> 立即备份</button>'
            + '  </div>'
            + '</div>'
            + '<input type="file" id="bakFile" accept=".sql" style="display:none;">'
            + '<div class="bak-body"><div id="bakList"><div class="bak-empty">加载中…</div></div>'
            + '<div class="bak-tip">备份文件保存在面板备份目录。恢复与导入会覆盖当前库的表结构和数据，建议保留「恢复/导入前自动备份」。</div></div>';

        layer.open({
            type: 1,
            title: '数据库备份 · ' + esc(d.name),
            area: ['920px', '620px'],
            maxmin: true,
            shadeClose: false,
            content: html,
            success: function (layero) {
                layero.find('#bakRefresh').on('click', loadBakList);
                layero.find('#bakNow').on('click', doBackupNow);
                layero.find('#bakUploadBtn').on('click', function () { layero.find('#bakFile').trigger('click'); });
                layero.find('#bakFile').on('change', function () { doImportSql(this); });
                layero.find('#bakList').on('click', 'a[data-bak]', function () {
                    var act = $(this).data('bak');
                    var id = $(this).data('id');
                    if (act === 'download') { window.location.href = '/admin/cmspro/vhost/api/database-backups/' + id + '/download'; }
                    if (act === 'restore') { doRestoreBackup(id); }
                    if (act === 'delete') { doDeleteBackup(id); }
                });
                loadBakList();
            }
        });
    }

    function loadBakList() {
        if (!bakDb) { return; }
        $('#bakList').html('<div class="bak-empty">加载中…</div>');
        $.get(API + '/' + bakDb.id + '/backups', function (res) {
            if (!res || res.code !== 0) {
                $('#bakList').html('<div class="bak-empty" style="color:#f53f3f;">' + esc((res && res.message) || '读取备份列表失败') + '</div>');
                return;
            }
            var data = res.data || {};
            var items = Array.isArray(data.items) ? data.items : [];
            $('#bakCount').text(items.length);
            $('#bakList').html(bakRowsHtml(items));
        }).fail(function (xhr) {
            $('#bakList').html('<div class="bak-empty" style="color:#f53f3f;">' + esc((xhr.responseJSON && xhr.responseJSON.message) || '读取备份列表失败') + '</div>');
        });
    }

    function doBackupNow() {
        if (!bakDb || busy) { return; }
        busy = true;
        var idx = layer.msg('正在备份，请稍候…', { icon: 16, time: 0, shade: 0.1 });
        $.post(API + '/' + bakDb.id + '/backup', {}, function (res) {
            layer.close(idx);
            if (res && res.code === 0) {
                var name = res.data && res.data.backup ? res.data.backup.name : '';
                layer.msg('备份成功' + (name ? '：' + name : ''), { icon: 1, time: 2000 });
                loadBakList();
            } else {
                layer.msg((res && res.message) || '备份失败', { icon: 2, time: 4000 });
            }
        }).fail(function (xhr) {
            layer.close(idx);
            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '备份失败', { icon: 2, time: 4000 });
        }).always(function () { busy = false; });
    }

    function doRestoreBackup(id) {
        if (!bakDb || busy) { return; }
        var auto = $('#bakAuto').prop('checked');
        layer.confirm(
            '确定用这个备份恢复数据库「' + esc(bakDb.name) + '」？<br>恢复会覆盖当前库的表结构与数据，过程中请勿关闭面板。',
            { icon: 3, title: '恢复确认', btn: ['确定恢复', '取消'] },
            function (i) {
                layer.close(i);
                if (busy) { return; }
                busy = true;
                var load = layer.msg('正在恢复，请稍候…', { icon: 16, time: 0, shade: 0.1 });
                $.post('/admin/cmspro/vhost/api/database-backups/' + id + '/restore', {
                    databaseid: bakDb.id,
                    auto_backup: auto ? 1 : 0
                }, function (res) {
                    layer.close(load);
                    if (res && res.code === 0) {
                        layer.msg('数据库已恢复', { icon: 1, time: 2000 });
                        loadBakList();
                    } else {
                        layer.msg((res && res.message) || '恢复失败', { icon: 2, time: 5000 });
                    }
                }).fail(function (xhr) {
                    layer.close(load);
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '恢复失败', { icon: 2, time: 5000 });
                }).always(function () { busy = false; });
            }
        );
    }

    function doDeleteBackup(id) {
        layer.confirm('确定删除这个备份文件？删除后不可恢复。', { icon: 3, title: '删除备份', btn: ['确定删除', '取消'] }, function (i) {
            layer.close(i);
            $.post('/admin/cmspro/vhost/api/database-backups/' + id + '/delete', {}, function (res) {
                if (res && res.code === 0) {
                    layer.msg('备份已删除', { icon: 1, time: 1500 });
                    loadBakList();
                } else {
                    layer.msg((res && res.message) || '删除失败', { icon: 2, time: 3000 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '删除失败', { icon: 2, time: 3000 });
            });
        });
    }

    function doImportSql(input) {
        if (!bakDb || busy || !input.files || !input.files.length) { return; }
        var file = input.files[0];
        if (!/\.sql$/i.test(file.name)) {
            layer.msg('只允许导入 .sql 文件', { icon: 2 });
            input.value = '';
            return;
        }
        var auto = $('#bakAuto').prop('checked');
        layer.confirm(
            '确定把「' + esc(file.name) + '」导入数据库「' + esc(bakDb.name) + '」？<br>导入会覆盖同名表，文件较大时耗时较长。',
            { icon: 3, title: '导入确认', btn: ['确定导入', '取消'] },
            function (i) {
                layer.close(i);
                if (busy) { input.value = ''; return; }
                busy = true;
                var fd = new FormData();
                fd.append('sql', file);
                fd.append('auto_backup', auto ? '1' : '0');
                var load = layer.msg('正在导入，请稍候…', { icon: 16, time: 0, shade: 0.1 });
                $.ajax({
                    url: API + '/' + bakDb.id + '/import',
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    success: function (res) {
                        layer.close(load);
                        if (res && res.code === 0) {
                            layer.msg('SQL 已导入', { icon: 1, time: 2000 });
                            loadBakList();
                        } else {
                            layer.msg((res && res.message) || '导入失败', { icon: 2, time: 5000 });
                        }
                    },
                    error: function (xhr) {
                        layer.close(load);
                        layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '导入失败', { icon: 2, time: 5000 });
                    },
                    complete: function () { busy = false; input.value = ''; }
                });
            },
            function () { input.value = ''; }
        );
    }

    function doDelete(d) {
        layer.confirm(
            '确定删除数据库「' + esc(d.name) + '」？面板会同时 DROP 数据库与账号，数据不可恢复。',
            { icon: 3, title: '删除确认', btn: ['确定删除', '取消'] },
            function (index) {
                layer.close(index);
                if (busy) { return; }
                busy = true;
                $.post(API + '/' + d.id + '/delete', {}, function (res) {
                    if (res && res.code === 0) {
                        layer.msg('数据库已删除', { icon: 1, time: 1500 });
                        table.reload('dbTable');
                    } else {
                        layer.msg((res && res.message) || '删除失败', { icon: 2, time: 3000 });
                    }
                }).fail(function (xhr) {
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '删除失败', { icon: 2, time: 3000 });
                }).always(function () { busy = false; });
            }
        );
    }

    // ══ 创建数据库 ══
    function loadSites(cb) {
        if (sitesLoaded) { cb(); return; }
        $.get('/admin/cmspro/vhost/api/sites', { page: 1, per_page: 100 }, function (res) {
            sites = (res && res.code === 0 && Array.isArray(res.data)) ? res.data : [];
            sitesLoaded = true;
            cb();
        }).fail(function () { sites = []; cb(); });
    }

    function openCreate() {
        loadSites(function () {
            var opts = '<option value="0">不关联站点</option>';
            $.each(sites, function (_, s) {
                var id = s.id || s.siteid || s.bt_site_id || 0;
                if (id > 0) {
                    opts += '<option value="' + id + '">' + esc(s.name || s.domain || ('站点 #' + id)) + '</option>';
                }
            });

            var html = ''
                + '<div style="padding:18px 22px 0;">'
                + '<div class="layui-form" lay-filter="createForm">'
                + '<div class="layui-form-item"><label class="layui-form-label dlg-label">库名</label><div class="layui-input-block dlg-block">'
                + '<input type="text" class="layui-input" id="cName" maxlength="64" placeholder="留空自动生成 vhost_xxxxxx，仅字母数字下划线" autocomplete="off">'
                + '</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label dlg-label">账号</label><div class="layui-input-block dlg-block">'
                + '<input type="text" class="layui-input" id="cUser" maxlength="64" placeholder="留空与库名一致" autocomplete="off">'
                + '</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label dlg-label">密码</label><div class="layui-input-block dlg-block">'
                + '<input type="text" class="layui-input" id="cPass" maxlength="64" placeholder="留空自动生成 16 位随机密码，至少 8 位" autocomplete="off">'
                + '</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label dlg-label">所属站点</label><div class="layui-input-block dlg-block">'
                + '<select id="cSite" lay-filter="cSite">' + opts + '</select>'
                + '</div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label dlg-label">备注</label><div class="layui-input-block dlg-block">'
                + '<input type="text" class="layui-input" id="cPs" maxlength="120" placeholder="可选，便于在面板里识别用途" autocomplete="off">'
                + '</div></div>'
                + '</div>'
                + '<div class="dlg-tip dlg-block">库名创建前会自动查重，冲突时换随机名重试；关联站点后面板会建立「站点 → 数据库」绑定。</div>'
                + '</div>';

            layer.open({
                type: 1,
                title: '创建数据库',
                area: ['580px', 'auto'],
                shadeClose: false,
                btn: ['创建', '取消'],
                content: html,
                success: function (layero) {
                    form.render('select', 'createForm');
                },
                yes: function (index, layero) {
                    if (busy) { return; }
                    var name = $.trim(layero.find('#cName').val() || '');
                    var user = $.trim(layero.find('#cUser').val() || '');
                    var pass = $.trim(layero.find('#cPass').val() || '');
                    if (pass !== '' && pass.length < 8) {
                        layer.msg('密码至少 8 位，或留空由系统生成', { icon: 2 });
                        return;
                    }
                    busy = true;
                    $.post(API, {
                        name: name, user: user, password: pass,
                        siteid: layero.find('#cSite').val() || 0,
                        ps: $.trim(layero.find('#cPs').val() || '')
                    }, function (res) {
                        if (res && res.code === 0 && res.data && res.data.database) {
                            layer.close(index);
                            showCreated(res.data.database);
                            table.reload('dbTable');
                        } else {
                            layer.msg((res && res.message) || '创建失败', { icon: 2, time: 3500 });
                        }
                    }).fail(function (xhr) {
                        var msg = (xhr.responseJSON && (xhr.responseJSON.message || '参数校验失败')) || '创建失败';
                        layer.msg(msg, { icon: 2, time: 3500 });
                    }).always(function () { busy = false; });
                }
            });
        });
    }

    function showCreated(db) {
        var pass = String(db.password || '');
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">库名</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(db.name) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">账号</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(db.username) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">密码</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(pass) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">连接</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(db.host || '127.0.0.1') + ':' + esc(db.port || 3306) + '</div></div></div>'
            + '<div class="dlg-tip dlg-block">密码只在创建成功时显示一次，请立即复制并写入站点 .env。</div>'
            + '</div>';
        layer.open({
            type: 1,
            title: '数据库已创建',
            area: ['580px', 'auto'],
            shadeClose: false,
            btn: ['复制密码', '关闭'],
            content: html,
            success: function (layero) {
                layero.find('.layui-layer-btn0').on('click', function () { copyText(pass, this); });
            }
        });
    }

    // ══ ROOT 账号 ══
    function openRoot() {
        $.get(ROOT, function (res) {
            var data = (res && res.code === 0) ? (res.data || {}) : {};
            if (!data.available) {
                var html = ''
                    + '<div style="padding:20px 22px;">'
                    + '<div class="notice-box"><b>当前面板未开放 root 账号接口</b><br>'
                    + esc(data.message || '面板未返回 root 账号信息')
                    + '<div style="margin-top:8px;">CMSPRO 侧已就绪，需要 CmsProPC 面板补充以下 host API：</div>'
                    + '<ul>'
                    + '<li><b>GET /host/v1/database/root</b>：返回 <code>{user, host, port, password}</code></li>'
                    + '<li><b>POST /host/v1/database/root</b>：<code>{password, sync_env}</code> 改 root 密码并同步 .env 与面板配置</li>'
                    + '</ul></div>'
                    + '</div>';
                layer.open({ type: 1, title: 'ROOT 账号', area: ['560px', 'auto'], shadeClose: true, content: html });
                return;
            }
            showRootDialog(data.account || {});
        }).fail(function (xhr) {
            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '读取 root 账号失败', { icon: 2, time: 3000 });
        });
    }

    function showRootDialog(acc) {
        var pass = String(acc.password || '');
        var masked = pass ? '••••••••••••' : '（空密码）';
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="dlg-section-title"><i class="fa fa-user-circle-o"></i>账号信息</div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">账号</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(acc.user || 'root') + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">主机</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(acc.host || '127.0.0.1') + ':' + esc(acc.port || 3306) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">密码</label><div class="layui-input-block dlg-block">'
            + '<div class="pw-box" id="rootPassBox" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">'
            + '<span id="rootPassText" data-real="' + esc(pass) + '" data-masked="1">' + esc(masked) + '</span>'
            + '<a class="layui-btn layui-btn-xs layui-btn-primary" id="btnToggleRootPass">显示</a>'
            + '<a class="layui-btn layui-btn-xs layui-btn-primary" id="btnCopyRootPass">复制</a>'
            + '</div></div></div>'
            + '<div class="dlg-divider"></div>'
            + '<div class="dlg-section-title"><i class="fa fa-lock"></i>重设 root 密码</div>'
            + '<div class="layui-form" lay-filter="rootForm">'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">生成方式</label><div class="layui-input-block dlg-block">'
            + '<input type="radio" name="rmode" value="generate" title="自动生成（16 位）" checked>'
            + '<input type="radio" name="rmode" value="manual" title="手动输入">'
            + '</div></div>'
            + '<div class="layui-form-item" id="rootManualWrap" style="display:none;"><label class="layui-form-label dlg-label">新密码</label><div class="layui-input-block dlg-block">'
            + '<input type="text" class="layui-input" id="rootNewPass" maxlength="64" placeholder="至少 8 位" autocomplete="off">'
            + '</div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label dlg-label">同步站点</label><div class="layui-input-block dlg-block">'
            + '<input type="checkbox" name="root_sync_env" lay-skin="primary" title="同时写入站点 .env 的 DB_PASSWORD" checked>'
            + '</div></div>'
            + '</div>'
            + '<div class="dlg-tip dlg-block">重设会同步到面板配置与网站 .env，所有使用 root 的连接会立即失效，请确认后再操作。</div>'
            + '</div>'
            + '<div style="text-align:right;padding:6px 22px 16px;">'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="btnResetRoot" data-permission="cmspro.vhost.database.operate">确认重设</button>'
            + '</div>';

        layer.open({
            type: 1,
            title: 'ROOT 账号',
            area: ['600px', 'auto'],
            shadeClose: true,
            content: html,
            success: function (layero) {
                form.render(null, 'rootForm');
                hidePermButtons();
                layero.find('input[name="rmode"]').on('ifChecked', function () {
                    layero.find('#rootManualWrap').toggle($(this).val() === 'manual');
                });
                layero.find('#btnToggleRootPass').on('click', function () {
                    var $t = layero.find('#rootPassText');
                    var maskedOn = $t.data('masked') === 1;
                    if (!pass) { return; }
                    $t.data('masked', maskedOn ? 0 : 1).text(maskedOn ? pass : '••••••••••••');
                    $(this).text(maskedOn ? '隐藏' : '显示');
                });
                layero.find('#btnCopyRootPass').on('click', function () { copyText(pass, this); });
                layero.find('#btnResetRoot').on('click', function () {
                    if (busy) { return; }
                    var mode = layero.find('input[name="rmode"]:checked').val();
                    var manual = $.trim(layero.find('#rootNewPass').val() || '');
                    if (mode === 'manual' && manual.length < 8) {
                        layer.msg('手动密码至少 8 位', { icon: 2 });
                        return;
                    }
                    var run = function () {
                        busy = true;
                        $.post(ROOT + '/password', {
                            mode: mode,
                            password: mode === 'manual' ? manual : '',
                            sync_env: layero.find('input[name="root_sync_env"]').prop('checked') ? 1 : 0
                        }, function (res) {
                            if (res && res.code === 0 && res.data) {
                                var np = String(res.data.password || '');
                                layer.closeAll('page');
                                layer.open({
                                    type: 1,
                                    title: 'root 密码已重设',
                                    area: ['580px', 'auto'],
                                    shadeClose: false,
                                    btn: ['复制密码', '关闭'],
                                    content: '<div style="padding:18px 22px 0;">'
                                        + '<div class="layui-form-item"><label class="layui-form-label dlg-label">新密码</label><div class="layui-input-block dlg-block"><div class="pw-box">' + esc(np) + '</div></div></div>'
                                        + '<div class="layui-form-item"><div class="layui-input-block dlg-block"><span class="layui-badge ' + (res.data.env_synced ? 'layui-bg-green' : 'layui-bg-gray') + '">' + (res.data.env_synced ? '已同步站点 .env' : '未同步站点 .env') + '</span></div></div>'
                                        + (res.data.warning ? '<div class="dlg-tip dlg-block" style="color:#ff5722;">' + esc(res.data.warning) + '</div>' : '')
                                        + '<div class="dlg-tip dlg-block">新密码只显示一次，请立即复制并更新相关配置。</div>'
                                        + '</div>',
                                    success: function (l2) { l2.find('.layui-layer-btn0').on('click', function () { copyText(np, this); }); }
                                });
                            } else {
                                layer.msg((res && res.message) || '重设失败', { icon: 2, time: 3500 });
                            }
                        }).fail(function (xhr) {
                            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '重设失败', { icon: 2, time: 3500 });
                        }).always(function () { busy = false; });
                    };
                    layer.confirm('重设 root 密码会让所有使用 root 的连接立即失效，确定继续？', { icon: 3, title: '操作确认' }, function (i) { layer.close(i); run(); });
                });
            }
        });
    }

    // ══ 搜索 / 刷新 ══
    $('#btnSearch').on('click', function () {
        table.reload('dbTable', { where: { keyword: $('#keyword').val() }, page: { curr: 1 } });
    });
    $('#keyword').on('keydown', function (e) { if (e.keyCode === 13) { $('#btnSearch').trigger('click'); } });
    $('#btnReset').on('click', function () {
        $('#keyword').val('');
        table.reload('dbTable', { where: { keyword: '' }, page: { curr: 1 } });
    });
    $('#btnRefresh').on('click', function () { table.reload('dbTable'); });
    $('#btnCreateDb').on('click', openCreate);
    $('#btnRoot').on('click', openRoot);

    // ══ Redis：状态 + DB 键浏览 ══
    var redisDb = 0;
    var redisInfoCache = null;
    var redisTableInited = false;

    function fmtTtl(ttl) {
        var n = Number(ttl);
        if (ttl === -1 || n === -1) { return { text: '永久', cls: 'perm' }; }
        if (ttl === -2 || n === -2) { return { text: '不存在', cls: 'perm' }; }
        if (!isFinite(n) || n < 0) { return { text: '—', cls: 'perm' }; }
        if (n < 60) { return { text: n + ' 秒', cls: '' }; }
        var d = Math.floor(n / 86400), h = Math.floor(n % 86400 / 3600), m = Math.floor(n % 3600 / 60);
        var parts = [];
        if (d) { parts.push(d + ' 天'); }
        if (h) { parts.push(h + ' 小时'); }
        if (m && d === 0) { parts.push(m + ' 分'); }
        return { text: parts.join(' ') || (n + ' 秒'), cls: '' };
    }

    function renderDbTabs(info) {
        var counts = {};
        var rows = (info && (info.databases || info.keyspace)) || [];
        $.each(rows, function (_, r) {
            var db = r.db !== undefined ? r.db : (r.name ? String(r.name).replace(/^db/, '') : '');
            if (db !== '') { counts[db] = r.keys !== undefined ? r.keys : (r.count || 0); }
        });
        var html = '';
        for (var i = 0; i < 16; i++) {
            html += '<span class="redis-dbtab' + (i === redisDb ? ' active' : '') + '" data-db="' + i + '">DB' + i
                + (counts[i] !== undefined ? '<span class="cnt">' + counts[i] + '</span>' : '') + '</span>';
        }
        $('#redisDbTabs').html(html);
    }

    function renderKeyTable() {
        table.render({
            elem: '#redisKeyTable',
            url: REDIS + '/keys',
            method: 'get',
            page: true,
            limit: 20,
            limits: [20, 50, 100],
            request: { pageName: 'page', limitName: 'per_page' },
            where: { db: redisDb, keyword: $('#redisKeyword').val() || '' },
            parseData: function (res) {
                var data = (res && res.data) || {};
                if (res && res.code !== 0) {
                    $('#redisKeyTable').hide();
                    $('#redisKeyEmpty').show();
                    $('#redisKeyEmpty').find('.notice-box b').text('键列表读取失败');
                    return { code: 1, msg: res.message || '读取失败', count: 0, data: [] };
                }
                $('#redisKeyTable').show();
                $('#redisKeyEmpty').hide();
                return { code: 0, msg: '', count: data.total || 0, data: data.items || [] };
            },
            cols: [[
                { type: 'checkbox', width: 42 },
                { field: 'key', title: '键', minWidth: 260, templet: function (d) {
                    return '<span class="key-cell" lay-event="view" title="' + esc(d.key) + '">' + esc(d.key) + '</span>';
                } },
                { field: 'value', title: '值', minWidth: 300, templet: function (d) {
                    return '<span class="val-cell" title="' + esc(d.value || '') + '">' + esc(d.value || '') + '</span>';
                } },
                { field: 'type', title: '数据类型', width: 110, templet: function (d) {
                    return '<span class="key-type">' + esc(d.type || '—') + '</span>';
                } },
                { field: 'length', title: '数据长度', width: 100, align: 'right' },
                { field: 'ttl', title: '有效期', width: 130, templet: function (d) {
                    var t = fmtTtl(d.ttl);
                    return '<span class="ttl-cell ' + t.cls + '" title="剩余 ' + esc(d.ttl) + ' 秒">' + esc(t.text) + '</span>';
                } },
                { title: '操作', width: 150, align: 'center', fixed: 'right', templet: function () {
                    return '<span class="key-ops">'
                        + '<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="edit" data-permission="cmspro.vhost.database.operate">编辑</a>'
                        + '<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.vhost.database.operate">删除</a>'
                        + '</span>';
                } }
            ]]
        });
    }

    table.on('tool(redisKeyTable)', function (obj) {
        var d = obj.data || {};
        if (obj.event === 'view') { openKeyView(d); }
        if (obj.event === 'edit') { openKeyEdit(d); }
        if (obj.event === 'del') { deleteKey(d); }
    });

    function openKeyView(d) {
        layer.open({
            type: 1,
            title: '键值详情 · ' + d.key,
            area: ['680px', '520px'],
            shadeClose: true,
            content: '<div style="padding:16px 20px;">'
                + '<div class="dlg-tip" style="margin-bottom:8px;">类型：<span class="key-type">' + esc(d.type || '—') + '</span>'
                + '　长度：' + esc(d.length ?? '—') + '　有效期：' + esc(fmtTtl(d.ttl).text) + '</div>'
                + '<div class="env-box" style="max-height:380px;overflow:auto;">' + esc(d.value || '') + '</div>'
                + '</div>'
        });
    }

    function openKeyEdit(d) {
        if (d.type && d.type !== 'string') {
            layer.msg('仅支持 string 类型键在线编辑，hash/list/set/zset 请通过面板控制台操作', { icon: 2, time: 3500 });
            return;
        }
        layer.open({
            type: 1,
            title: '编辑键值 · ' + d.key,
            area: ['680px', '520px'],
            shadeClose: false,
            btn: ['保存', '取消'],
            content: '<div style="padding:16px 20px;">'
                + '<textarea id="keyEditValue" class="layui-textarea" style="height:340px;font-family:Consolas,Monaco,monospace;font-size:12px;">' + esc(d.value || '') + '</textarea>'
                + '<div class="dlg-tip" style="margin-top:8px;">保存后立即覆盖该键的值；TTL 与类型不变。</div>'
                + '</div>',
            yes: function (index) {
                if (busy) { return; }
                var value = $('#keyEditValue').val();
                busy = true;
                $.post(REDIS + '/key/update', { db: redisDb, key: d.key, value: value }, function (res) {
                    if (res && res.code === 0) {
                        layer.close(index);
                        layer.msg('已保存', { icon: 1, time: 1200 });
                        table.reload('redisKeyTable');
                    } else {
                        layer.msg((res && res.message) || '保存失败', { icon: 2, time: 3500 });
                    }
                }).fail(function (xhr) {
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '保存失败', { icon: 2, time: 3500 });
                }).always(function () { busy = false; });
            }
        });
    }

    function deleteKey(d) {
        layer.confirm('确定删除键「' + d.key + '」？该操作不可恢复。', { icon: 3, title: '删除确认' }, function (index) {
            layer.close(index);
            if (busy) { return; }
            busy = true;
            $.post(REDIS + '/key/delete', { db: redisDb, key: d.key }, function (res) {
                if (res && res.code === 0) {
                    layer.msg('已删除', { icon: 1, time: 1200 });
                    table.reload('redisKeyTable');
                } else {
                    layer.msg((res && res.message) || '删除失败', { icon: 2, time: 3500 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '删除失败', { icon: 2, time: 3500 });
            }).always(function () { busy = false; });
        });
    }

    $('#redisDbTabs').on('click', '.redis-dbtab', function () {
        redisDb = parseInt($(this).data('db'), 10) || 0;
        $('#redisDbTabs .redis-dbtab').removeClass('active');
        $(this).addClass('active');
        table.reload('redisKeyTable', { where: { db: redisDb, keyword: $('#redisKeyword').val() || '' }, page: { curr: 1 } });
    });

    $('#btnRedisSearch').on('click', function () {
        table.reload('redisKeyTable', { where: { db: redisDb, keyword: $('#redisKeyword').val() || '' }, page: { curr: 1 } });
    });
    $('#redisKeyword').on('keydown', function (e) { if (e.keyCode === 13) { $('#btnRedisSearch').trigger('click'); } });
    $('#btnRedisReset').on('click', function () {
        $('#redisKeyword').val('');
        table.reload('redisKeyTable', { where: { db: redisDb, keyword: '' }, page: { curr: 1 } });
    });
    $('#btnRedisBatchDel').on('click', function () {
        var checked = table.checkStatus('redisKeyTable').data || [];
        if (!checked.length) { layer.msg('请先勾选要删除的键', { icon: 2 }); return; }
        layer.confirm('确定删除选中的 ' + checked.length + ' 个键？不可恢复。', { icon: 3, title: '批量删除' }, function (index) {
            layer.close(index);
            if (busy) { return; }
            busy = true;
            var done = 0, fail = 0;
            var next = function () {
                if (done + fail >= checked.length) {
                    busy = false;
                    layer.msg(fail ? ('完成，' + fail + ' 个失败') : '已删除 ' + done + ' 个键', { icon: fail ? 2 : 1, time: 2000 });
                    table.reload('redisKeyTable');
                    return;
                }
                var d = checked[done + fail];
                $.post(REDIS + '/key/delete', { db: redisDb, key: d.key }, function (res) {
                    if (res && res.code === 0) { done++; } else { fail++; }
                    next();
                }).fail(function () { fail++; next(); });
            };
            next();
        });
    });

    function openRedisInfo() {
        var render = function (info) {
            var rows = [
                { lb: 'fa-cube', label: 'Redis 版本', vl: info.version || info.redis_version || '—' },
                { lb: 'fa-clock-o', label: '运行时长', vl: info.uptime_human || info.uptime || '—' },
                { lb: 'fa-users', label: '客户端连接', vl: info.clients !== undefined ? info.clients : info.connected_clients },
                { lb: 'fa-tachometer', label: '内存占用', vl: info.memory || info.used_memory_human || '—', ft: info.maxmemory_human ? ('上限 ' + info.maxmemory_human) : '' },
                { lb: 'fa-key', label: '键总数', vl: info.keys !== undefined ? info.keys : info.total_keys },
                { lb: 'fa-bullseye', label: '命中率', vl: info.hit_rate || '—' },
                { lb: 'fa-bolt', label: '每秒命令', vl: info.ops !== undefined ? info.ops : info.ops_per_sec },
                { lb: 'fa-save', label: '持久化', vl: info.persistence || '—' }
            ];
            var html = '<div style="padding:18px 20px;"><div class="redis-stats" style="padding:0;grid-template-columns:repeat(4,1fr);">'
                + $.map(rows, function (s) {
                    return '<div class="redis-stat"><div class="lb"><i class="fa ' + s.lb + '"></i>' + esc(s.label) + '</div>'
                        + '<div class="vl" style="font-size:18px;">' + esc(s.vl) + '</div>'
                        + (s.ft ? '<div class="ft">' + esc(s.ft) + '</div>' : '') + '</div>';
                }).join('') + '</div></div>';
            layer.open({ type: 1, title: 'Redis 服务信息', area: ['820px', 'auto'], shadeClose: true, content: html });
        };
        if (redisInfoCache) { render(redisInfoCache); return; }
        $.get(REDIS + '/info', function (res) {
            var data = (res && res.code === 0) ? (res.data || {}) : {};
            if (data.available && data.info) { redisInfoCache = data.info; render(data.info); }
            else {
                layer.open({
                    type: 1, title: 'Redis 服务信息', area: ['560px', 'auto'], shadeClose: true,
                    content: '<div style="padding:20px;"><div class="notice-box" style="margin:0;">'
                        + '<b>面板暂未开放 Redis 信息接口</b><br>' + esc(data.message || '请确认 Redis 已运行且面板版本支持 redis/info。')
                        + '</div></div>'
                });
            }
        }).fail(function () { layer.msg('读取 Redis 信息失败', { icon: 2 }); });
    }
    $('#btnRedisInfo').on('click', openRedisInfo);

    function loadRedis(showMsg) {
        $.get(REDIS, function (res) {
            var running = null;
            if (res && res.code === 0 && res.data) { running = res.data.running; }
            var $s = $('#redisState');
            if (running === true) {
                $s.attr('class', 'layui-badge layui-bg-green').text('运行中');
            } else if (running === false) {
                $s.attr('class', 'layui-badge layui-bg-gray').text('已停止');
            } else {
                $s.attr('class', 'layui-badge layui-bg-orange').text('未知（面板未返回）');
            }
            if (showMsg && !showMsg.silent) { layer.msg('状态已刷新', { icon: 1, time: 1200 }); }
        }).fail(function () {
            $('#redisState').attr('class', 'layui-badge layui-bg-orange').text('未知');
        });

        $.get(REDIS + '/info', function (res) {
            var data = (res && res.code === 0) ? (res.data || {}) : {};
            if (data.available && data.info) {
                redisInfoCache = data.info;
                $('#redisPortText').text(data.info.port ? ('端口 ' + data.info.port) : '端口 —');
                renderDbTabs(data.info);
            } else {
                $('#redisPortText').text('端口 —');
                renderDbTabs(null);
            }
        }).fail(function () { renderDbTabs(null); });
    }

    element.on('tab(dbTabs)', function () {
        if ($(this).attr('lay-id') === 'redis') {
            loadRedis({ silent: true });
            if (!redisTableInited) {
                redisTableInited = true;
                renderKeyTable();
            } else {
                table.reload('redisKeyTable');
            }
        }
    });

    $('#btnRedisRefresh').on('click', function () { loadRedis({ silent: false }); });

    $('[data-redis-action]').on('click', function () {
        var action = $(this).data('redis-action');
        var label = { start: '启动', stop: '停止', restart: '重启' }[action] || '';
        var run = function (index) {
            if (index) { layer.close(index); }
            if (busy) { return; }
            busy = true;
            $.post(REDIS + '/' + action, {}, function (res) {
                if (res && res.code === 0) {
                    layer.msg('Redis 已' + label, { icon: 1, time: 1500 });
                    setTimeout(function () { loadRedis({ silent: true }); }, 300);
                } else {
                    layer.msg((res && res.message) || (label + '失败'), { icon: 2, time: 3500 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || (label + '失败'), { icon: 2, time: 3500 });
            }).always(function () { busy = false; });
        };
        if (action === 'stop') {
            layer.confirm('停止 Redis 会导致站点缓存与队列不可用，确定继续？', { icon: 3, title: '操作确认' }, function (i) { run(i); });
        } else {
            run();
        }
    });

    renderTable();
    loadRedis({ silent: true });
    hidePermButtons();
});
</script>
</body>
</html>
