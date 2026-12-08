<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        /* 正文留出底部固定保存栏高度，避免最后一项被遮挡（U57） */
        .settings-wrap { padding-bottom: 70px; }
        /* 表单标签不换行（U9），仅声明 nowrap，不覆盖 Layui 默认 width/margin-left */
        .layui-form-label { white-space: nowrap; }
        .layui-tab-content { min-height: 320px; padding: 22px 12px 12px; }
        .layui-tab-title li i { margin-right: 5px; }
        /* 字段说明由名称右侧提示图标承载，不铺灰字（U60/U62） */
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        /* 底部固定保存栏（U57） */
        .bottom-bar {
            position: fixed; bottom: 0; left: 0; right: 0; height: 52px;
            background: #fff; border-top: 1px solid #e6e6e6; z-index: 999;
            display: flex; align-items: center; justify-content: flex-end; gap: 10px;
            padding: 0 20px;
        }
        .bottom-bar .bar-tip { color: #5f5f5f; font-size: 12px; }
        @media (prefers-reduced-motion: reduce) {
            * { animation-duration: .01ms !important; transition-duration: .01ms !important; }
        }
    </style>
</head>
<body>
<div class="pear-container settings-wrap">
  <div class="layui-row">
    <div class="layui-col-md12">
    <div class="layui-card">
        <div class="layui-card-header">
            <i class="fa fa-cog"></i> 应用设置
            <span class="layui-badge layui-bg-blue" style="margin-left:8px;">CmsProPC 驱动</span>
        </div>
        <div class="layui-card-body">
            {{-- 单一 form 包裹全部 Tab：底栏保存对所有分页生效 --}}
            <form class="layui-form" id="settingForm" lay-filter="settingForm">
                <div class="layui-tab layui-tab-brief" lay-filter="settingTab">
                    <ul class="layui-tab-title">
                        <li class="layui-this"><i class="fa fa-plug"></i>连接设置</li>
                        <li><i class="fa fa-sliders"></i>调用设置</li>
                    </ul>
                    <div class="layui-tab-content">
                        <div class="layui-tab-item layui-show">
                            <div class="layui-form-item">
                                <label class="layui-form-label">接口地址<i class="layui-icon layui-icon-tips field-tips" data-tips="本节点 CmsProPC 控制面板地址，需包含协议与端口，默认 http://127.0.0.1:9502；对外转发接口固定把请求转发到该地址，不接受外部指定"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" name="default_api_url" class="layui-input" placeholder="请输入接口地址" autocomplete="off" maxlength="255">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">对外接口<i class="layui-icon layui-icon-tips field-tips" data-tips="在 CmsproSaas 新增或编辑面板节点时填入此地址；接口密钥填控制面板的 API 密钥，本应用不另设密钥、原样透传"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" class="layui-input" value="{{ url('/api/cmspro/vhost') }}" readonly onclick="this.select()">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">接口密钥<i class="layui-icon layui-icon-tips field-tips" data-tips="CmsProPC 控制面板「设置」中复制的 API 密钥；仅本应用「站点管理」调用接口时使用；对外转发接口用 Saas 传来的密钥，与该项无关"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" name="api_key" class="layui-input" placeholder="请输入接口密钥" autocomplete="off" maxlength="500">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">超时秒数<i class="layui-icon layui-icon-tips field-tips" data-tips="单次 API 请求最长等待秒数，范围 1-300；站点安装等慢操作可适当调大"></i></label>
                                <div class="layui-input-inline" style="width:180px;">
                                    <input type="number" name="timeout" class="layui-input" placeholder="请输入超时秒数" min="1" max="300" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">重试次数<i class="layui-icon layui-icon-tips field-tips" data-tips="请求失败后的额外尝试次数，范围 0-5；0 表示不重试"></i></label>
                                <div class="layui-input-inline" style="width:180px;">
                                    <input type="number" name="retry" class="layui-input" placeholder="请输入重试次数" min="0" max="5" autocomplete="off">
                                </div>
                            </div>
                        </div>
                        <div class="layui-tab-item">
                            <div class="layui-form-item">
                                <label class="layui-form-label">默认版本<i class="layui-icon layui-icon-tips field-tips" data-tips="新建站点默认使用的 PHP 两位版本编码，如 82 表示 PHP 8.2；需与面板已安装版本一致"></i></label>
                                <div class="layui-input-inline" style="width:180px;">
                                    <input type="text" name="preferred_php" class="layui-input" placeholder="请输入默认版本" maxlength="2" autocomplete="off">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">网站路径<i class="layui-icon layui-icon-tips field-tips" data-tips="仅用于「站点管理」新增站点时自动填充站点目录：Linux 填 /www 生成 /www/xxx.com，Windows 填 E:\wwwroot 生成 E:\wwwroot\xxx.com；留空则用面板返回的站点根目录"></i></label>
                                <div class="layui-input-block">
                                    <input type="text" name="site_root" class="layui-input" placeholder="如 /www 或 E:\wwwroot" autocomplete="off" maxlength="255">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bottom-bar">
                    <span class="bar-tip">保存对两个分页的全部设置生效</span>
                    <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnReload">
                        <i class="layui-icon layui-icon-refresh"></i> 还原
                    </button>
                    <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="saveSetting" data-permission="cmspro.vhost.setting.edit">
                        <i class="layui-icon layui-icon-ok"></i> 保存设置
                    </button>
                </div>
            </form>
        </div>
    </div>
    </div>
  </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'element', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, element = layui.element, $ = layui.jquery;
    var API = { get: '/admin/cmspro/vhost/api/settings', save: '/admin/cmspro/vhost/api/settings' };
    var FIELDS = ['default_api_url', 'api_key', 'timeout', 'retry', 'preferred_php', 'site_root'];
    var saving = false;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });

    // 前端权限仅做体验优化，后端仍有 can 校验兜底
    $('[data-permission]').each(function () {
        var code = $(this).data('permission');
        if (typeof window.hasPermission === 'function' && !window.hasPermission(code)) $(this).hide();
    });

    // 名称右侧提示图标：悬停显示字段用途/取值/影响，移开即关闭（U62）
    $(document).on('mouseenter', '.field-tips', function () {
        layer.tips($(this).attr('data-tips'), this, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    function loadConfig() {
        $.get(API.get, function (res) {
            if (res.code !== 0 || !res.data) { layer.msg(res.message || '配置读取失败', { icon: 2 }); return; }
            var c = res.data.config || {};
            FIELDS.forEach(function (k) {
                if (c[k] !== undefined && c[k] !== '') $('[name="' + k + '"]').val(c[k]);
            });
            form.render(null, 'settingForm');
        }).fail(function (xhr) {
            if (xhr.status === 401) { return; }
            layer.msg('配置读取失败', { icon: 2 });
        });
    }

    loadConfig();

    // 隐藏面板内的控件在切回时重渲染，修正 select/输入框宽度
    element.on('tab(settingTab)', function () { form.render(null, 'settingForm'); });

    $('#btnReload').on('click', function () {
        loadConfig();
        layer.msg('已还原为服务器保存的配置', { icon: 1, time: 1200 });
    });

    form.on('submit(saveSetting)', function () {
        if (saving) { return false; }
        saving = true;
        var payload = {};
        FIELDS.forEach(function (k) { payload[k] = $('[name="' + k + '"]').val(); });

        var loadIdx = layer.load();
        $.ajax({
            url: API.save, type: 'POST', dataType: 'json',
            contentType: 'application/json', data: JSON.stringify(payload),
            success: function (res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(res.message, { icon: 1, time: 1200 }, function () { loadConfig(); });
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
            complete: function () { saving = false; }
        });
        return false;
    });
});
</script>
</body>
</html>
