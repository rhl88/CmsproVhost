<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>站点管理 - {{ $site['name'] ?? '' }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        html, body { height: 100%; margin: 0; overflow: hidden; }
        .site-wrap { height: 100%; display: flex; flex-direction: column; background: #f5f6f7; }
        .site-head { background: #fff; border-bottom: 1px solid #e6e6e6; padding: 12px 20px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .site-head .domain { font-size: 16px; font-weight: 600; color: #1f2329; }
        .site-head .meta { font-size: 12px; color: #8a8f99; }
        .site-head .badge { font-size: 12px; padding: 1px 8px; border-radius: 10px; }
        .site-head .badge.on { background: #e8ffea; color: #00b42a; }
        .site-head .badge.off { background: #f2f3f5; color: #8a8f99; }
        .site-body { flex: 1; display: flex; min-height: 0; }
        .site-nav { width: 152px; flex: 0 0 152px; background: #fff; border-right: 1px solid #e6e6e6; padding: 8px 0; overflow-y: auto; }
        .site-nav a { display: block; padding: 11px 18px; font-size: 13px; color: #4e5969; cursor: pointer; border-right: 2px solid transparent; }
        .site-nav a:hover { background: #f7f8fa; }
        .site-nav a.active { background: #e8f3ff; color: #1e9fff; border-right-color: #1e9fff; }
        .site-nav a i { margin-right: 6px; }
        .site-pane { flex: 1; min-width: 0; overflow-y: auto; padding: 16px 18px 40px; }
        .pane { display: none; }
        .pane.active { display: block; }
        .card { background: #fff; border-radius: 4px; padding: 18px 20px 6px; }
        .card + .card { margin-top: 12px; }
        .card-title { font-size: 14px; font-weight: 600; color: #1f2329; margin: 0 0 14px; }
        .hint { background: #f2f7ff; border: 1px solid #d6e8ff; color: #4e5969; font-size: 12px; line-height: 1.7; border-radius: 3px; padding: 8px 12px; margin-bottom: 14px; }
        .hint i { color: #1e9fff; margin-right: 4px; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .layui-form-label { width: 84px; white-space: nowrap; }
        .layui-input-block { margin-left: 114px; }
        .pane-foot { padding: 12px 0 16px; text-align: right; }
        /* 域名 tag 输入区 */
        .tag-box { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; min-height: 40px; padding: 6px 8px; border: 1px solid #e6e6e6; border-radius: 3px; background: #fafafa; }
        .tag-box:focus-within { border-color: #1e9fff; background: #fff; }
        .tag-box input { flex: 1; min-width: 220px; border: none; outline: none; background: transparent; font-size: 13px; height: 26px; }
        .tag-item { display: inline-flex; align-items: center; gap: 6px; height: 26px; padding: 0 10px; border-radius: 13px; background: #e8f3ff; color: #1e9fff; font-size: 12px; }
        .tag-item.primary { background: #f2f3f5; color: #4e5969; }
        .tag-item .del { cursor: pointer; font-size: 12px; color: #8a8f99; }
        .tag-item .del:hover { color: #ff5722; }
        .tag-item .flag { font-size: 11px; color: #8a8f99; }
        .code-area { width: 100%; height: 320px; border: 1px solid #e6e6e6; border-radius: 3px; padding: 10px 12px; font-size: 12px; line-height: 1.6; font-family: Consolas, Monaco, monospace; resize: vertical; outline: none; box-sizing: border-box; }
        .code-area:focus { border-color: #1e9fff; }
        .ssl-status { font-size: 13px; color: #4e5969; margin-bottom: 12px; }
        .ssl-status b { color: #1f2329; }
        /* 数据库凭据 */
        .db-box { border: 1px solid #e6e6e6; border-radius: 3px; background: #fafafa; padding: 4px 12px; max-width: 560px; }
        .db-row { display: flex; align-items: center; gap: 10px; padding: 7px 0; border-bottom: 1px dashed #eee; font-size: 13px; }
        .db-row:last-child { border-bottom: none; }
        .db-key { width: 64px; flex: 0 0 64px; color: #8a8f99; }
        .db-val { flex: 1; min-width: 0; color: #1f2329; font-family: Consolas, Monaco, monospace; word-break: break-all; }
        .db-val.masked { letter-spacing: 2px; }
        .db-btn { font-size: 12px; color: #1e9fff; cursor: pointer; }
        .db-btn:hover { text-decoration: underline; }
        .db-empty { font-size: 13px; color: #8a8f99; }
        .db-empty .layui-btn { margin-left: 8px; }
    </style>
</head>
<body>
<div class="site-wrap">
    <div class="site-head">
        <span class="domain"><i class="fa fa-globe"></i> {{ $site['name'] ?? '' }}</span>
        @if ((int) ($site['status'] ?? 0) === 1)
            <span class="badge on">运行中</span>
        @else
            <span class="badge off">已停止</span>
        @endif
        <span class="meta">PHP {{ $site['php_version'] ?? '-' }}</span>
        <span class="meta">站点目录：{{ $site['path'] ?? '-' }}</span>
    </div>

    <div class="site-body">
        <div class="site-nav">
            <a class="active" data-pane="basic"><i class="fa fa-list-alt"></i> 基本信息</a>
            <a data-pane="domains"><i class="fa fa-link"></i> 域名管理</a>
            <a data-pane="rewrite"><i class="fa fa-code"></i> 伪静态</a>
            <a data-pane="ssl"><i class="fa fa-shield"></i> SSL证书</a>
        </div>

        <div class="site-pane">
            {{-- 基本信息 --}}
            <div class="pane active" id="paneBasic">
                <div class="card">
                    <div class="layui-form" lay-filter="basicForm">
                        <div class="layui-form-item">
                            <label class="layui-form-label">PHP版本<i class="layui-icon layui-icon-tips field-tips" data-tips="面板已安装的两位版本编码，如 83 表示 PHP 8.3"></i></label>
                            <div class="layui-input-block">
                                <input type="text" id="fPhp" class="layui-input" style="max-width:220px;" list="phpVerList" value="{{ $site['php_version'] ?? '' }}" maxlength="2" autocomplete="off">
                                <datalist id="phpVerList"></datalist>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">运行目录<i class="layui-icon layui-icon-tips field-tips" data-tips="从下拉列表选择站点内的子目录，也可手动填写；/ 表示站点根目录"></i></label>
                            <div class="layui-input-block">
                                <input type="text" id="fRunPath" class="layui-input" style="max-width:320px;" list="runPathList" value="{{ $site['run_path'] ?? '/' }}" placeholder="/" maxlength="255" autocomplete="off">
                                <datalist id="runPathList"></datalist>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">数据库<i class="layui-icon layui-icon-tips field-tips" data-tips="建站时自动创建，密码由面板统一管理；重设密码后站点 .env 同步更新"></i></label>
                            <div class="layui-input-block">
                                @if (!empty($database))
                                    <div class="db-box" id="dbBox">
                                        <div class="db-row">
                                            <span class="db-key">库名</span>
                                            <span class="db-val">{{ $database['db_name'] }}</span>
                                            <a class="db-btn" data-copy="{{ $database['db_name'] }}">复制</a>
                                        </div>
                                        <div class="db-row">
                                            <span class="db-key">账号</span>
                                            <span class="db-val">{{ $database['db_user'] }}</span>
                                            <a class="db-btn" data-copy="{{ $database['db_user'] }}">复制</a>
                                        </div>
                                        <div class="db-row">
                                            <span class="db-key">密码</span>
                                            <span class="db-val masked" id="dbPass" data-real="{{ $database['db_password'] }}">••••••••</span>
                                            <a class="db-btn" id="btnTogglePass">显示</a>
                                            <a class="db-btn" data-copy="{{ $database['db_password'] }}">复制</a>
                                            <a class="db-btn" id="btnResetDbPass" data-permission="cmspro.vhost.site.operate">重设</a>
                                        </div>
                                    </div>
                                @else
                                    <div class="db-empty" id="dbEmpty">
                                        暂无数据库信息
                                        <button type="button" class="layui-btn layui-btn-primary layui-btn-xs" id="btnCreateDb" data-permission="cmspro.vhost.site.operate">
                                            创建数据库
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="pane-foot">
                            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveBasic" data-permission="cmspro.vhost.site.operate">
                                <i class="layui-icon layui-icon-ok"></i> 保存
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 域名管理 --}}
            <div class="pane" id="paneDomains">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 主域名固定不可删除；附加域名输入后按回车添加，点标签上的 × 移除，保存后生效。绑定的域名需自行解析到本节点服务器。</div>
                    <div class="layui-form-item" style="margin-bottom:14px;">
                        <label class="layui-form-label">站点域名<i class="layui-icon layui-icon-tips field-tips" data-tips="主域名由面板站点名决定，不支持在此修改"></i></label>
                        <div class="layui-input-block">
                            <div class="tag-box" id="domainTags" style="cursor:text;">
                                <input type="text" id="domainInput" placeholder="输入附加域名后按回车添加，如 shop.example.com" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveDomains" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存域名
                        </button>
                    </div>
                </div>
            </div>

            {{-- 伪静态 --}}
            <div class="pane" id="paneRewrite">
                <div class="card">
                    <div class="hint" id="rewriteHint"><i class="fa fa-info-circle"></i> 伪静态按 server 级片段加载，可写 location 块；不要写 server、http、root、listen 等块级或面板托管指令，保存后立即重载 Web 服务。</div>
                    <textarea id="rewriteArea" class="code-area" placeholder="try_files $uri $uri/ /index.php?$query_string;" spellcheck="false"></textarea>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveRewrite" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存伪静态
                        </button>
                    </div>
                </div>
            </div>

            {{-- SSL --}}
            <div class="pane" id="paneSsl">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 粘贴 PEM 格式的证书与私钥，保存后立即部署并重载 Web 服务；两项必须同时填写。</div>
                    <div class="ssl-status" id="sslStatus">证书状态：<b>读取中...</b></div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label">证书内容<i class="layui-icon layui-icon-tips field-tips" data-tips="站点证书（PEM/CRT），以 -----BEGIN CERTIFICATE----- 开头"></i></label>
                        <div class="layui-input-block">
                            <textarea id="certInput" class="code-area" style="height:180px;" placeholder="-----BEGIN CERTIFICATE-----" spellcheck="false"></textarea>
                        </div>
                    </div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label">私钥内容<i class="layui-icon layui-icon-tips field-tips" data-tips="站点私钥（KEY），以 -----BEGIN PRIVATE KEY----- 开头"></i></label>
                        <div class="layui-input-block">
                            <textarea id="keyInput" class="code-area" style="height:180px;" placeholder="-----BEGIN PRIVATE KEY-----" spellcheck="false"></textarea>
                        </div>
                    </div>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveSsl" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存证书
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;

    var SITE_ID = {{ (int) ($site['id'] ?? 0) }};
    var PRIMARY = String(@json($site['name'] ?? '')).toLowerCase();
    var BASE = '/admin/cmspro/vhost/api/sites/' + SITE_ID;
    var domainList = [];
    var busy = false;

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { layer.msg('登录已过期', { icon: 2 }, function () { top.location.href = '/admin/login'; }); } }
    });

    (function hidePermButtons() {
        $('[data-permission]').each(function () {
            var code = $(this).data('permission');
            if (typeof window.hasPermission === 'function' && !window.hasPermission(code)) $(this).hide();
        });
    })();

    // 名称右侧提示图标：悬停显示字段用途（U62）
    $(document).on('mouseenter', '.field-tips', function () {
        layer.tips($(this).attr('data-tips'), this, { tips: [1, '#5f5f5f'], time: 8000, maxWidth: 320 });
    }).on('mouseleave', '.field-tips', function () {
        layer.closeAll('tips');
    });

    // ── 左侧导航 ──
    $('.site-nav a').on('click', function () {
        var pane = $(this).data('pane');
        $('.site-nav a').removeClass('active');
        $(this).addClass('active');
        $('.pane').removeClass('active');
        $('#pane' + pane.charAt(0).toUpperCase() + pane.slice(1)).addClass('active');
    });

    function errMsg(xhr) {
        if (xhr.status === 401) { return; }
        var msg = '请求失败';
        try {
            var body = JSON.parse(xhr.responseText) || {};
            msg = body.message || (body.errors ? Object.values(body.errors)[0][0] : msg);
        } catch (e) {}
        layer.msg(msg, { icon: 2, time: 2500 });
    }

    // ── 详情加载 ──
    $.get(BASE + '/detail', function (res) {
        if (!res || res.code !== 0 || !res.data) {
            layer.msg((res && res.message) || '站点信息读取失败', { icon: 2 });
            return;
        }
        var data = res.data;
        var ssl = data.ssl || {};

        $('#sslStatus').html('证书状态：<b>' + (ssl.status ? '已配置' : '未配置') + '</b>');
        $('#rewriteArea').val(data.rewrite || '');
        $('#certInput').val(ssl.cert || '');
        $('#keyInput').val(ssl.key || '');

        domainList = (data.domains || []).map(function (row) {
            return String(row.name || '').toLowerCase();
        }).filter(function (name) {
            return name !== '' && name !== PRIMARY;
        });
        renderTags();

        (data.warnings || []).forEach(function (msg) {
            layer.msg(msg, { icon: 0, time: 3000 });
        });
    }).fail(errMsg);

    // ── 域名 tag ──
    function renderTags() {
        $('#domainTags .tag-item').remove();
        var $input = $('#domainInput');

        $('<span class="tag-item primary"></span>')
            .append(document.createTextNode(PRIMARY))
            .append($('<span class="flag">主域名</span>'))
            .prependTo('#domainTags');

        domainList.forEach(function (domain, index) {
            var $tag = $('<span class="tag-item"></span>').append(document.createTextNode(domain));
            $('<i class="fa fa-times del" title="移除"></i>').on('click', function () {
                domainList.splice(index, 1);
                renderTags();
            }).appendTo($tag);
            $tag.insertBefore($input);
        });
    }

    $('#domainInput').on('keydown', function (e) {
        if (e.key !== 'Enter') { return; }
        e.preventDefault();

        var value = $.trim($(this).val()).toLowerCase();
        if (value === '') { return; }
        if (!/^[a-z0-9*._-]+$/.test(value)) { layer.msg('域名只能包含字母、数字、点、连字符与 *', { icon: 2 }); return; }
        if (value === PRIMARY) { layer.msg('主域名无需重复添加', { icon: 0 }); return; }
        if (domainList.indexOf(value) >= 0) { layer.msg('该域名已在列表中', { icon: 0 }); return; }
        if (domainList.length >= 50) { layer.msg('附加域名最多 50 个', { icon: 2 }); return; }

        domainList.push(value);
        $(this).val('');
        renderTags();
    });

    $('#domainTags').on('click', function (e) {
        if (e.target === this) { $('#domainInput').focus(); }
    });

    // ── 保存动作 ──
    function save(action, payload, url, successText) {
        if (busy) { return; }
        busy = true;
        var loadIdx = layer.load();
        $.ajax({
            url: url || BASE,
            type: action || 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function (res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(res.message || successText, { icon: 1 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 2500 });
                }
            },
            error: errMsg,
            complete: function () { busy = false; }
        });
    }

    $('#btnSaveBasic').on('click', function () {
        var payload = {
            php_version: $.trim($('#fPhp').val() || ''),
            run_path: $.trim($('#fRunPath').val() || '')
        };
        if (!payload.php_version && !payload.run_path) {
            layer.msg('请填写需要修改的 PHP 版本或运行目录', { icon: 0 });
            return;
        }
        save('PUT', payload, BASE, '基本信息已保存');
    });

    $('#btnSaveDomains').on('click', function () {
        save('POST', { domains: domainList }, BASE + '/domains', '域名已保存');
    });

    $('#btnSaveRewrite').on('click', function () {
        save('POST', { rule: $('#rewriteArea').val() || '' }, BASE + '/rewrite', '伪静态已保存');
    });

    $('#btnSaveSsl').on('click', function () {
        var cert = $.trim($('#certInput').val() || '');
        var key = $.trim($('#keyInput').val() || '');
        if (!cert || !key) {
            layer.msg('证书内容与私钥内容都必须填写', { icon: 2 });
            return;
        }
        save('POST', { cert: cert, key: key }, BASE + '/ssl', 'SSL 证书已保存');
    });

    // PHP 版本候选：面板已装版本；同时按面板系统切换伪静态提示
    $.get('/admin/cmspro/vhost/api/sites/meta', function (res) {
        if (!res || res.code !== 0 || !res.data) { return; }
        var options = (res.data.php_versions || []).map(function (v) {
            return '<option value="' + v.version + '">' + (v.name || ('PHP ' + v.version)) + '</option>';
        }).join('');
        $('#phpVerList').html(options);

        // 伪静态文件在 Linux（CmsProPC 新版）与 Windows 面板都按 server 级片段加载，
        // location 块可以写；差异只在默认 location /：Linux 面板检测到片段自带 location /
        // 会改由该片段接管根路径，Windows 面板仍固定生成默认 location /（重复会报错）。
        var hint = res.data.os === 'linux'
            ? '伪静态按 server 级片段加载（位于 server 内、location 之前），location 块可写；自己写了 location / 会用它接管根路径并替换面板默认的 try_files。不要写 server、http、root、listen 等块级或面板托管指令。'
            : '伪静态按 server 级片段加载，location 块可写，但不要再写 location /（面板已生成默认 location /，重复会报 duplicate location）。不要写 server、http、root、listen 等块级或面板托管指令。';
        $('#rewriteHint').html('<i class="fa fa-info-circle"></i> ' + esc(hint));
        // jQuery .attr 不会解码 HTML 实体，占位符里的换行要用真实换行符
        $('#rewriteArea').attr('placeholder', 'if (!-e $request_filename) {\n    rewrite ^(.*)$ /index.php?s=$1 last;\n}');
    });

    // 运行目录候选：站点目录下的一级子目录（面板不可达时保留手动输入）
    $.get(BASE + '/directories', function (res) {
        if (!res || res.code !== 0 || !res.data) { return; }
        var options = (res.data.items || []).map(function (it) {
            return '<option value="' + esc(it.name) + '">' + esc(it.title || it.name) + '</option>';
        }).join('');
        $('#runPathList').html(options);
        if (res.data.warning) {
            layer.msg(res.data.warning, { icon: 0, time: 3000 });
        }
    });

    // 数据库凭据：复制 / 密码显隐 / 老站点补建
    $(document).on('click', '.db-btn[data-copy]', function () {
        var text = String($(this).attr('data-copy') || '');
        if (!text) { return; }
        var btn = this;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                layer.msg('已复制', { icon: 1, time: 1200 });
            }, function () {
                layer.msg('复制失败，请手动选中复制', { icon: 2 });
            });
        } else {
            var tmp = $('<textarea>').val(text).appendTo('body').select();
            document.execCommand('copy');
            tmp.remove();
            layer.msg('已复制', { icon: 1, time: 1200 });
        }
        $(btn).text('已复制').css('color', '#00b42a');
        setTimeout(function () { $(btn).text('复制').css('color', ''); }, 1200);
    });

    $('#btnTogglePass').on('click', function () {
        var $v = $('#dbPass');
        var shown = $v.data('shown') === true;
        $v.text(shown ? '••••••••' : String($v.attr('data-real') || ''));
        $v.toggleClass('masked', !shown);
        $v.data('shown', !shown);
        $(this).text(shown ? '显示' : '隐藏');
    });

    $('#btnCreateDb').on('click', function () {
        var btn = this;
        if (busy) { return; }
        busy = true;
        $.ajax({
            url: BASE + '/database',
            type: 'POST',
            dataType: 'json',
            success: function (res) {
                if (res && res.code === 0) {
                    layer.msg('数据库已创建', { icon: 1, time: 1200 }, function () { location.reload(); });
                } else {
                    layer.msg((res && res.message) || '创建失败', { icon: 2, time: 3000 });
                }
            },
            error: function (xhr) {
                layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '创建失败', { icon: 2, time: 3000 });
            },
            complete: function () { busy = false; }
        });
        $(btn).prop('disabled', true);
    });

    // 重设密码：面板生成新密码并回传，关掉弹窗后刷新页面展示新值
    $('#btnResetDbPass').on('click', function () {
        if (busy) { return; }
        layer.confirm('重设后旧密码立即失效，站点 .env 会同步更新（若程序另有配置文件需手动改）。继续？', {
            title: '重设数据库密码',
            btn: ['重设', '取消']
        }, function (idx) {
            layer.close(idx);
            busy = true;
            $.ajax({
                url: BASE + '/database/reset',
                type: 'POST',
                dataType: 'json',
                success: function (res) {
                    if (!res || res.code !== 0) {
                        layer.msg((res && res.message) || '重设失败', { icon: 2, time: 3000 });
                        return;
                    }
                    var data = res.data || {};
                    var html = '<div style="padding:16px 18px;font-size:13px;line-height:2;">'
                        + '<div>新密码：<span style="font-family:Consolas,Monaco,monospace;font-weight:600;">' + esc(data.password || '') + '</span></div>'
                        + (data.warning ? '<div style="color:#ff7d00;margin-top:6px;">' + esc(data.warning) + '</div>' : '')
                        + '<div style="color:#8a8f99;margin-top:6px;">请复制保存，页面刷新后可在「密码」行查看。</div>'
                        + '</div>';
                    layer.open({
                        type: 1, title: '密码已重设', area: '420px', shadeClose: true,
                        content: html,
                        btn: ['复制并关闭', '关闭'],
                        yes: function (i) {
                            var text = String(data.password || '');
                            if (navigator.clipboard && navigator.clipboard.writeText) {
                                navigator.clipboard.writeText(text).then(function () {
                                    layer.close(i);
                                    location.reload();
                                }, function () { layer.close(i); location.reload(); });
                            } else {
                                layer.close(i);
                                location.reload();
                            }
                        },
                        btn2: function (i) {
                            layer.close(i);
                            location.reload();
                        }
                    });
                },
                error: function (xhr) {
                    layer.msg((xhr.responseJSON && xhr.responseJSON.message) || '重设失败', { icon: 2, time: 3000 });
                },
                complete: function () { busy = false; }
            });
        });
    });

    form.render();
});
</script>
</body>
</html>
