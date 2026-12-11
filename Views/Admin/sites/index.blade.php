<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>站点管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        .layui-table-cell { height: auto; line-height: 24px; }
        /* 字段说明由名称右侧提示图标承载，不铺灰字（U60/U62） */
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .site-form-body { padding: 18px 22px 0; }
        .site-form-body .layui-form-label { width: 84px; white-space: nowrap; }
        .site-form-body .layui-input-block { margin-left: 114px; }
        .site-form-foot { text-align: right; padding: 4px 22px 18px; }
        .del-dialog { padding: 20px 22px 6px; }
        .del-warn { display: flex; gap: 10px; align-items: flex-start; font-size: 15px; color: #333; line-height: 1.7; }
        .del-warn > .fa { color: #ff9800; font-size: 22px; margin-top: 3px; }
        .del-domain { color: #ff5722; font-weight: 600; word-break: break-all; }
        .del-opts { display: flex; flex-wrap: wrap; gap: 14px 30px; padding: 16px 0 2px 34px; }
        .del-opt { display: inline-flex; align-items: center; gap: 7px; font-size: 14px; color: #333; cursor: pointer; }
        .del-opt input { width: 15px; height: 15px; cursor: pointer; }
        .del-opt.disabled { color: #a9aeb8; cursor: not-allowed; }
        .del-opt.disabled input { cursor: not-allowed; }
        .del-note { margin-top: 14px; background: #fff7f6; border: 1px solid #fde2dc; color: #d9534f; border-radius: 6px; padding: 10px 12px; font-size: 13px; line-height: 1.7; }
        .del-foot { text-align: right; padding: 16px 0 12px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            {{-- 搜索区：控件直接平铺，无字段标签（U55） --}}
            <form class="layui-form" id="searchForm" lay-filter="searchForm">
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width:220px;">
                        <input type="text" name="keyword" id="keyword" placeholder="域名关键字" class="layui-input" autocomplete="off">
                    </div>
                </div>
                <div class="layui-inline">
                    <button type="submit" class="layui-btn layui-btn-sm layui-btn-normal" lay-submit lay-filter="searchBtn">查询</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnReset">重置</button>
                </div>
                <div class="layui-inline" style="float:right;margin-right:0;">
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"
                            data-permission="cmspro.vhost.site.operate">
                        <i class="fa fa-plus"></i> 添加站点
                    </button>
                </div>
            </form>
        </div>
    </div>
    <div class="layui-card" style="margin-top:10px;">
        <div class="layui-card-body">
            <table id="siteTable" lay-filter="siteTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="toolbarTpl">
@verbatim
<div class="layui-btn-container">
    <button class="layui-btn layui-btn-sm layui-btn-primary" lay-event="refresh">
        <i class="fa fa-refresh"></i> 刷新
    </button>
</div>
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1 || d.status === true){ }}
<span class="layui-badge layui-bg-green">运行中</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">已停止</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="opsTpl">
@verbatim
{{# if(d.is_main || d.protected){ }}
<div>
    <span class="layui-badge layui-bg-blue">系统主站</span>
    <a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="edit" data-permission="cmspro.vhost.site.operate">管理</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="files" data-permission="cmspro.vhost.site.view">文件</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="visit">访问</a>
</div>
{{# } else { }}
<div>
    <a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="edit" data-permission="cmspro.vhost.site.operate">管理</a>
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="files" data-permission="cmspro.vhost.site.view">文件</a>
    <a class="layui-btn layui-btn-xs" lay-event="start" data-permission="cmspro.vhost.site.operate">启动</a>
    <a class="layui-btn layui-btn-xs" lay-event="stop" data-permission="cmspro.vhost.site.operate">停止</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.vhost.site.operate">删除</a>
</div>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;
    var API = '/admin/cmspro/vhost/api/sites';
    var busy = false;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });

    function reloadTable() {
        table.reload('siteTable', {
            where: { keyword: $('#keyword').val() },
            page: { curr: 1 }
        });
    }

    // 前端权限只做体验优化，后端每个接口仍单独校验（U34）
    function hidePermButtons() {
        $('[data-permission]').each(function () {
            var code = $(this).data('permission');
            if (typeof window.hasPermission === 'function' && !window.hasPermission(code)) $(this).hide();
        });
    }

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    // 面板元信息按需加载一次：站点根目录 + 已装 PHP 版本；失败降级为手动填写
    var META = null;
    function loadMeta(cb) {
        if (META) { cb(META); return; }
        $.get(API + '/meta', function (res) {
            META = (res && res.code === 0 && res.data) ? res.data
                : { php_versions: [], sites_path: '', preferred_php: '', os: 'windows' };
            cb(META);
        }).fail(function () {
            META = { php_versions: [], sites_path: '', preferred_php: '', os: 'windows' };
            cb(META);
        });
    }

    function versionOptions(meta, selected) {
        return (meta.php_versions || []).map(function (v) {
            var val = String(v.version || '');
            return '<option value="' + esc(val) + '"' + (val === String(selected) ? ' selected' : '') + '>'
                + esc(v.name || ('PHP ' + val)) + '</option>';
        }).join('');
    }

    function buildForm(meta) {
        var php = meta.preferred_php || '';
        // 面板系统决定站点目录写法：Windows 用盘符，Linux 用 / 开头
        var isLinux = meta.os === 'linux';
        var pathPlaceholder = isLinux ? '如 /www/example.com' : '如 D:/www/example.com';
        var pathTips = isLinux
            ? '以 / 开头的绝对路径，如 /www/example.com；填域名后自动拼接，可手动修改'
            : '面板站点根目录下的绝对路径，需含盘符；填域名后自动拼接，可手动修改';
        var html = '<form class="layui-form" id="siteForm" lay-filter="siteForm">'
            + '<div class="site-form-body">';

        html += '<div class="layui-form-item">'
            + '<label class="layui-form-label">域名<i class="layui-icon layui-icon-tips field-tips" data-tips="站点主域名，不含协议与路径，如 example.com；附加域名在站点管理页维护"></i></label><div class="layui-input-block">'
            + '<input type="text" id="f_domain" name="domain" class="layui-input" lay-verify="required" placeholder="如 example.com" autocomplete="off" maxlength="255">'
            + '</div></div>';

        html += '<div class="layui-form-item">'
            + '<label class="layui-form-label">站点目录<i class="layui-icon layui-icon-tips field-tips" data-tips="' + pathTips + '"></i></label>'
            + '<div class="layui-input-block">'
            + '<input type="text" id="f_path" name="path" class="layui-input" lay-verify="required" placeholder="' + pathPlaceholder + '" autocomplete="off" maxlength="255">'
            + '</div></div>';

        html += '<div class="layui-form-item">'
            + '<label class="layui-form-label">PHP版本<i class="layui-icon layui-icon-tips field-tips" data-tips="面板已安装的两位版本编码，如 83 表示 PHP 8.3"></i></label>'
            + '<div class="layui-input-block">'
            + '<input type="text" id="f_php" name="php_version" class="layui-input" list="f_php_list" placeholder="两位编码，如 83" autocomplete="off" maxlength="2" value="' + esc(php) + '">'
            + '<datalist id="f_php_list">' + versionOptions(meta, php) + '</datalist>'
            + '</div></div>';

        html += '<div class="layui-form-item">'
            + '<label class="layui-form-label">备注<i class="layui-icon layui-icon-tips field-tips" data-tips="可选，便于识别站点用途"></i></label>'
            + '<div class="layui-input-block"><input type="text" name="ps" class="layui-input" maxlength="255" placeholder="可选" autocomplete="off"></div>'
            + '</div>';

        html += '</div><div class="site-form-foot">'
            + '<button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="fCancel">取消</button>'
            + '<button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="siteSave">保存</button>'
            + '</div></form>';

        return html;
    }

    function openAddForm() {
        loadMeta(function (meta) {
            layer.open({
                type: 1,
                title: '添加站点',
                area: ['540px', 'auto'],
                shadeClose: false,
                content: buildForm(meta),
                success: function () {
                    form.render(null, 'siteForm');

                    $('#fCancel').on('click', function () { layer.closeAll(); });

                    // 应用设置里的「网站路径」优先；未配置时回落到面板返回的站点根目录
                    var root = String(meta.site_root || meta.sites_path || '').replace(/[\\\/]+$/, '');
                    if (root) {
                        var sep = root.indexOf('\\') >= 0 ? '\\' : '/';
                        $('#f_domain').on('blur', function () {
                            var domain = $.trim($(this).val());
                            if (domain && !$.trim($('#f_path').val())) {
                                $('#f_path').val(root + sep + domain);
                            }
                        });
                    }
                }
            });
        });
    }

    // 编辑进入独立站点管理页（左右导航：基本信息 / 域名 / 伪静态 / SSL）
    function openManage(row) {
        layer.open({
            type: 2,
            title: '站点管理 · ' + (row.name || row.id),
            area: ['92%', '86%'],
            maxmin: true,
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: '/admin/cmspro/vhost/sites/manage?id=' + row.id
        });
    }

    // 打开站点文件失败的阻塞提示：消息较长（含开启路径说明），用弹窗而非 3 秒消失的 msg
    function showFilesError(res) {
        var msg = String((res && res.message) ? res.message : '无法打开站点文件');
        var actionUrl = String((res && res.data && res.data.action_url) ? res.data.action_url : '');
        var actionText = String((res && res.data && res.data.action_text) ? res.data.action_text : '前往处理');

        if (!actionUrl) {
            layer.open({
                type: 1,
                title: '无法打开站点文件',
                area: ['560px', 'auto'],
                shadeClose: true,
                content: '<div style="padding:18px 22px;font-size:13px;line-height:1.9;word-break:break-word;">' + esc(msg) + '</div>',
                btn: ['知道了'],
                yes: function (index) { layer.close(index); }
            });
            return;
        }

        layer.open({
            type: 1,
            title: '无法打开站点文件',
            area: ['560px', 'auto'],
            shadeClose: true,
            content: '<div style="padding:18px 22px;font-size:13px;line-height:1.9;word-break:break-word;">' + esc(msg) + '</div>',
            btn: ['知道了', actionText],
            yes: function (index) { layer.close(index); },
            btn2: function (index) {
                layer.close(index);
                layer.open({
                    type: 2,
                    title: actionText,
                    area: ['92%', '86%'],
                    shade: [0.5, '#000'],
                    shadeClose: 0,
                    closeBtn: 1,
                    content: actionUrl
                });
            }
        });
    }

    // 打开站点文件：后端先校验「文件管理器」是否安装/启用、跨目录是否开启，
    // 再把站点目录作为初始路径传给文件浏览页（根内相对路径，根外绝对路径）
    function openFiles(row) {
        if (busy) { return; }
        busy = true;
        var loadIdx = layer.load();
        $.get(API + '/' + row.id + '/files', function (res) {
            layer.close(loadIdx);
            busy = false;
            if (res.code !== 0 || !res.data || !res.data.url) {
                showFilesError(res);
                return;
            }
            layer.open({
                type: 2,
                title: '站点文件 · ' + (row.name || row.id),
                area: ['92%', '86%'],
                shade: [0.5, '#000'],
                shadeClose: 0,
                closeBtn: 1,
                content: res.data.url
            });
        }).fail(function (xhr) {
            layer.close(loadIdx);
            busy = false;
            if (xhr.status === 401) { return; }
            var msg = '无法打开站点文件';
            try {
                var body = JSON.parse(xhr.responseText) || {};
                msg = body.message || msg;
            } catch (e) {}
            showFilesError({ message: msg });
        });
    }

    table.render({
        elem: '#siteTable',
        url: API,
        method: 'GET',
        skin: false,
        request: { pageName: 'page', limitName: 'per_page' },
        page: { layout: ['prev', 'page', 'next', 'count', 'limit', 'skip'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
        parseData: function (res) {
            if (res.code !== 0) {
                layer.msg(res.message || '站点列表读取失败', { icon: 2 });
                return { code: 1, msg: res.message || '读取失败', count: 0, data: [] };
            }
            return { code: 0, msg: '', count: res.count, data: res.data };
        },
        cols: [[
            { field: 'id', title: 'ID', width: 80 },
            { field: 'name', title: '域名' },
            { field: 'path', title: '站点目录', width: 260 },
            { field: 'php_version', title: 'PHP', width: 90 },
            { field: 'status', title: '状态', width: 100, templet: '#statusTpl' },
            { field: 'run_path', title: '运行目录', width: 120 },
            { title: '操作', width: 300, fixed: 'right', templet: '#opsTpl' }
        ]],
        done: function () {
            hidePermButtons();
        }
    });

    // 名称右侧提示图标：悬停显示字段用途，移开即关闭（U62）
    $(document).on('mouseenter', '.field-tips', function () {
        layer.tips($(this).attr('data-tips'), this, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    $('#btnAdd').on('click', function () { openAddForm(); });

    form.on('submit(searchBtn)', function () { reloadTable(); return false; });
    $('#btnReset').on('click', function () { $('#keyword').val(''); reloadTable(); });

    function operate(id, domain, action, label, options) {
        if (busy) { return; }
        busy = true;
        var loadIdx = layer.load();
        var payload = Object.assign({ domain: domain }, options || {});
        $.ajax({
            url: API + '/' + id + '/' + action, type: 'POST', dataType: 'json',
            contentType: 'application/json', data: JSON.stringify(payload),
            success: function (res) {
                layer.close(loadIdx);
                layer.msg(res.message || (label + (res.code === 0 ? '成功' : '失败')), { icon: res.code === 0 ? 1 : 2 });
                if (res.code === 0) { reloadTable(); }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                if (xhr.status === 401) { return; }
                var msg = '请求失败';
                try {
                    var body = JSON.parse(xhr.responseText) || {};
                    msg = body.message || msg;
                } catch (e) {}
                layer.msg(msg, { icon: 2, time: 2500 });
            },
            complete: function () { busy = false; }
        });
    }

    // 添加站点提交（编辑走独立管理页，不在弹窗内）
    form.on('submit(siteSave)', function (data) {
        if (busy) { return false; }

        var field = data.field;
        var payload = {
            domain: $.trim(field.domain || ''),
            path: $.trim(field.path || ''),
            php_version: $.trim(field.php_version || ''),
            ps: $.trim(field.ps || '')
        };

        busy = true;
        var loadIdx = layer.load();
        $.ajax({
            url: API, type: 'POST', dataType: 'json',
            contentType: 'application/json', data: JSON.stringify(payload),
            success: function (res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.closeAll();
                    layer.msg(res.message || '保存成功', { icon: 1 });
                    reloadTable();
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 2500 });
                }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                if (xhr.status === 401) { return; }
                var msg = '请求失败';
                try {
                    var body = JSON.parse(xhr.responseText) || {};
                    msg = body.message || (body.errors ? Object.values(body.errors)[0][0] : msg);
                } catch (e) {}
                layer.msg(msg, { icon: 2, time: 2500 });
            },
            complete: function () { busy = false; }
        });

        return false;
    });

    table.on('toolbar(siteTable)', function (obj) {
        if (obj.event === 'refresh') { reloadTable(); }
    });

    table.on('tool(siteTable)', function (obj) {
        var data = obj.data;
        // 系统主站（面板自带站点，id=0）：可管理 / 看文件 / 访问，但删除与启停由面板拦截
        var isMain = data.is_main || data.protected;
        if (isMain && (obj.event === 'del' || obj.event === 'start' || obj.event === 'stop')) {
            layer.msg('这是 CmsPro 系统主站（控制面板与后台所在站点），不能删除或停用', { icon: 0, time: 2500 });
            return;
        }
        if (obj.event === 'visit') {
            var url = data.url || ('http://' + (data.name || ''));
            window.open(url, '_blank', 'noopener');
            return;
        }
        if (obj.event === 'edit') {
            openManage(data);
            return;
        }
        if (obj.event === 'files') {
            openFiles(data);
            return;
        }
        if (obj.event === 'start' || obj.event === 'stop') {
            operate(data.id, data.name, obj.event, obj.event === 'start' ? '启动' : '停止');
            return;
        }
        if (obj.event === 'del') {
            openDeleteDialog(data);
        }
    });

    // 删除站点：勾选是否同时删除网站目录、关联数据库（默认均不勾，仅删站点配置）
    function openDeleteDialog(data) {
        // 列表接口给的是精简摘要 db；detail 接口给的是完整 database，两者都兼容
        var db = data.database || data.db || null;
        var dbName = db && db.db_name ? db.db_name : '';
        var html = '<div class="del-dialog">'
            + '<div class="del-warn"><i class="fa fa-exclamation-circle"></i>'
            + '<div>是否要删除站点 <span class="del-domain">[' + esc(data.name || data.id) + ']</span>，关联的数据库、站点目录！</div></div>'
            + '<div class="del-opts">'
            + '<label class="del-opt"><input type="checkbox" id="delDir"> 站点目录</label>'
            + (dbName
                ? '<label class="del-opt"><input type="checkbox" id="delDb"> 数据库（' + esc(dbName) + '）及账号</label>'
                : '<label class="del-opt disabled"><input type="checkbox" id="delDb" disabled> 数据库（未关联）</label>')
            + '</div>'
            + '<div class="del-note">删除后站点配置、域名绑定与伪静态将一并移除；勾选的网站目录、数据库及账号不可恢复。面板数据库回收站未开启时，请谨慎操作。</div>'
            + '<div class="del-foot">'
            + '<button type="button" class="layui-btn layui-btn-danger layui-btn-sm" id="delNext">下一步</button>'
            + '<button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="delCancel">取消</button>'
            + '</div>'
            + '</div>';

        // 按钮自绘、事件显式绑定，不再用 layer 的 btn 数组：
        // btn 的下标与 yes / btn2 回调曾配错，出现过「点取消反而执行删除」。
        // 现在「取消」只关窗，「下一步」才走勾选与最终确认，文案和行为一一对应。
        // 视觉左右顺序由 DOM 顺序决定：下一步在左、取消在右（取消固定在右侧）。
        layer.open({
            type: 1,
            title: '删除站点 - [' + (data.name || data.id) + ']',
            area: ['540px', 'auto'],
            shadeClose: false,
            btn: false,
            content: html,
            success: function (layero, index) {
                layero.find('#delCancel').on('click', function () {
                    layer.close(index);
                });

                layero.find('#delNext').on('click', function () {
                    var deleteDir = layero.find('#delDir').is(':checked');
                    var dropDatabase = layero.find('#delDb').is(':checked');
                    var parts = [];
                    if (deleteDir) { parts.push('网站目录'); }
                    if (dropDatabase) { parts.push('数据库及账号'); }
                    var confirmText = parts.length
                        ? '确认删除站点「' + (data.name || data.id) + '」及其：' + parts.join('、') + '？此操作不可恢复。'
                        : '确认仅删除站点配置（保留网站目录与数据库）？';
                    layer.confirm(confirmText, { icon: 3, title: '最终确认', btn: ['确定删除', '放弃'] }, function (confirmIndex) {
                        layer.close(confirmIndex);
                        layer.close(index);
                        operate(data.id, data.name, 'delete', '删除', {
                            delete_dir: deleteDir,
                            drop_database: dropDatabase
                        });
                    });
                });
            }
        });
    }

    // 添加站点按钮不在表格内，需在页面初始化时单独按权限隐藏
    hidePermButtons();
});
</script>
</body>
</html>
