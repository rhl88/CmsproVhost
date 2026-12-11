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
        .site-nav { width: 168px; flex: 0 0 168px; background: #fff; border-right: 1px solid #e6e6e6; padding: 8px 0; overflow-y: auto; }
        .site-nav a { display: block; padding: 11px 18px; font-size: 13px; color: #4e5969; cursor: pointer; border-right: 2px solid transparent; }
        .site-nav a:hover { background: #f7f8fa; }
        .site-nav a.active { background: #e8f3ff; color: #1e9fff; border-right-color: #1e9fff; }
        .site-nav a i { margin-right: 6px; width: 14px; }
        .site-pane { flex: 1; min-width: 0; overflow-y: auto; padding: 16px 18px 40px; }
        .pane { display: none; }
        .pane.active { display: block; }
        .card { background: #fff; border-radius: 4px; padding: 18px 20px 6px; }
        .card + .card { margin-top: 12px; }
        .card-title { font-size: 14px; font-weight: 600; color: #1f2329; margin: 0 0 14px; }
        .hint { background: #f2f7ff; border: 1px solid #d6e8ff; color: #4e5969; font-size: 12px; line-height: 1.7; border-radius: 3px; padding: 8px 12px; margin-bottom: 14px; }
        .hint i { color: #1e9fff; margin-right: 4px; }
        .hint.warn { background: #fff7e8; border-color: #ffe4ba; }
        .hint.warn i { color: #ff7d00; }
        .field-tips { font-size: 14px; color: #5f5f5f; cursor: help; margin-left: 4px; vertical-align: middle; }
        .field-tips:hover { color: #1e9fff; }
        .layui-form-label { width: 92px; white-space: nowrap; }
        .layui-input-block { margin-left: 122px; }
        .pane-foot { padding: 12px 0 16px; text-align: right; }
        .code-area { width: 100%; border: 1px solid #e6e6e6; border-radius: 3px; padding: 10px 12px; font-size: 12px; line-height: 1.6; font-family: Consolas, Monaco, monospace; resize: vertical; outline: none; box-sizing: border-box; }
        .code-area:focus { border-color: #1e9fff; }
        .ssl-status { font-size: 13px; color: #4e5969; margin-bottom: 12px; }
        .ssl-status b { color: #1f2329; }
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
        /* 数据表 */
        .tbl { width: 100%; border-collapse: collapse; font-size: 13px; margin-bottom: 8px; }
        .tbl th, .tbl td { border-bottom: 1px solid #f0f1f3; padding: 8px 10px; text-align: left; vertical-align: middle; }
        .tbl th { color: #8a8f99; font-weight: 500; background: #fafbfc; font-size: 12px; }
        .tbl tr:hover td { background: #fafbfc; }
        .tbl .empty { color: #8a8f99; text-align: center; padding: 22px 0; }
        .tbl input.cell { width: 100%; height: 30px; border: 1px solid transparent; border-radius: 3px; padding: 0 8px; font-size: 13px; background: transparent; box-sizing: border-box; outline: none; }
        .tbl input.cell:hover { border-color: #e6e6e6; background: #fff; }
        .tbl input.cell:focus { border-color: #1e9fff; background: #fff; }
        .tbl input.cell[readonly] { color: #4e5969; cursor: default; }
        .tbl input.port { width: 92px; }
        .tbl .op a { color: #1e9fff; cursor: pointer; margin-right: 10px; font-size: 12px; }
        .tbl .op a.danger { color: #ff5722; }
        .tbl .op span { color: #c9cdd4; font-size: 12px; }
        .tag-main { font-size: 11px; color: #8a8f99; margin-left: 6px; }
        .row-actions { padding: 4px 0 8px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .inline-form { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .inline-form .layui-input { height: 32px; }
        .w-100 { width: 100px; }
        .w-120 { width: 120px; }
        .w-180 { width: 180px; }
        .w-220 { width: 220px; }
        .w-320 { width: 320px; }
        .mono { font-family: Consolas, Monaco, monospace; }
        .ssl-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 10px 24px; margin-bottom: 14px; }
        .ssl-grid .k { font-size: 12px; color: #8a8f99; margin-bottom: 2px; }
        .ssl-grid .v { font-size: 13px; color: #1f2329; word-break: break-all; }
        .log-area { width: 100%; height: 420px; background: #1e1e1e; color: #d4d4d4; border-radius: 3px; padding: 12px 14px; font: 12px/1.65 Consolas, Monaco, monospace; overflow: auto; white-space: pre-wrap; word-break: break-all; box-sizing: border-box; margin: 0; }
        .log-meta { font-size: 12px; color: #8a8f99; margin: 8px 0; word-break: break-all; }
        .switch-line { display: flex; align-items: center; gap: 12px; }
        .switch-line .desc { font-size: 12px; color: #8a8f99; }
        .dir-picker { padding: 14px 16px 10px; }
        .dp-toolbar { display: flex; gap: 8px; margin-bottom: 10px; }
        .dp-toolbar .layui-input { height: 34px; flex: 1; min-width: 0; }
        .dp-toolbar .layui-btn { height: 34px; line-height: 34px; padding: 0 14px; }
        .dp-tree { height: 360px; overflow: auto; border: 1px solid #e5e6eb; border-radius: 6px; background: #fff; padding: 8px; font-size: 13px; }
        .dp-node { display: flex; align-items: center; gap: 6px; height: 28px; padding: 0 6px; border-radius: 4px; cursor: pointer; user-select: none; white-space: nowrap; }
        .dp-node:hover { background: #f2f8f7; }
        .dp-node.selected { background: #e8f7f5; color: #0f9c8f; font-weight: 600; }
        .dp-node .dp-arrow { width: 14px; color: #86909c; font-size: 10px; text-align: center; transition: transform .15s; }
        .dp-node.expanded .dp-arrow { transform: rotate(90deg); }
        .dp-node .fa-folder { color: #f7ba2a; }
        .dp-node .dp-name { overflow: hidden; text-overflow: ellipsis; }
        .dp-children { margin-left: 18px; }
        .dp-empty, .dp-loading { color: #86909c; font-size: 12px; padding: 4px 8px; }
        .dp-current { margin-top: 10px; font-size: 12px; color: #4e5969; word-break: break-all; }
        .dp-current b { color: #0f9c8f; }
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
            <a data-pane="subdir"><i class="fa fa-folder-o"></i> 子目录绑定</a>
            <a data-pane="directory"><i class="fa fa-folder-open-o"></i> 网站目录</a>
            <a data-pane="limit"><i class="fa fa-tachometer"></i> 流量限制</a>
            <a data-pane="rewrite"><i class="fa fa-code"></i> 伪静态</a>
            <a data-pane="default"><i class="fa fa-file-text-o"></i> 默认文档</a>
            <a data-pane="config"><i class="fa fa-file-code-o"></i> 配置文件</a>
            <a data-pane="ssl"><i class="fa fa-shield"></i> SSL证书</a>
            <a data-pane="hotlink"><i class="fa fa-chain-broken"></i> 防盗链</a>
            <a data-pane="logs"><i class="fa fa-search"></i> 网站日志</a>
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
                    <div class="hint"><i class="fa fa-info-circle"></i> 支持「域名 + 端口」：带端口的域名会为该站点单独生成 listen，例如 <span class="mono">www.example.com:88</span>；同一端口下多个域名共用站点根目录。主域名固定不可删除或改名，端口可改。</div>
                    <div class="hint warn" id="mainDomainHint" style="display:none;"><i class="fa fa-exclamation-circle"></i> 系统主站的域名由面板「站点设置」统一管理（含局域网访问开关），此处仅展示，修改不会写入配置。</div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label">批量添加<i class="layui-icon layui-icon-tips field-tips" data-tips="每行一个域名，可带端口；重复域名会自动忽略"></i></label>
                        <div class="layui-input-block">
                            <textarea id="domainBulk" class="code-area" style="height:88px;" placeholder="每行一个，例如：&#10;www.example.com&#10;m.example.com:88" spellcheck="false"></textarea>
                            <div class="row-actions">
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnDomainBulk">添加到列表</button>
                                <span class="meta" style="font-size:12px;color:#8a8f99;">端口留空按 80 处理；多个域名可写在不同行。</span>
                            </div>
                        </div>
                    </div>
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th style="width:52%;">域名</th>
                                <th style="width:23%;">端口</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody id="domainBody">
                            <tr><td colspan="3" class="empty">加载中...</td></tr>
                        </tbody>
                    </table>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveDomains" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存域名
                        </button>
                    </div>
                </div>
            </div>

            {{-- 子目录绑定 --}}
            <div class="pane" id="paneSubdir">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 把指定域名（通常是二级域名）指向站点下的子目录，并可为该子目录单独设置伪静态。子目录绑定使用独立 server 块，不继承主站的强制 HTTPS。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">绑定域名<i class="layui-icon layui-icon-tips field-tips" data-tips="可从站点已有域名中选择，也可直接输入新的子域名；选中已有域名时端口自动跟随"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="text" id="bindDomain" class="layui-input w-220" list="bindDomainList" placeholder="选择或输入子域名" autocomplete="off">
                                <datalist id="bindDomainList"></datalist>
                                <input type="number" id="bindPort" class="layui-input w-100" min="1" max="65535" placeholder="端口">
                                <input type="text" id="bindDir" class="layui-input w-220" list="dirList" placeholder="子目录，如 blog" autocomplete="off">
                                <datalist id="dirList"></datalist>
                                <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnBindAdd" data-permission="cmspro.vhost.site.operate">添加绑定</button>
                            </div>
                        </div>
                    </div>
                    <table class="tbl">
                        <thead>
                            <tr>
                                <th style="width:40%;">域名</th>
                                <th style="width:12%;">端口</th>
                                <th style="width:30%;">子目录</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody id="bindBody">
                            <tr><td colspan="4" class="empty">加载中...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- 网站目录 --}}
            <div class="pane" id="paneDirectory">
                <div class="card">
                    <div class="hint warn"><i class="fa fa-exclamation-circle"></i> 修改网站目录只更新面板记录与站点配置，<b>不会移动已有文件</b>；运行目录是站点内相对路径（如 /public），不是绝对路径。</div>
                    <div class="hint warn" id="dirMainHint" style="display:none;"><i class="fa fa-exclamation-circle"></i> 系统主站的网站目录与运行目录固定，不能在此修改。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">网站目录<i class="layui-icon layui-icon-tips field-tips" data-tips="站点根目录的绝对路径，需已存在且为目录"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="text" id="fPath" class="layui-input w-320" placeholder="/www/wwwroot/example.com" autocomplete="off">
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnPickPath" data-permission="cmspro.vhost.site.operate"><i class="fa fa-folder-open-o"></i> 选择目录</button>
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnSavePath" data-permission="cmspro.vhost.site.operate">保存目录</button>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">运行目录<i class="layui-icon layui-icon-tips field-tips" data-tips="从下拉列表选择站点内的子目录，也可手动填写；/ 表示站点根目录"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="text" id="fRunPath" class="layui-input w-320" list="runPathList" placeholder="/" maxlength="255" autocomplete="off">
                                <datalist id="runPathList"></datalist>
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnSaveRunPath" data-permission="cmspro.vhost.site.operate">保存运行目录</button>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">防跨站<i class="layui-icon layui-icon-tips field-tips" data-tips="开启后在站点目录写入 .user.ini 限制 open_basedir，防止跨站读取其它站点文件"></i></label>
                            <div class="layui-input-block switch-line">
                                <input type="checkbox" id="swBasedir" lay-skin="switch" lay-text="开启|关闭">
                                <span class="desc">限制 PHP 只能访问本站点目录（推荐开启）</span>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">访问日志<i class="layui-icon layui-icon-tips field-tips" data-tips="关闭后该站点不再写 access_log，网站日志页将没有新记录"></i></label>
                            <div class="layui-input-block switch-line">
                                <input type="checkbox" id="swAccessLog" lay-skin="switch" lay-text="开启|关闭">
                                <span class="desc">关闭可减少磁盘写入，但「网站日志」不再记录访问</span>
                            </div>
                        </div>
                        <div class="pane-foot">
                            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveDir" data-permission="cmspro.vhost.site.operate">
                                <i class="layui-icon layui-icon-ok"></i> 保存目录设置
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 流量限制 --}}
            <div class="pane" id="paneLimit">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 基于 nginx limit_conn / limit_rate 实现单站限流。并发数与限速填 0 表示不限制；超时对应客户端读写超时。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">启用限制</label>
                            <div class="layui-input-block switch-line">
                                <input type="checkbox" id="swLimit" lay-skin="switch" lay-text="开启|关闭">
                                <span class="desc">关闭后不生成任何 limit_* 指令</span>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">并发数<i class="layui-icon layui-icon-tips field-tips" data-tips="同一 IP 的最大并发连接数，0 表示不限制"></i></label>
                            <div class="layui-input-block">
                                <input type="number" id="fConn" class="layui-input w-180" min="0" max="100000" placeholder="如 300" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">流量上限<i class="layui-icon layui-icon-tips field-tips" data-tips="单个连接的下载限速，单位 KB/s；0 表示不限速"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="number" id="fRate" class="layui-input w-180" min="0" max="10240000" placeholder="如 512" autocomplete="off">
                                <span class="desc" style="font-size:12px;color:#8a8f99;">KB/s</span>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">超时<i class="layui-icon layui-icon-tips field-tips" data-tips="客户端连接/读写超时，单位秒；0 表示使用 nginx 默认值"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="number" id="fTimeout" class="layui-input w-180" min="0" max="3600" placeholder="如 120" autocomplete="off">
                                <span class="desc" style="font-size:12px;color:#8a8f99;">秒</span>
                            </div>
                        </div>
                        <div class="pane-foot">
                            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveLimit" data-permission="cmspro.vhost.site.operate">
                                <i class="layui-icon layui-icon-ok"></i> 保存流量限制
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 伪静态 --}}
            <div class="pane" id="paneRewrite">
                <div class="card">
                    <div class="hint" id="rewriteHint"><i class="fa fa-info-circle"></i> 伪静态按 server 级片段加载，可写 location 块；不要写 server、http、root、listen 等块级或面板托管指令，保存后立即重载 Web 服务。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">模板<i class="layui-icon layui-icon-tips field-tips" data-tips="选择内置或已另存的模板，应用到编辑框后再保存"></i></label>
                            <div class="layui-input-block inline-form">
                                <select id="rewriteTpl" class="w-220" lay-filter="rewriteTpl"></select>
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnTplApply">应用模板</button>
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnTplDelete" data-permission="cmspro.vhost.site.operate">删除模板</button>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">另存为<i class="layui-icon layui-icon-tips field-tips" data-tips="把当前编辑框内容存成模板，供本站或其它站点复用；内置模板不可覆盖"></i></label>
                            <div class="layui-input-block inline-form">
                                <input type="text" id="tplName" class="layui-input w-220" placeholder="模板名称，如 我的 Laravel" maxlength="60" autocomplete="off">
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnTplSaveAs" data-permission="cmspro.vhost.site.operate">另存模板</button>
                            </div>
                        </div>
                    </div>
                    <textarea id="rewriteArea" class="code-area" style="height:320px;" placeholder="try_files $uri $uri/ /index.php?$query_string;" spellcheck="false"></textarea>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveRewrite" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存伪静态
                        </button>
                    </div>
                </div>
            </div>

            {{-- 默认文档 --}}
            <div class="pane" id="paneDefault">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 按优先级从上到下匹配，每行一个文件名。留空时使用面板默认值（index.php / index.html / index.htm）。</div>
                    <textarea id="defaultDocsArea" class="code-area" style="height:240px;" placeholder="index.php&#10;index.html&#10;index.htm" spellcheck="false"></textarea>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveDefault" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存默认文档
                        </button>
                    </div>
                </div>
            </div>

            {{-- 配置文件 --}}
            <div class="pane" id="paneConfig">
                <div class="card">
                    <div class="hint warn"><i class="fa fa-exclamation-circle"></i> 这里编辑的是站点 nginx 配置整段内容。保存时面板会先执行 nginx -t，校验失败会自动回滚并返回错误原因，站点不会中断。带 <span class="mono">#START-</span> / <span class="mono">#SSL-INFO-START</span> 等标记的区块由面板维护，手工改动可能在下次保存设置时被覆盖。</div>
                    <div class="hint" id="configHint" style="display:none;"></div>
                    <textarea id="configArea" class="code-area" style="height:520px;" placeholder="server {&#10;    listen 80;&#10;    server_name example.com;&#10;}" spellcheck="false"></textarea>
                    <div class="pane-foot">
                        <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnReloadConfig">
                            <i class="layui-icon layui-icon-refresh"></i> 重新读取
                        </button>
                        <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveConfig" data-permission="cmspro.vhost.site.operate">
                            <i class="layui-icon layui-icon-ok"></i> 保存配置
                        </button>
                    </div>
                </div>
            </div>

            {{-- SSL --}}
            <div class="pane" id="paneSsl">
                <div class="card">
                    <div class="layui-tab layui-tab-brief" lay-filter="sslTab" style="margin:0;">
                        <ul class="layui-tab-title">
                            <li class="layui-this">当前证书</li>
                            <li>部署证书</li>
                            <li>证书库</li>
                        </ul>
                        <div class="layui-tab-content" style="padding:16px 0 0;">
                            <div class="layui-tab-item layui-show">
                                <div class="ssl-status" id="sslStatus">证书状态：<b>读取中...</b></div>
                                <div class="ssl-grid" id="sslInfo"></div>
                                <div class="layui-form">
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">强制HTTPS<i class="layui-icon layui-icon-tips field-tips" data-tips="开启后 HTTP 请求 301 跳转到 HTTPS；需先配置并启用证书"></i></label>
                                        <div class="layui-input-block switch-line">
                                            <input type="checkbox" id="swForceHttps" lay-skin="switch" lay-text="开启|关闭">
                                            <button type="button" class="layui-btn layui-btn-primary layui-btn-xs" id="btnSaveForceHttps" data-permission="cmspro.vhost.site.operate">保存开关</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="pane-foot" style="text-align:left;">
                                    <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnDownloadSsl">
                                        <i class="layui-icon layui-icon-download-circle"></i> 下载证书
                                    </button>
                                    <button type="button" class="layui-btn layui-btn-danger layui-btn-sm" id="btnDisableSsl" data-permission="cmspro.vhost.site.operate">
                                        关闭SSL
                                    </button>
                                </div>
                            </div>

                            <div class="layui-tab-item">
                                <div class="hint"><i class="fa fa-info-circle"></i> 粘贴 PEM 格式的证书与私钥，保存后立即部署并重载 Web 服务；两项必须同时填写。也可先「存入证书库」，再到「证书库」标签一键部署。</div>
                                <div class="layui-form">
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
                                    <div class="layui-form-item">
                                        <label class="layui-form-label">证书名称<i class="layui-icon layui-icon-tips field-tips" data-tips="存入证书库时用于识别，留空则用主域名"></i></label>
                                        <div class="layui-input-block inline-form">
                                            <input type="text" id="certName" class="layui-input w-220" placeholder="留空用主域名" maxlength="100" autocomplete="off">
                                            <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCertSave" data-permission="cmspro.vhost.site.operate">存入证书库</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="pane-foot">
                                    <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveSsl" data-permission="cmspro.vhost.site.operate">
                                        <i class="layui-icon layui-icon-ok"></i> 保存证书
                                    </button>
                                </div>
                            </div>

                            <div class="layui-tab-item">
                                <div class="hint"><i class="fa fa-info-circle"></i> 证书库只保存手动粘贴的证书，不自动申请续签；删除证书库记录不会移除已部署到站点的副本。</div>
                                <table class="tbl">
                                    <thead>
                                        <tr>
                                            <th style="width:30%;">域名</th>
                                            <th style="width:16%;">品牌</th>
                                            <th style="width:18%;">到期</th>
                                            <th>操作</th>
                                        </tr>
                                    </thead>
                                    <tbody id="certBody">
                                        <tr><td colspan="4" class="empty">加载中...</td></tr>
                                    </tbody>
                                </table>
                                <div class="row-actions">
                                    <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnCertRefresh">
                                        <i class="layui-icon layui-icon-refresh"></i> 刷新证书库
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 防盗链 --}}
            <div class="pane" id="paneHotlink">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 对图片、脚本、样式等静态资源做 Referer 校验；许可域名留空表示只允许本站域名访问。响应资源可选 404（推荐，不暴露资源存在）、403 或跳转图片地址。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">启用防盗链</label>
                            <div class="layui-input-block switch-line">
                                <input type="checkbox" id="swHotlink" lay-skin="switch" lay-text="开启|关闭">
                                <span class="desc">关闭后不生成 valid_referers 校验</span>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">URL后缀<i class="layui-icon layui-icon-tips field-tips" data-tips="需要保护的静态资源后缀，逗号分隔，不带点"></i></label>
                            <div class="layui-input-block">
                                <input type="text" id="hkExts" class="layui-input" style="max-width:520px;" placeholder="jpg,jpeg,gif,png,js,css" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item layui-form-text">
                            <label class="layui-form-label">许可域名<i class="layui-icon layui-icon-tips field-tips" data-tips="允许引用本站资源的域名，每行一个；支持 *.example.com 通配"></i></label>
                            <div class="layui-input-block">
                                <textarea id="hkDomains" class="code-area" style="height:120px;" placeholder="每行一个，例如：&#10;example.com&#10;*.example.com" spellcheck="false"></textarea>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">响应资源<i class="layui-icon layui-icon-tips field-tips" data-tips="命中盗链时返回的内容：404、403 或一张提示图片地址"></i></label>
                            <div class="layui-input-block inline-form">
                                <select id="hkReturnMode" class="w-180" lay-filter="hkReturnMode">
                                    <option value="404">返回 404</option>
                                    <option value="403">返回 403</option>
                                    <option value="custom">跳转图片地址</option>
                                </select>
                                <input type="text" id="hkReturnUrl" class="layui-input w-320" placeholder="https://example.com/hotlink.png" autocomplete="off" style="display:none;">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">空Referer<i class="layui-icon layui-icon-tips field-tips" data-tips="允许浏览器直接打开资源（Referer 为空）时正常访问"></i></label>
                            <div class="layui-input-block switch-line">
                                <input type="checkbox" id="swEmptyRef" lay-skin="switch" lay-text="允许|拒绝">
                                <span class="desc">允许空 HTTP_REFERER（推荐开启，避免用户直接打开图片被拦）</span>
                            </div>
                        </div>
                        <div class="pane-foot">
                            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnSaveHotlink" data-permission="cmspro.vhost.site.operate">
                                <i class="layui-icon layui-icon-ok"></i> 保存防盗链
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 网站日志 --}}
            <div class="pane" id="paneLogs">
                <div class="card">
                    <div class="hint"><i class="fa fa-info-circle"></i> 读取日志文件末尾若干行，可在结果内按关键字过滤；大文件只取尾部，不会整文件下载到内存。</div>
                    <div class="layui-form">
                        <div class="layui-form-item">
                            <label class="layui-form-label">日志类型</label>
                            <div class="layui-input-block inline-form">
                                <select id="logType" class="w-180" lay-filter="logType">
                                    <option value="access">响应日志</option>
                                    <option value="error">错误日志</option>
                                </select>
                                <select id="logTail" class="w-120" lay-filter="logTail">
                                    <option value="100">末尾 100 行</option>
                                    <option value="200" selected>末尾 200 行</option>
                                    <option value="500">末尾 500 行</option>
                                    <option value="1000">末尾 1000 行</option>
                                    <option value="2000">末尾 2000 行</option>
                                </select>
                                <input type="text" id="logKeyword" class="layui-input w-220" placeholder="关键字过滤（可选）" autocomplete="off">
                                <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" id="btnLogQuery">
                                    <i class="layui-icon layui-icon-search"></i> 查询
                                </button>
                                <button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnLogDownload">
                                    <i class="layui-icon layui-icon-download-circle"></i> 下载日志
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="log-meta" id="logPath">日志路径：-</div>
                    <pre id="logArea" class="log-area">加载中...</pre>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery', 'element'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery, element = layui.element;

    var SITE_ID = {{ (int) ($site['id'] ?? 0) }};
    var IS_MAIN = SITE_ID === 0;
    var PRIMARY = String(@json($site['name'] ?? '')).toLowerCase();
    var API = '/admin/cmspro/vhost/api';
    var BASE = API + '/sites/' + SITE_ID;

    var settings = {};
    var domains = [];      // [{domain, port}]
    var bindings = [];     // [{domain, dir, port, rewrite}]
    var certs = [];
    var templates = [];
    var busy = false;

    // 面板内置默认值（Windows / Linux 生成器一致：index 三件套；防盗链后缀与面板内置清单一致）
    var DEFAULT_DOCS = ['index.php', 'index.html', 'index.htm'];
    var HOTLINK_DEFAULT_EXTS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico', 'css', 'js', 'woff2'];

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function num(v, d) {
        var n = parseInt(v, 10);
        return isNaN(n) ? d : n;
    }

    function okMsg(text) { layer.msg(text, { icon: 1, time: 1500 }); }
    function badMsg(text) { layer.msg(text, { icon: 2, time: 3000 }); }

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

    function errMsg(xhr) {
        if (xhr.status === 401) { return; }
        var msg = '请求失败';
        try {
            var body = JSON.parse(xhr.responseText) || {};
            msg = body.message || (body.errors ? Object.values(body.errors)[0][0] : msg);
        } catch (e) {}
        badMsg(msg);
    }

    function request(method, url, payload, done) {
        if (busy) { return; }
        busy = true;
        var idx = layer.load(2);
        $.ajax({
            url: url,
            type: method,
            dataType: 'json',
            contentType: 'application/json',
            data: payload === undefined ? undefined : JSON.stringify(payload),
            success: function (res) {
                layer.close(idx);
                if (res && res.code === 0) {
                    if (done) { done(res.data, res); }
                } else {
                    badMsg((res && res.message) || '操作失败');
                }
            },
            error: function (xhr) { layer.close(idx); errMsg(xhr); },
            complete: function () { busy = false; }
        });
    }

    function setSwitch(id, on) {
        $('#' + id).prop('checked', !!on);
    }

    function downloadText(name, text) {
        var blob = new Blob([text], { type: 'application/x-pem-file' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        setTimeout(function () { URL.revokeObjectURL(url); a.remove(); }, 500);
    }

    // ── 左侧导航 ──
    $('.site-nav a').on('click', function () {
        var pane = $(this).data('pane');
        $('.site-nav a').removeClass('active');
        $(this).addClass('active');
        $('.pane').removeClass('active');
        $('#pane' + pane.charAt(0).toUpperCase() + pane.slice(1)).addClass('active');
        refreshPane(pane);
    });

    // 进入这些分区时重新拉面板最新数据：
    // 伪静态模板、默认文档、站点配置都来自磁盘/面板状态，页面打开时的缓存可能已经过期。
    function refreshPane(pane) {
        if (pane === 'logs') { loadLogs(); return; }
        var needs = { subdir: 1, rewrite: 1, default: 1, config: 1, ssl: 1 };
        if (!needs[pane]) { return; }

        $.get(BASE + '/detail', function (res) {
            if (!res || res.code !== 0 || !res.data) { return; }
            var d = res.data;
            settings = d.settings || {};

            if (pane === 'subdir') {
                renderDomains(d.domainPorts || []);
                bindings = settings.bindings || [];
                renderBindings();
            } else if (pane === 'rewrite') {
                fillRewrite(d);
                loadTemplates();
            } else if (pane === 'default') {
                fillDefaultDocs(d);
            } else if (pane === 'config') {
                fillConfig(d);
            } else if (pane === 'ssl') {
                fillSsl(d, true);
                loadCerts();
            }
        }).fail(function () {
            // 读取失败保留当前内容，不打断正在编辑的表单
        });
    }

    // ── 详情加载 ──
    function loadDetail() {
        $.get(BASE + '/detail', function (res) {
            if (!res || res.code !== 0 || !res.data) {
                badMsg((res && res.message) || '站点信息读取失败');
                return;
            }
            var d = res.data;
            settings = d.settings || {};
            bindings = settings.bindings || [];

            renderDomains(d.domainPorts || []);
            renderBindings();
            fillSettings(d);
            fillRewrite(d);
            fillSsl(d);
            fillConfig(d);
            loadBindingDirs();

            var shown = 0;
            (d.warnings || []).forEach(function (msg) {
                if (shown < 2) { layer.msg(msg, { icon: 0, time: 3500 }); }
                shown++;
            });
        }).fail(errMsg);
    }

    // ── 域名管理 ──
    function normalizeDomains(list) {
        var out = [], seen = {};
        function push(domain, port) {
            domain = String(domain || '').trim().toLowerCase();
            if (domain === '' || seen[domain]) { return; }
            seen[domain] = true;
            port = num(port, 80);
            out.push({ domain: domain, port: port > 0 && port <= 65535 ? port : 80 });
        }

        push(PRIMARY, 80);
        (list || []).forEach(function (row) {
            if (!row) { return; }
            if (typeof row === 'string') { push(row, 80); return; }
            push(row.domain || row.name || '', row.port);
        });
        // 主域名端口以列表中返回的值为准
        for (var i = 0; i < out.length; i++) {
            if (out[i].domain === PRIMARY) {
                var p = num(out[i].port, 80);
                out.splice(i, 1);
                out.unshift({ domain: PRIMARY, port: p });
                break;
            }
        }
        return out;
    }

    function renderDomains(list) {
        domains = normalizeDomains(list);

        var html = '';
        domains.forEach(function (row, idx) {
            html += '<tr data-idx="' + idx + '">'
                + '<td><input class="cell dom" value="' + esc(row.domain) + '"' + (idx === 0 ? ' readonly' : '') + '>'
                + (idx === 0 ? '<span class="tag-main">主域名</span>' : '') + '</td>'
                + '<td><input class="cell port" type="number" min="1" max="65535" value="' + row.port + '"' + (IS_MAIN ? ' disabled' : '') + '></td>'
                + '<td class="op">' + (idx === 0 ? '<span>固定</span>' : '<a class="danger" data-act="del-domain">删除</a>') + '</td>'
                + '</tr>';
        });
        if (html === '') {
            html = '<tr><td colspan="3" class="empty">暂无域名</td></tr>';
        }
        $('#domainBody').html(html);
        $('#mainDomainHint').toggle(IS_MAIN);
        renderBindDomains();
    }

    $('#domainBody').on('input', 'input.dom', function () {
        var idx = num($(this).closest('tr').data('idx'), -1);
        if (idx < 0 || !domains[idx]) { return; }
        domains[idx].domain = $.trim($(this).val()).toLowerCase();
    }).on('input', 'input.port', function () {
        var idx = num($(this).closest('tr').data('idx'), -1);
        if (idx < 0 || !domains[idx]) { return; }
        domains[idx].port = num($(this).val(), 80);
    }).on('click', 'a[data-act="del-domain"]', function () {
        var idx = num($(this).closest('tr').data('idx'), -1);
        if (idx <= 0) { return; }
        domains.splice(idx, 1);
        renderDomains(domains);
    });

    $('#btnDomainBulk').on('click', function () {
        var lines = String($('#domainBulk').val() || '').split(/[\r\n,;\s]+/);
        var added = 0;
        lines.forEach(function (line) {
            line = $.trim(line);
            if (line === '') { return; }
            var m = line.match(/^([A-Za-z0-9*._-]+)(?::(\d{1,5}))?$/);
            if (!m) {
                layer.msg('无法识别的域名：' + line, { icon: 0, time: 2500 });
                return;
            }
            var domain = m[1].toLowerCase();
            var port = m[2] ? num(m[2], 80) : 80;
            if (port < 1 || port > 65535) {
                layer.msg('端口非法：' + line, { icon: 0, time: 2500 });
                return;
            }
            var exists = domains.some(function (d) { return d.domain === domain; });
            if (exists) { return; }
            domains.push({ domain: domain, port: port });
            added++;
        });
        $('#domainBulk').val('');
        renderDomains(domains);
        okMsg(added > 0 ? ('已添加 ' + added + ' 个域名') : '没有新增域名');
    });

    $('#btnSaveDomains').on('click', function () {
        if (IS_MAIN) {
            layer.msg('系统主站域名由「站点设置」管理，此处不能修改', { icon: 0, time: 2500 });
            return;
        }
        var payload = [];
        var seen = {};
        var bad = '';
        domains.forEach(function (row) {
            var domain = $.trim(row.domain || '').toLowerCase();
            var port = num(row.port, 80);
            if (!/^[a-z0-9*._-]+$/.test(domain)) { bad = '域名格式不正确：' + domain; return; }
            if (port < 1 || port > 65535) { bad = '端口需在 1-65535：' + domain; return; }
            if (seen[domain]) { return; }
            seen[domain] = true;
            payload.push({ domain: domain, port: port });
        });
        if (bad) { badMsg(bad); return; }
        if (payload.length === 0) { badMsg('至少保留一个域名'); return; }

        request('POST', BASE + '/settings', { domains: payload }, function () {
            okMsg('域名已保存');
            loadDetail();
        });
    });

    // ── 子目录绑定 ──
    // 绑定域名是「可选可填」的组合：datalist 提供站点已有域名（含端口提示），
    // 用户也可以直接输入一个未在域名管理里登记的子域名，交给面板生成独立 server 块。
    function renderBindDomains() {
        var html = domains.map(function (d) {
            var label = d.domain + (d.port !== 80 ? (':' + d.port) : '');
            return '<option value="' + esc(d.domain) + '">' + esc(label) + '</option>';
        }).join('');
        $('#bindDomainList').html(html);
        if (!$('#bindPort').val()) { $('#bindPort').val(80); }
    }

    function syncBindPort() {
        var selected = $.trim(String($('#bindDomain').val() || '')).toLowerCase();
        for (var i = 0; i < domains.length; i++) {
            if (domains[i].domain === selected) {
                $('#bindPort').val(domains[i].port || 80);
                return;
            }
        }
    }

    // 输入框不是 layui select，原生 change 在选中 datalist 项/失焦时都会触发
    $('#bindDomain').on('change', syncBindPort);

    function renderBindings() {
        var html = '';
        bindings.forEach(function (b, idx) {
            html += '<tr data-idx="' + idx + '">'
                + '<td class="mono">' + esc(b.domain) + '</td>'
                + '<td>' + (num(b.port, 80) || 80) + '</td>'
                + '<td class="mono">/' + esc(b.dir) + '</td>'
                + '<td class="op">'
                + '<a data-act="bind-rewrite"' + (hasPerm() ? '' : ' style="display:none;"') + '>伪静态</a>'
                + '<a class="danger" data-act="bind-del"' + (hasPerm() ? '' : ' style="display:none;"') + '>删除</a>'
                + '</td></tr>';
        });
        if (html === '') {
            html = '<tr><td colspan="4" class="empty">暂无子目录绑定</td></tr>';
        }
        $('#bindBody').html(html);
    }

    function hasPerm() {
        return typeof window.hasPermission !== 'function' || window.hasPermission('cmspro.vhost.site.operate');
    }

    $('#btnBindAdd').on('click', function () {
        var domain = $.trim(String($('#bindDomain').val() || '')).toLowerCase();
        var dir = $.trim(String($('#bindDir').val() || '')).replace(/^\/+|\/+$/g, '');
        var port = num($('#bindPort').val(), 80);
        if (domain === '') { badMsg('请选择或输入绑定域名'); return; }
        if (!/^[a-z0-9*._-]+$/.test(domain)) { badMsg('域名只能包含字母、数字、点、连字符与 *'); return; }
        if (dir === '') { badMsg('请填写子目录'); return; }
        if (dir.indexOf('..') >= 0) { badMsg('子目录不能包含 ..'); return; }
        if (port < 1 || port > 65535) { badMsg('端口需在 1-65535'); return; }

        request('POST', BASE + '/dir-bindings/update', { op: 'add', domain: domain, dir: dir, port: port }, function () {
            okMsg('子目录绑定已添加');
            $('#bindDir').val('');
            loadDetail();
        });
    });

    $('#bindBody').on('click', 'a[data-act="bind-del"]', function () {
        var idx = num($(this).closest('tr').data('idx'), -1);
        if (idx < 0 || !bindings[idx]) { return; }
        var b = bindings[idx];
        layer.confirm('删除绑定 ' + esc(b.domain) + ' → /' + esc(b.dir) + '？该域名的独立伪静态文件也会一并删除。', {
            title: '删除子目录绑定', btn: ['删除', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', BASE + '/dir-bindings/update', { op: 'delete', domain: b.domain, dir: b.dir }, function () {
                okMsg('子目录绑定已删除');
                loadDetail();
            });
        });
    });

    $('#bindBody').on('click', 'a[data-act="bind-rewrite"]', function () {
        var idx = num($(this).closest('tr').data('idx'), -1);
        if (idx < 0 || !bindings[idx]) { return; }
        var b = bindings[idx];
        var html = '<div style="padding:14px 16px;">'
            + '<div style="font-size:12px;color:#8a8f99;margin-bottom:8px;">' + esc(b.domain) + ' → /' + esc(b.dir) + '</div>'
            + '<div class="layui-form" style="margin-bottom:10px;">'
            + '<div class="layui-form-item" style="margin-bottom:0;">'
            + '<label class="layui-form-label">模板</label>'
            + '<div class="layui-input-block" style="margin-left:80px;">'
            + '<div class="inline-form">'
            + '<select id="bindTpl" style="width:260px;"></select>'
            + '<button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="btnBindTplApply">应用模板</button>'
            + '</div></div></div></div>'
            + '<textarea id="bindRewriteArea" class="code-area" style="height:280px;" spellcheck="false"></textarea>'
            + '</div>';
        layer.open({
            type: 1, title: '子目录伪静态', area: ['720px', '520px'], maxmin: true, shadeClose: false,
            content: html,
            btn: ['保存', '取消'],
            success: function () {
                $('#bindRewriteArea').val(b.rewrite || '');
                ensureTemplates(function () {
                    $('#bindTpl').html(templateOptionsHtml(''));
                    form.render('select');
                });
                $('#btnBindTplApply').on('click', function () {
                    applyTemplateToArea($('#bindTpl').val(), $('#bindRewriteArea'), false);
                });
            },
            yes: function (i) {
                var val = String($('#bindRewriteArea').val() || '');
                request('POST', BASE + '/dir-bindings/update', {
                    op: 'update', domain: b.domain, dir: b.dir, port: num(b.port, 80), rewrite: val
                }, function () {
                    layer.close(i);
                    okMsg('子目录伪静态已保存');
                    loadDetail();
                });
            }
        });
    });

    // ── 网站目录 / 流量限制 / 默认文档 / 防盗链 通用设置 ──
    function fillSettings(d) {
        var s = settings || {};
        var site = d.site || {};

        $('#fPath').val(s.path || site.path || '');
        $('#fRunPath').val(s.runPath || site.run_path || '/');
        setSwitch('swBasedir', s.openBasedir !== false);
        setSwitch('swAccessLog', s.accessLog !== false);
        if (IS_MAIN) {
            $('#fPath, #fRunPath, #btnSavePath, #btnSaveRunPath').prop('disabled', true);
            $('#dirMainHint').show();
        }

        var limit = s.limit || {};
        setSwitch('swLimit', !!limit.enabled);
        $('#fConn').val(num(limit.conn, 0));
        $('#fRate').val(num(limit.rateKb, 0));
        $('#fTimeout').val(num(limit.timeout, 0));

        fillDefaultDocs(d);
        fillHotlink(d);

        form.render('checkbox');
        form.render('select');
    }

    // 默认文档：面板未自定义（defaultDocs 为空）时回填内置三件套，
    // 避免打开这个 Tab 是一片空白、让人误以为没有默认值。
    function fillDefaultDocs(d) {
        var docs = ((d.settings || {}).defaultDocs || []).filter(function (v) {
            return String(v || '').trim() !== '';
        });
        $('#defaultDocsArea').val((docs.length ? docs : DEFAULT_DOCS).join('\n'));
    }

    // 防盗链：首次打开（从未保存过）时回填预设后缀 + 域名管理里的全部域名；
    // 保存过的站点按面板返回值展示，用户清空后不会又被自动填满。
    function fillHotlink(d) {
        var hot = ((d.settings || {}).hotlink) || {};
        setSwitch('swHotlink', !!hot.enabled);
        setSwitch('swEmptyRef', !!hot.emptyRef);

        var exts = (hot.exts || []).map(function (v) {
            return String(v || '').replace(/^\./, '').toLowerCase();
        }).filter(function (v) { return v !== ''; });
        var list = (hot.domains || []).map(function (v) {
            return String(v || '').trim().toLowerCase();
        }).filter(function (v) { return v !== ''; });

        if (!exts.length && !list.length) {
            exts = HOTLINK_DEFAULT_EXTS.slice();
            list = domains.map(function (x) { return x.domain; });
        }

        $('#hkExts').val(exts.join(','));
        $('#hkDomains').val(list.join('\n'));

        var ret = String(hot.return || '');
        if (ret === '403' || ret === '404') {
            $('#hkReturnMode').val(ret);
            $('#hkReturnUrl').val('').hide();
        } else if (ret) {
            $('#hkReturnMode').val('custom');
            $('#hkReturnUrl').val(ret).show();
        } else {
            $('#hkReturnMode').val('404');
            $('#hkReturnUrl').val('').hide();
        }

        form.render('checkbox');
        form.render('select');
    }

    form.on('select(hkReturnMode)', function () {
        $('#hkReturnUrl').toggle(String($('#hkReturnMode').val()) === 'custom');
    });

    $('#btnSavePath').on('click', function () {
        if (IS_MAIN) { return; }
        var path = $.trim(String($('#fPath').val() || ''));
        if (path === '') { badMsg('网站目录不能为空'); return; }
        request('POST', BASE + '/settings', { path: path }, function () {
            okMsg('网站目录已保存');
            loadDetail();
        });
    });

    $('#btnSaveRunPath').on('click', function () {
        if (IS_MAIN) { return; }
        var runPath = $.trim(String($('#fRunPath').val() || '/')) || '/';
        if (runPath.indexOf('..') >= 0) { badMsg('运行目录不能包含 ..'); return; }
        request('POST', BASE + '/settings', { runPath: runPath }, function () {
            okMsg('运行目录已保存');
            loadDetail();
        });
    });

    $('#btnSaveDir').on('click', function () {
        var payload = {
            openBasedir: $('#swBasedir').prop('checked'),
            accessLog: $('#swAccessLog').prop('checked')
        };
        request('POST', BASE + '/settings', payload, function () {
            okMsg('目录设置已保存');
            loadDetail();
        });
    });

    $('#btnSaveLimit').on('click', function () {
        var conn = num($('#fConn').val(), 0);
        var rate = num($('#fRate').val(), 0);
        var timeout = num($('#fTimeout').val(), 0);
        if (conn < 0 || conn > 100000) { badMsg('并发数需在 0-100000 之间'); return; }
        if (rate < 0 || rate > 10240000) { badMsg('流量上限超出允许范围'); return; }
        if (timeout < 0 || timeout > 3600) { badMsg('超时需在 0-3600 秒之间'); return; }

        request('POST', BASE + '/settings', {
            limit: { enabled: $('#swLimit').prop('checked'), conn: conn, rateKb: rate, timeout: timeout }
        }, function () {
            okMsg('流量限制已保存');
            loadDetail();
        });
    });

    $('#btnSaveDefault').on('click', function () {
        var docs = String($('#defaultDocsArea').val() || '').split(/[\r\n,;\s]+/).filter(function (v) { return v !== ''; });
        request('POST', BASE + '/settings', { defaultDocs: docs }, function () {
            okMsg('默认文档已保存');
            loadDetail();
        });
    });

    $('#btnSaveHotlink').on('click', function () {
        var mode = String($('#hkReturnMode').val() || '404');
        var ret = mode === 'custom' ? $.trim(String($('#hkReturnUrl').val() || '')) : mode;
        if (mode === 'custom' && ret === '') { badMsg('请填写跳转图片地址'); return; }

        var exts = String($('#hkExts').val() || '').split(/[,\s;]+/).map(function (v) {
            return v.replace(/^\./, '').toLowerCase();
        }).filter(function (v) { return v !== ''; });
        var list = String($('#hkDomains').val() || '').split(/[\r\n,;\s]+/).filter(function (v) { return v !== ''; });

        request('POST', BASE + '/settings', {
            hotlink: {
                enabled: $('#swHotlink').prop('checked'),
                exts: exts,
                domains: list,
                emptyRef: $('#swEmptyRef').prop('checked'),
                return: ret
            }
        }, function () {
            okMsg('防盗链设置已保存');
            loadDetail();
        });
    });

    // ── 伪静态 ──
    function fillRewrite(d) {
        $('#rewriteArea').val(d.rewrite || '');
    }

    function loadTemplates() {
        var current = String($('#rewriteTpl').val() || '');
        $.get(API + '/rewrite-templates', function (res) {
            if (!res || res.code !== 0) { return; }
            templates = res.data.items || [];
            $('#rewriteTpl').html(templateOptionsHtml(current));
            // 保持原选择，避免刷新列表时把用户刚选的模板清掉
            if (current && findTemplate(current)) { $('#rewriteTpl').val(current); }
            form.render('select');
            updateTemplateDeleteState();
        });
    }

    function templateOptionsHtml(selected) {
        var builtin = '', custom = '';
        templates.forEach(function (t) {
            var opt = '<option value="' + esc(t.name) + '">' + esc(t.label || t.name) + '</option>';
            if (t.custom) { custom += opt; } else { builtin += opt; }
        });
        var html = '<option value="">— 选择模板 —</option>';
        if (builtin) { html += '<optgroup label="内置模板">' + builtin + '</optgroup>'; }
        if (custom) { html += '<optgroup label="已另存模板">' + custom + '</optgroup>'; }
        return html;
    }

    function updateTemplateDeleteState() {
        var tpl = findTemplate(String($('#rewriteTpl').val() || ''));
        var $btn = $('#btnTplDelete');
        if (!tpl || !tpl.custom) {
            $btn.addClass('layui-btn-disabled').prop('disabled', true);
            $btn.attr('title', tpl && !tpl.custom ? '内置模板不可删除' : '请先选择模板');
        } else {
            $btn.removeClass('layui-btn-disabled').prop('disabled', false).removeAttr('title');
        }
    }

    function ensureTemplates(done) {
        if (templates.length) { done(); return; }
        $.get(API + '/rewrite-templates', function (res) {
            if (res && res.code === 0) { templates = res.data.items || []; }
            done();
        }).fail(function () { done(); });
    }

    function findTemplate(name) {
        for (var i = 0; i < templates.length; i++) {
            if (templates[i].name === name) { return templates[i]; }
        }
        return null;
    }

    // 每次选择/应用模板都重新拉一次模板列表（另存模板直接读磁盘），
    // 保证拿到的是最新文件内容，而不是页面打开时的缓存。
    function applyTemplateToArea(name, $area, saveHint) {
        name = String(name || '');
        if (!name) { return; }
        $.get(API + '/rewrite-templates', function (res) {
            if (!res || res.code !== 0) {
                badMsg((res && res.message) || '模板读取失败');
                return;
            }
            templates = res.data.items || [];
            var tpl = findTemplate(name);
            if (!tpl) {
                badMsg('模板不存在或已被删除');
                loadTemplates();
                return;
            }
            $area.val(tpl.content || '');
            var text = '已加载模板「' + (tpl.label || tpl.name) + '」';
            if (saveHint) { text += '，点「保存伪静态」后生效'; }
            layer.msg(text, { icon: 1, time: 2200 });
        }).fail(errMsg);
    }

    function applyTemplate(name) {
        applyTemplateToArea(name, $('#rewriteArea'), true);
    }

    form.on('select(rewriteTpl)', function (data) {
        applyTemplate(String(data.value || ''));
        updateTemplateDeleteState();
    });

    form.on('select(bindTpl)', function (data) {
        if ($('#bindRewriteArea').length) {
            applyTemplateToArea(String(data.value || ''), $('#bindRewriteArea'), false);
        }
    });

    $('#btnTplApply').on('click', function () {
        var name = String($('#rewriteTpl').val() || '');
        if (!name) { layer.msg('请先选择一个模板', { icon: 0 }); return; }
        applyTemplate(name);
    });

    $('#btnTplDelete').on('click', function () {
        var tpl = findTemplate(String($('#rewriteTpl').val() || ''));
        if (!tpl) { layer.msg('请先选择一个模板', { icon: 0 }); return; }
        if (!tpl.custom) { layer.msg('内置模板不可删除', { icon: 0 }); return; }
        layer.confirm('删除模板「' + esc(tpl.label || tpl.name) + '」？已使用该模板保存过的站点伪静态不受影响。', {
            title: '删除模板', btn: ['删除', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', API + '/rewrite-templates/delete', { name: tpl.name }, function () {
                okMsg('模板已删除');
                loadTemplates();
            });
        });
    });

    $('#btnTplSaveAs').on('click', function () {
        var name = $.trim(String($('#tplName').val() || ''));
        var content = String($('#rewriteArea').val() || '');
        if (name === '') { badMsg('请填写模板名称'); return; }
        if ($.trim(content) === '') { badMsg('编辑框内容为空，没有可保存的模板'); return; }

        request('POST', API + '/rewrite-templates', { name: name, content: content }, function (data) {
            okMsg('模板已另存');
            $('#tplName').val('');
            loadTemplates();
        });
    });

    $('#btnSaveRewrite').on('click', function () {
        request('POST', BASE + '/rewrite', { rule: String($('#rewriteArea').val() || '') }, function () {
            okMsg('伪静态已保存');
        });
    });

    // ── 配置文件 ──
    function fillConfig(d) {
        $('#configArea').val(d.config || '');
        if (!IS_MAIN && !d.config) {
            $('#configHint').text('面板未返回配置文件内容（可能面板版本低于 1.1.2）。').show();
        } else {
            $('#configHint').hide();
        }
    }

    $('#btnReloadConfig').on('click', function () {
        $.get(BASE + '/detail', function (res) {
            if (!res || res.code !== 0 || !res.data) { badMsg('读取失败'); return; }
            fillConfig(res.data);
            okMsg('已重新读取');
        }).fail(errMsg);
    });

    $('#btnSaveConfig').on('click', function () {
        var content = String($('#configArea').val() || '');
        if ($.trim(content) === '') { badMsg('配置内容不能为空'); return; }
        layer.confirm('保存后立即执行 nginx -t 并重载；校验失败会自动回滚。继续？', {
            title: '保存站点配置', btn: ['保存', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', BASE + '/config', { content: content }, function () {
                okMsg('配置已保存并重载');
            });
        });
    });

    // ── SSL ──
    function fillSsl(d, keepPasted) {
        var ssl = d.ssl || {};
        var info = d.sslInfo || {};

        $('#sslStatus').html('证书状态：<b>' + (ssl.status ? '已配置' : '未配置') + '</b>');
        // 切换分区刷新时保留用户已粘贴但未保存的证书/私钥，避免直接覆盖输入
        if (!keepPasted || !String($('#certInput').val() || '').trim()) {
            $('#certInput').val(ssl.cert || '');
        }
        if (!keepPasted || !String($('#keyInput').val() || '').trim()) {
            $('#keyInput').val(ssl.key || '');
        }
        setSwitch('swForceHttps', (settings || {}).forceHttps === true);
        form.render('checkbox');

        var rows = '';
        if (info.subject || info.issuer || info.to) {
            rows += '<div><div class="k">证书主体</div><div class="v mono">' + esc(info.subject || '-') + '</div></div>';
            rows += '<div><div class="k">颁发者</div><div class="v">' + esc(info.issuer || '-') + '</div></div>';
            rows += '<div><div class="k">有效期</div><div class="v">' + esc(info.from || '-') + ' ~ ' + esc(info.to || '-') + '</div></div>';
            rows += '<div><div class="k">剩余天数</div><div class="v">' + (info.days > 0 ? (info.days + ' 天') : (info.days === 0 ? '今天到期' : '已过期或未解析')) + '</div></div>';
        } else if (ssl.status) {
            rows = '<div><div class="k">证书信息</div><div class="v">已部署，但无法解析证书内容（可能不是标准 PEM）</div></div>';
        } else {
            rows = '<div><div class="k">证书信息</div><div class="v" style="color:#8a8f99;">尚未部署证书</div></div>';
        }
        $('#sslInfo').html(rows);

        if (!ssl.status) {
            $('#swForceHttps').prop('checked', false);
            form.render('checkbox');
        }
        if (!$('#certName').val()) { $('#certName').val(PRIMARY); }
    }

    function loadCerts() {
        $.get(API + '/certs', function (res) {
            if (!res || res.code !== 0) {
                $('#certBody').html('<tr><td colspan="4" class="empty">证书库读取失败</td></tr>');
                return;
            }
            certs = res.data.items || [];
            renderCerts();
        }).fail(errMsg);
    }

    // SSL 三个子标签：切到「证书库」时重新拉全局证书列表
    element.on('tab(sslTab)', function (data) {
        if (data.index === 2) { loadCerts(); }
    });

    function renderCerts() {
        var html = '';
        certs.forEach(function (c) {
            var domainsText = (c.domains || []).join(', ') || c.name || '-';
            html += '<tr>'
                + '<td class="mono">' + esc(domainsText) + '</td>'
                + '<td>' + esc(c.brand || '手动') + '</td>'
                + '<td>' + esc(c.notAfter || '-') + '</td>'
                + '<td class="op">'
                + '<a data-act="cert-deploy" data-id="' + (c.id || 0) + '"' + (hasPerm() ? '' : ' style="display:none;"') + '>部署</a>'
                + '<a href="' + API + '/certs/' + (c.id || 0) + '/download?type=cert">下载</a>'
                + '<a class="danger" data-act="cert-del" data-id="' + (c.id || 0) + '"' + (hasPerm() ? '' : ' style="display:none;"') + '>删除</a>'
                + '</td></tr>';
        });
        if (html === '') { html = '<tr><td colspan="4" class="empty">证书库为空，可在上方「存入证书库」</td></tr>'; }
        $('#certBody').html(html);
    }

    $('#certBody').on('click', 'a[data-act="cert-deploy"]', function () {
        var id = num($(this).data('id'), 0);
        if (!id) { return; }
        layer.confirm('把该证书部署到当前站点并启用 HTTPS？会覆盖站点现有证书文件。', {
            title: '部署证书', btn: ['部署', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', API + '/certs/' + id + '/deploy', { siteid: SITE_ID }, function () {
                okMsg('证书已部署');
                loadDetail();
            });
        });
    }).on('click', 'a[data-act="cert-del"]', function () {
        var id = num($(this).data('id'), 0);
        if (!id) { return; }
        layer.confirm('从证书库删除该证书？已部署到站点的副本不会被移除。', {
            title: '删除证书', btn: ['删除', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', API + '/certs/' + id + '/delete', {}, function () {
                okMsg('证书已删除');
                loadCerts();
            });
        });
    });

    $('#btnCertRefresh').on('click', loadCerts);

    $('#btnCertSave').on('click', function () {
        var cert = $.trim(String($('#certInput').val() || ''));
        var key = $.trim(String($('#keyInput').val() || ''));
        if (!cert || !key) { badMsg('证书内容与私钥内容都必须填写'); return; }
        var name = $.trim(String($('#certName').val() || '')) || PRIMARY;

        request('POST', API + '/certs', { name: name, brand: '手动', cert: cert, key: key }, function () {
            okMsg('证书已存入证书库');
            loadCerts();
        });
    });

    $('#btnSaveForceHttps').on('click', function () {
        var on = $('#swForceHttps').prop('checked');
        request('POST', BASE + '/settings', { forceHttps: on }, function () {
            okMsg('强制 HTTPS 已' + (on ? '开启' : '关闭'));
            loadDetail();
        });
    });

    $('#btnSaveSsl').on('click', function () {
        var cert = $.trim(String($('#certInput').val() || ''));
        var key = $.trim(String($('#keyInput').val() || ''));
        if (!cert || !key) { badMsg('证书内容与私钥内容都必须填写'); return; }
        request('POST', BASE + '/ssl', { cert: cert, key: key }, function () {
            okMsg('SSL 证书已保存');
            loadDetail();
        });
    });

    $('#btnDownloadSsl').on('click', function () {
        var cert = String($('#certInput').val() || '');
        if ($.trim(cert) === '') { badMsg('当前没有可下载的证书'); return; }
        downloadText(PRIMARY + '.pem', cert);
    });

    $('#btnDisableSsl').on('click', function () {
        layer.confirm('关闭 SSL 会移除 443 监听与强制跳转，证书库记录保留，可随时重新部署。继续？', {
            title: '关闭 SSL', btn: ['关闭 SSL', '取消']
        }, function (i) {
            layer.close(i);
            request('POST', BASE + '/ssl/disable', {}, function () {
                okMsg('SSL 已关闭');
                loadDetail();
            });
        });
    });

    // ── 网站日志 ──
    function loadLogs() {
        var type = String($('#logType').val() || 'access');
        var tail = num($('#logTail').val(), 200);
        var keyword = $.trim(String($('#logKeyword').val() || ''));

        $('#logArea').text('加载中...');
        $.get(BASE + '/logs', { type: type, tail: tail, keyword: keyword }, function (res) {
            if (!res || res.code !== 0) {
                $('#logArea').text((res && res.message) || '日志读取失败');
                return;
            }
            var d = res.data || {};
            $('#logPath').text('日志路径：' + (d.path || '（面板未返回路径）') + (d.error ? ('（' + d.error + '）') : ''));
            var lines = d.lines || [];
            $('#logArea').text(lines.length ? lines.join('\n') : '（暂无日志记录）').data('loaded', true);
        }).fail(function (xhr) {
            $('#logArea').text('日志读取失败：' + ((xhr.responseJSON && xhr.responseJSON.message) || xhr.status));
        });
    }

    $('#btnLogQuery').on('click', loadLogs);
    // 切换日志类型/行数立即按新条件读取，不用再点「查询」
    form.on('select(logType)', function () { loadLogs(); });
    form.on('select(logTail)', function () { loadLogs(); });
    $('#btnLogDownload').on('click', function () {
        var type = String($('#logType').val() || 'access');
        window.open(BASE + '/logs/download?type=' + encodeURIComponent(type), '_blank');
    });

    // ── 初始化 ──
    element.render('tab');
    loadDetail();
    loadTemplates();
    loadCerts();

    // PHP 版本候选：面板已装版本；同时按面板系统切换伪静态提示
    $.get(API + '/sites/meta', function (res) {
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

    // ── 网站目录树选择器 ──
    var dirPicker = { selected: '', root: '', cache: {} };

    function dpJoin(base, name) {
        return String(base || '').replace(/[\\/]+$/, '') + '/' + name;
    }

    function dpParent(path) {
        var clean = String(path || '').replace(/[\\/]+$/, '');
        if (clean === '' || /^[A-Za-z]:$/.test(clean)) { return null; }
        var pos = Math.max(clean.lastIndexOf('/'), clean.lastIndexOf('\\'));
        if (pos <= 0) { return /^[A-Za-z]:$/.test(clean) ? clean + '/' : '/'; }
        var parent = clean.slice(0, pos);
        if (/^[A-Za-z]:$/.test(parent)) { parent += '/'; }
        return parent || '/';
    }

    function dpIsAbsolute(path) {
        path = String(path || '').trim();
        return path.charAt(0) === '/' || (/^[A-Za-z]:[\\/]/.test(path));
    }

    function dpNodeHtml(item, isParent) {
        var path = String(item.path || '');
        var name = isParent ? '..（上级目录）' : String(item.name || '');
        return '<div class="dp-node' + (isParent ? ' dp-parent' : '') + '" data-path="' + esc(path) + '" title="' + esc(path) + '">'
            + '<span class="dp-arrow"><i class="fa fa-caret-right"></i></span>'
            + '<i class="fa ' + (isParent ? 'fa-level-up' : 'fa-folder') + '"></i>'
            + '<span class="dp-name">' + esc(name) + '</span></div>'
            + '<div class="dp-children" data-child="' + esc(path) + '"></div>';
    }

    function dpRenderItems($container, data) {
        var html = '';
        if (data.parent) {
            html += dpNodeHtml({ path: data.parent, name: '..' }, true);
        }
        (data.items || []).forEach(function (item) {
            html += dpNodeHtml(item, false);
        });
        $container.html(html || '<div class="dp-empty">当前目录没有子目录</div>');
    }

    function dpLoad(path, $container, isRoot) {
        $container.html('<div class="dp-loading">目录读取中…</div>');
        $.get(BASE + '/browse-dirs', { path: path }, function (res) {
            if (!res || res.code !== 0 || !res.data) {
                $container.html('<div class="dp-empty">' + esc((res && res.message) || '目录读取失败') + '</div>');
                return;
            }
            dirPicker.cache[path] = res.data;
            dpRenderItems($container, res.data);
            if (isRoot) {
                dirPicker.root = res.data.path || path;
                $('#dpPath').val(dirPicker.root);
            }
        }).fail(function (xhr) {
            var msg = '目录读取失败';
            try { msg = JSON.parse(xhr.responseText).message || msg; } catch (e) {}
            $container.html('<div class="dp-empty">' + esc(msg) + '</div>');
        });
    }

    function dpNavigate(path) {
        path = String(path || '').trim();
        if (!dpIsAbsolute(path)) { layer.msg('请输入绝对目录路径', { icon: 0 }); return; }
        dirPicker.root = path;
        dirPicker.selected = path;
        $('#dpPath').val(path);
        $('#dpCurrent').html('当前选择：<b>' + esc(path) + '</b>');
        dpLoad(path, $('#dpTree'), true);
    }

    function openDirPicker() {
        var current = String($('#fPath').val() || '').trim();
        dirPicker.selected = current;
        dirPicker.root = current;
        dirPicker.cache = {};

        layer.open({
            type: 1,
            title: '选择网站目录',
            area: ['680px', '560px'],
            maxmin: true,
            shadeClose: false,
            content: '<div class="dir-picker">'
                + '<div class="dp-toolbar">'
                + '<input type="text" id="dpPath" class="layui-input" placeholder="输入绝对路径，如 /www/wwwroot 或 D:/www">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="dpGo">转到</button>'
                + '<button type="button" class="layui-btn layui-btn-primary" id="dpRefresh"><i class="fa fa-refresh"></i></button>'
                + '</div>'
                + '<div class="dp-tree" id="dpTree"><div class="dp-loading">正在打开目录…</div></div>'
                + '<div class="dp-current" id="dpCurrent">当前选择：<b>' + esc(current || '未选择') + '</b></div>'
                + '</div>',
            btn: ['选择此目录', '取消'],
            success: function () {
                if (current && dpIsAbsolute(current)) {
                    dpNavigate(current);
                } else {
                    $('#dpTree').html('<div class="dp-empty">请输入或选择一个绝对目录路径</div>');
                }

                $('#dpGo').on('click', function () { dpNavigate($('#dpPath').val()); });
                $('#dpPath').on('keydown', function (e) {
                    if (e.keyCode === 13) { e.preventDefault(); dpNavigate($(this).val()); }
                });
                $('#dpRefresh').on('click', function () {
                    delete dirPicker.cache[dirPicker.root];
                    dpNavigate(dirPicker.root || $('#dpPath').val());
                });

                $('#dpTree').on('click', '.dp-node', function (e) {
                    var $node = $(this);
                    var path = String($node.data('path') || '');
                    if (!path) { return; }

                    if ($(e.target).hasClass('dp-arrow') || $(e.target).closest('.dp-arrow').length) {
                        if ($node.hasClass('dp-parent')) { return; }
                        var $child = $node.next('.dp-children');
                        if ($node.hasClass('expanded')) {
                            $node.removeClass('expanded');
                            $child.hide();
                            return;
                        }
                        $node.addClass('expanded');
                        $child.show();
                        if (!$child.data('loaded')) {
                            $child.data('loaded', 1);
                            dpLoad(path, $child, false);
                        }
                        return;
                    }

                    if ($node.hasClass('dp-parent')) {
                        dpNavigate(path);
                        return;
                    }

                    $('#dpTree .dp-node.selected').removeClass('selected');
                    $node.addClass('selected');
                    dirPicker.selected = path;
                    $('#dpCurrent').html('当前选择：<b>' + esc(path) + '</b>');
                });

                $('#dpTree').on('dblclick', '.dp-node:not(.dp-parent)', function () {
                    $(this).find('.dp-arrow').trigger('click');
                });
            },
            yes: function (index) {
                if (!dirPicker.selected || !dpIsAbsolute(dirPicker.selected)) {
                    layer.msg('请先选择一个目录', { icon: 0 });
                    return;
                }
                $('#fPath').val(dirPicker.selected);
                layer.close(index);
                layer.msg('已选择目录，记得点击「保存目录」', { icon: 1, time: 1800 });
            }
        });
    }

    $('#btnPickPath').on('click', openDirPicker);

    // 运行目录 / 子目录候选：站点目录下的一级子目录（面板不可达时保留手动输入）
    function loadBindingDirs() {
        $.get(BASE + '/directories', function (res) {
            if (!res || res.code !== 0 || !res.data) { return; }
            var options = (res.data.items || []).map(function (it) {
                return '<option value="' + esc(it.name) + '">' + esc(it.title || it.name) + '</option>';
            }).join('');
            $('#runPathList').html(options);
            $('#dirList').html(options);
            if (res.data.warning) {
                layer.msg(res.data.warning, { icon: 0, time: 3000 });
            }
        });
    }

    $('#btnSaveBasic').on('click', function () {
        var php = $.trim(String($('#fPhp').val() || ''));
        if (!php) { badMsg('请填写 PHP 版本'); return; }
        if (!/^\d{2}$/.test(php)) { badMsg('PHP 版本需为两位编码，如 83'); return; }
        request('PUT', BASE, { php_version: php }, function () {
            okMsg('基本信息已保存');
        });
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
        if (busy) { return; }
        request('POST', BASE + '/database', {}, function () {
            layer.msg('数据库已创建', { icon: 1, time: 1200 }, function () { location.reload(); });
        });
    });

    // 重设密码：面板生成新密码并回传，关掉弹窗后刷新页面展示新值
    $('#btnResetDbPass').on('click', function () {
        if (busy) { return; }
        layer.confirm('重设后旧密码立即失效，站点 .env 会同步更新（若程序另有配置文件需手动改）。继续？', {
            title: '重设数据库密码',
            btn: ['重设', '取消']
        }, function (idx) {
            layer.close(idx);
            request('POST', BASE + '/database/reset', {}, function (data) {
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
            });
        });
    });

    form.render();
});
</script>
</body>
</html>
