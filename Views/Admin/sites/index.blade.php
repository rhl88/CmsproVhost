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
<div>
    <a class="layui-btn layui-btn-xs" lay-event="start" data-permission="cmspro.vhost.site.operate">启动</a>
    <a class="layui-btn layui-btn-xs" lay-event="stop" data-permission="cmspro.vhost.site.operate">停止</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="cmspro.vhost.site.operate">删除</a>
</div>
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
            { title: '操作', width: 170, fixed: 'right', templet: '#opsTpl' }
        ]],
        done: function () {
            $('[data-permission]').each(function () {
                var code = $(this).data('permission');
                if (typeof window.hasPermission === 'function' && !window.hasPermission(code)) $(this).hide();
            });
        }
    });

    form.on('submit(searchBtn)', function () { reloadTable(); return false; });
    $('#btnReset').on('click', function () { $('#keyword').val(''); reloadTable(); });

    function operate(id, domain, action, label) {
        if (busy) { return; }
        busy = true;
        var loadIdx = layer.load();
        $.ajax({
            url: API + '/' + id + '/' + action, type: 'POST', dataType: 'json',
            contentType: 'application/json', data: JSON.stringify({ domain: domain }),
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

    table.on('toolbar(siteTable)', function (obj) {
        if (obj.event === 'refresh') { reloadTable(); }
    });

    table.on('tool(siteTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'start' || obj.event === 'stop') {
            operate(data.id, data.name, obj.event, obj.event === 'start' ? '启动' : '停止');
            return;
        }
        if (obj.event === 'del') {
            layer.confirm('确认删除站点「' + (data.name || data.id) + '」？该操作不可恢复。', { icon: 3 }, function (index) {
                layer.close(index);
                operate(data.id, data.name, 'delete', '删除');
            });
        }
    });
});
</script>
</body>
</html>
