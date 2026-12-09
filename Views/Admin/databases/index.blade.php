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
        .layui-table-cell { height: auto; line-height: 24px; }
        .db-pane-tips { font-size: 12px; color: #8a8f99; line-height: 1.8; margin-top: 6px; }
        .redis-card { border: 1px solid #e6e6e6; border-radius: 3px; padding: 16px 18px; background: #fafafa; max-width: 720px; }
        .redis-row { display: flex; align-items: center; gap: 12px; font-size: 13px; color: #4e5969; margin-bottom: 14px; }
        .redis-row b { color: #1f2329; }
        .redis-actions .layui-btn { margin-right: 8px; }
        .pw-box { font-family: Consolas, Monaco, monospace; font-size: 13px; color: #1f2329; background: #fafafa; border: 1px solid #e6e6e6; border-radius: 3px; padding: 8px 10px; word-break: break-all; }
        .env-box { font-family: Consolas, Monaco, monospace; font-size: 12px; line-height: 1.8; color: #4e5969; background: #fafafa; border: 1px solid #e6e6e6; border-radius: 3px; padding: 10px 12px; white-space: pre-wrap; word-break: break-all; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="dbTabs">
                <ul class="layui-tab-title">
                    <li class="layui-this" lay-id="mysql">MySQL</li>
                    <li lay-id="redis">Redis</li>
                </ul>
                <div class="layui-tab-content" style="padding:14px 0 0;">

                    {{-- MySQL --}}
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" id="searchForm" lay-filter="searchForm">
                            <div class="layui-inline">
                                <div class="layui-input-inline" style="width:220px;">
                                    <input type="text" name="keyword" id="keyword" placeholder="库名或账号关键字" class="layui-input" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-inline">
                                <button type="submit" class="layui-btn layui-btn-sm layui-btn-normal" lay-submit lay-filter="searchBtn">查询</button>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnReset">重置</button>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnRefresh">
                                    <i class="fa fa-refresh"></i> 刷新
                                </button>
                            </div>
                        </form>
                        <table id="dbTable" lay-filter="dbTable"></table>
                        <div class="db-pane-tips">
                            库名、账号、密码来自面板数据库记录；「所属站点」为空表示该库未与站点关联。删除会同时 DROP 库与账号，不可恢复。
                        </div>
                    </div>

                    {{-- Redis --}}
                    <div class="layui-tab-item">
                        <div class="redis-card">
                            <div class="redis-row">
                                运行状态：<span id="redisState" class="layui-badge layui-bg-gray">读取中…</span>
                                <a class="layui-btn layui-btn-xs layui-btn-primary" id="btnRedisRefresh">
                                    <i class="fa fa-refresh"></i> 刷新
                                </a>
                            </div>
                            <div class="redis-actions">
                                <button type="button" class="layui-btn layui-btn-sm" data-redis-action="start" data-permission="cmspro.vhost.database.operate">启动</button>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" data-redis-action="stop" data-permission="cmspro.vhost.database.operate">停止</button>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" data-redis-action="restart" data-permission="cmspro.vhost.database.operate">重启</button>
                            </div>
                            <div class="db-pane-tips">
                                Redis 的端口与密码（requirepass）由面板安装时生成，查看与重设请到 CmsProPC 控制面板「设置 / 凭据」中操作；此处只提供服务启停与状态查询。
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
    var REDIS = '/admin/cmspro/vhost/api/redis';
    var busy = false;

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

    // ── MySQL 表格 ──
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
                { field: 'name', title: '库名', minWidth: 140 },
                { field: 'username', title: '账号', minWidth: 150 },
                { field: 'password', title: '密码', width: 110, templet: function () { return '<span style="color:#8a8f99;">••••••</span>'; } },
                { field: 'site_name', title: '所属站点', minWidth: 170, templet: function (d) {
                    return d.siteid > 0
                        ? esc(d.site_name || ('站点 #' + d.siteid))
                        : '<span style="color:#8a8f99;">未绑定站点</span>';
                } },
                { field: 'port', title: '端口', width: 80, align: 'center' },
                { field: 'addtime', title: '创建时间', width: 165 },
                { title: '操作', width: 240, align: 'center', fixed: 'right', templet: function () { return opsTpl; } }
            ]]
        });
    }

    var opsTpl = ''
        + '<a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="detail" data-permission="cmspro.vhost.database.view">查看</a>'
        + '<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="password" data-permission="cmspro.vhost.database.operate">重设密码</a>'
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
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">库名</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(d.name) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">账号</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(d.username) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">密码</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(d.password) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">连接</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(d.host || '127.0.0.1') + ':' + esc(d.port || 3306) + '　字符集 ' + esc(d.charset || 'utf8mb4') + '</div></div></div>'
            + '<div class="layui-form-item layui-form-text"><label class="layui-form-label" style="width:76px;">.env 片段</label><div class="layui-input-block" style="margin-left:106px;"><div class="env-box" id="envBox">' + env + '</div></div></div>'
            + '</div>'
            + '<div style="text-align:right;padding:0 22px 16px;">'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnCopyPass">复制密码</button>'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnCopyEnv">复制 .env</button>'
            + '</div>';

        var idx = layer.open({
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
        return idx;
    }

    function openReset(d) {
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">库名</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(d.name) + '</div></div></div>'
            + '<div class="layui-form" lay-filter="resetForm">'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">生成方式</label><div class="layui-input-block" style="margin-left:106px;">'
            + '<input type="radio" name="mode" value="generate" title="自动生成（16 位）" checked>'
            + '<input type="radio" name="mode" value="manual" title="手动输入">'
            + '</div></div>'
            + '<div class="layui-form-item" id="manualWrap" style="display:none;"><label class="layui-form-label" style="width:76px;">新密码</label><div class="layui-input-block" style="margin-left:106px;">'
            + '<input type="text" class="layui-input" id="newPass" maxlength="64" placeholder="至少 8 位，建议字母数字混合" autocomplete="off">'
            + '</div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">同步站点</label><div class="layui-input-block" style="margin-left:106px;">'
            + '<input type="checkbox" name="sync_env" lay-skin="primary" title="同时写入站点 .env 的 DB_PASSWORD">'
            + '</div></div>'
            + '</div>'
            + '</div>';

        var idx = layer.open({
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
        return idx;
    }

    function showNewPassword(d, payload) {
        var db = payload.database || {};
        var pass = String(db.password || '');
        var warns = [];
        if (payload.warning) { warns.push(esc(payload.warning)); }
        var html = ''
            + '<div style="padding:18px 22px 0;">'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">库名</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box">' + esc(db.name || d.name) + '</div></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label" style="width:76px;">新密码</label><div class="layui-input-block" style="margin-left:106px;"><div class="pw-box" id="newPassBox">' + esc(pass) + '</div></div></div>'
            + '<div class="layui-form-item"><div class="layui-input-block" style="margin-left:106px;">'
            + '<span class="layui-badge ' + (payload.env_synced ? 'layui-bg-green' : 'layui-bg-gray') + '">' + (payload.env_synced ? '已同步站点 .env' : '未同步站点 .env') + '</span>'
            + '</div></div>'
            + (warns.length ? '<div class="db-pane-tips" style="margin-left:106px;color:#ff5722;">' + warns.join('<br>') + '</div>' : '')
            + '<div class="db-pane-tips" style="margin-left:106px;">新密码只在此处显示一次，请立即复制并更新站点 .env。</div>'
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

    // ── 搜索 ──
    form.on('submit(searchBtn)', function () {
        table.reload('dbTable', { where: { keyword: $('#keyword').val() }, page: { curr: 1 } });
        return false;
    });

    $('#btnReset').on('click', function () {
        $('#keyword').val('');
        table.reload('dbTable', { where: { keyword: '' }, page: { curr: 1 } });
    });

    $('#btnRefresh').on('click', function () { table.reload('dbTable'); });

    // ── Redis ──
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
            if (showMsg) {
                layer.msg('状态已刷新', { icon: 1, time: 1200 });
            }
        }).fail(function () {
            $('#redisState').attr('class', 'layui-badge layui-bg-orange').text('未知');
        });
    }

    element.on('tab(dbTabs)', function () {
        if ($(this).attr('lay-id') === 'redis') { loadRedis(false); }
    });

    $('#btnRedisRefresh').on('click', function () { loadRedis(true); });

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
                    loadRedis(false);
                } else {
                    layer.msg((res && res.message) || (label + '失败'), { icon: 2, time: 3000 });
                }
            }).fail(function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || (label + '失败'), { icon: 2, time: 3000 });
            }).always(function () { busy = false; });
        };
        if (action === 'stop') {
            layer.confirm('停止 Redis 会导致站点缓存与队列不可用，确定继续？', { icon: 3, title: '操作确认' }, function (i) { run(i); });
        } else {
            run();
        }
    });

    renderTable();
    loadRedis(false);
    hidePermButtons();
});
</script>
</body>
</html>
