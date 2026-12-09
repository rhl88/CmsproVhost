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
        .redis-subtabs .layui-tab-title li { font-size: 13px; padding: 0 14px; min-width: auto; }
        .redis-subtabs .layui-tab-title { border-bottom-color: var(--db-line); }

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
                        库名、账号、密码来自面板数据库记录；「所属站点」为空表示该库未与站点关联。删除会同时 DROP 库与账号，不可恢复。
                    </div>
                </div>

                {{-- Redis --}}
                <div class="layui-tab-item">
                    <div class="redis-head">
                        <div class="left">
                            运行状态：<span id="redisState" class="layui-badge layui-bg-gray">读取中…</span>
                            <span style="color:#c9cdd4;">|</span>
                            <span id="redisPortText">端口 —</span>
                        </div>
                        <div class="right">
                            <button type="button" class="layui-btn layui-btn-primary" id="btnRedisRefresh"><i class="fa fa-refresh"></i> 刷新</button>
                            <button type="button" class="layui-btn" data-redis-action="start" data-permission="cmspro.vhost.database.operate">启动</button>
                            <button type="button" class="layui-btn layui-btn-primary" data-redis-action="stop" data-permission="cmspro.vhost.database.operate">停止</button>
                            <button type="button" class="layui-btn layui-btn-primary" data-redis-action="restart" data-permission="cmspro.vhost.database.operate">重启</button>
                        </div>
                    </div>

                    <div id="redisInfoArea" style="display:none;">
                        <div class="layui-tab layui-tab-brief redis-subtabs" lay-filter="redisSubTabs" style="margin:4px 18px 0;">
                            <ul class="layui-tab-title">
                                <li class="layui-this" lay-id="overview">服务信息</li>
                                <li lay-id="keyspace">键空间</li>
                            </ul>
                            <div class="layui-tab-content" style="padding:16px 0 0;">
                                <div class="layui-tab-item layui-show">
                                    <div id="redisStats" class="redis-stats" style="padding:0;"></div>
                                    <div id="redisSubStats" class="redis-sub" style="padding:12px 0 0;"></div>
                                </div>
                                <div class="layui-tab-item">
                                    <div id="redisKeyspaceWrap" class="redis-keyspace" style="padding:0 0 18px;">
                                        <table id="redisDbTable" lay-filter="redisDbTable"></table>
                                    </div>
                                    <div id="redisKeyspaceEmpty" class="db-pane-tips" style="padding:0;display:none;">
                                        <i class="fa fa-info-circle"></i> 面板未返回键空间数据（未设置 database 或有权限限制）。
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="redisEmpty" class="redis-empty">
                        <div class="notice-box" style="margin:0 0 14px;">
                            <b><i class="fa fa-exclamation-triangle"></i> 面板暂未开放 Redis 信息接口</b><br>
                            Redis 的版本、内存、连接数、键空间等指标需要面板 host API 提供 <b>GET /host/v1/redis/info</b> 才能读取。
                            运行状态与启停仍可正常使用；端口与密码请在 CmsProPC 控制台「设置 / 凭据」中查看。
                        </div>
                        <div class="db-pane-tips" style="padding:0;">
                            <i class="fa fa-wrench"></i>
                            CMSPRO 侧已按以下字段渲染，面板返回即可直接展示：版本、端口、运行时长、客户端连接数、内存占用与上限、键总数、命中率、每秒命令、持久化状态、各 db 键数量。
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
    var redisSubActive = 'overview';
    var redisRows = [];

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
        if (obj.event === 'backup') { doBackup(d); }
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

    function doBackup(d) {
        if (busy) { return; }
        busy = true;
        $.post(API + '/' + d.id + '/backup', {}, function (res) {
            if (res && res.code === 0) {
                layer.msg('备份成功', { icon: 1, time: 1500 });
            } else {
                layer.msg((res && res.message) || '备份失败', { icon: 2, time: 3000 });
            }
        }).fail(function (xhr) {
            layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '备份失败', { icon: 2, time: 3000 });
        }).always(function () { busy = false; });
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

    // ══ Redis ══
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
            if (showMsg && !showMsg.silent) {
                layer.msg('状态已刷新', { icon: 1, time: 1200 });
            }
        }).fail(function () {
            $('#redisState').attr('class', 'layui-badge layui-bg-orange').text('未知');
        });

        $.get(REDIS + '/info', function (res) {
            var data = (res && res.code === 0) ? (res.data || {}) : {};
            if (!data.available || !data.info) {
                $('#redisInfoArea').hide();
                $('#redisEmpty').show();
                $('#redisPortText').text('端口 —');
                return;
            }
            $('#redisEmpty').hide();
            $('#redisInfoArea').show();
            renderRedisInfo(data.info);
            if (showMsg && !showMsg.silent) { layer.msg('Redis 信息已刷新', { icon: 1, time: 1200 }); }
        }).fail(function () {
            $('#redisInfoArea').hide();
            $('#redisEmpty').show();
        });
    }

    function num(v, suffix) {
        if (v === undefined || v === null || v === '') { return '—'; }
        return esc(v) + (suffix || '');
    }

    function renderRedisInfo(info) {
        var version = info.version || info.redis_version || '—';
        var uptime = info.uptime_human || info.uptime || '—';
        var clients = info.clients !== undefined ? info.clients : info.connected_clients;
        var mem = info.memory || info.used_memory_human || '—';
        var maxMem = info.maxmemory_human || '';
        var keys = info.keys !== undefined ? info.keys : info.total_keys;
        var hit = info.hit_rate || '—';
        var ops = info.ops !== undefined ? info.ops : info.ops_per_sec;
        var persistence = info.persistence || '—';
        var port = info.port || '—';

        if (port !== '—') { $('#redisPortText').text('端口 ' + port); }

        var primary = [
            { lb: 'fa-cube', label: 'Redis 版本', vl: num(version), ft: esc(info.mode || '') },
            { lb: 'fa-clock-o', label: '运行时长', vl: num(uptime), ft: '自上次启动起' },
            { lb: 'fa-users', label: '客户端连接', vl: num(clients), ft: '当前 connected_clients' },
            { lb: 'fa-tachometer', label: '内存占用', vl: num(mem), ft: maxMem ? ('上限 ' + esc(maxMem)) : '未设置 maxmemory' }
        ];
        var secondary = [
            { lb: 'fa-key', label: '键总数', vl: num(keys) },
            { lb: 'fa-bullseye', label: '命中率', vl: num(hit), ft: (function () {
                if (info.keyspace_hits !== undefined) {
                    return '命中 ' + esc(info.keyspace_hits) + ' / 未命中 ' + esc(info.keyspace_misses);
                }
                return 'keyspace_hits / misses';
            })() },
            { lb: 'fa-bolt', label: '每秒命令', vl: num(ops) },
            { lb: 'fa-save', label: '持久化', vl: num(persistence) }
        ];

        $('#redisStats').show().html($.map(primary, function (s) {
            return '<div class="redis-stat"><div class="lb"><i class="fa ' + s.lb + '"></i>' + esc(s.label) + '</div>'
                + '<div class="vl">' + s.vl + '</div>'
                + '<div class="ft">' + (s.ft || '&nbsp;') + '</div></div>';
        }).join(''));

        $('#redisSubStats').show().html(
            '<div class="redis-stats" style="padding:0;grid-template-columns:repeat(4,1fr);">'
            + $.map(secondary, function (s) {
                return '<div class="redis-stat"><div class="lb"><i class="fa ' + s.lb + '"></i>' + esc(s.label) + '</div>'
                    + '<div class="vl" style="font-size:18px;">' + s.vl + '</div>'
                    + '<div class="ft">' + (s.ft || '&nbsp;') + '</div></div>';
            }).join('')
            + '</div>'
        );

        var rows = info.databases || info.keyspace || [];
        redisRows = Array.isArray(rows) ? rows : [];
        if (redisSubActive === 'keyspace') { renderKeyspace(); }
    }

    /** 键空间表格按需渲染：所在 tab 隐藏时容器宽度为 0，等切过来再渲染 */
    function renderKeyspace() {
        if (!redisRows.length) {
            $('#redisDbTable').hide();
            $('#redisKeyspaceEmpty').show();
            return;
        }
        $('#redisDbTable').show();
        $('#redisKeyspaceEmpty').hide();
        table.render({
            elem: '#redisDbTable',
            data: $.map(redisRows, function (r) {
                return {
                    db: (r.db !== undefined) ? ('db' + r.db) : (r.name || '—'),
                    keys: r.keys !== undefined ? r.keys : (r.count || 0),
                    expires: r.expires !== undefined ? r.expires : (r.ttl || 0)
                };
            }),
            page: false,
            limit: 100,
            cols: [[
                { field: 'db', title: '数据库', width: 200, templet: function (d) { return '<span style="font-family:Consolas,Monaco,monospace;">' + esc(d.db) + '</span>'; } },
                { field: 'keys', title: '键数量', width: 200 },
                { field: 'expires', title: '含过期时间的键' }
            ]]
        });
    }

    element.on('tab(redisSubTabs)', function () {
        redisSubActive = $(this).attr('lay-id') || 'overview';
        if (redisSubActive === 'keyspace') { renderKeyspace(); }
    });

    element.on('tab(dbTabs)', function () {
        if ($(this).attr('lay-id') === 'redis') { loadRedis({ silent: true }); }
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
