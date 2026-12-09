<?php

namespace App\Apps\CmsproVhost\Services;

/**
 * 虚拟主机能力注册中心。
 *
 * 对外声明 CmsProPC 面板驱动的元信息与完整能力清单，CmsproSaas 等上层应用
 * 通过容器绑定 vhost.panel.drivers 查询并按 panel_name 分发；同时提供
 * client() 快速构造可调用的 API 客户端。
 */
class VhostCapability
{
    /** 面板类型标识（与 CmsproSaas Panel::PANEL_NAME_CMSPROPC 一致） */
    public const PANEL_NAME = 'cmspropc';

    /** 默认面板系统（CmsProPC 同时支持 Windows 与 Linux，接口 1:1） */
    public const PANEL_OS = 'windows';

    /** 支持的面板系统：Windows 与 Linux 提供完全相同的 /host/v1/* 接口 */
    public const PANEL_OS_LIST = ['windows', 'linux'];

    /** 默认接口地址（CmsProPC 控制面板常驻端口） */
    public const DEFAULT_API_URL = 'http://127.0.0.1:9502';

    /** 能力清单：能力名 => API 路径 */
    public const ENDPOINTS = [
        'ping' => '/host/v1/ping',
        'phpVersions' => '/host/v1/php/versions',
        'phpConfig' => '/host/v1/php/config',
        'phpCliPath' => '/host/v1/php/cli-path',
        'sitesPath' => '/host/v1/sites-path',
        'installedSoftNames' => '/host/v1/soft/installed',
        'serviceStatus' => '/host/v1/service/status',
        'startService' => '/host/v1/service/start',
        'adminService' => '/host/v1/service/admin',
        'siteList' => '/host/v1/site/list',
        'siteFind' => '/host/v1/site/find',
        'siteAdd' => '/host/v1/site/add',
        'siteDelete' => '/host/v1/site/delete',
        'siteStart' => '/host/v1/site/start',
        'siteStop' => '/host/v1/site/stop',
        'siteStopPage' => '/host/v1/site/stop-page',
        'siteInfo' => '/host/v1/site/info',
        'sitePhpVersion' => '/host/v1/site/php-version',
        'siteRunPath' => '/host/v1/site/run-path',
        'siteRewrite' => '/host/v1/site/rewrite',
        'siteDomains' => '/host/v1/site/domains',
        'siteDomainAdd' => '/host/v1/site/domain/add',
        'siteDomainDelete' => '/host/v1/site/domain/delete',
        'siteSsl' => '/host/v1/site/ssl',
        'siteConfig' => '/host/v1/site/config',
        'siteDirBindings' => '/host/v1/site/dir-bindings',
        'siteBackup' => '/host/v1/site/backup',
        // 站点级数据库（面板 api_version >= 3）：GET 查站点关联库，POST 建库/改密
        'siteDatabase' => '/host/v1/site/database',
        'backupLatest' => '/host/v1/backup/latest',
        'databaseAdd' => '/host/v1/database/add',
        'databaseFind' => '/host/v1/database/find',
        'databaseList' => '/host/v1/database/list',
        'databasePassword' => '/host/v1/database/password',
        'databaseDelete' => '/host/v1/database/delete',
        'databaseBackup' => '/host/v1/database/backup',
        'filesList' => '/host/v1/files/list',
        'filesRead' => '/host/v1/files/read',
        'filesSave' => '/host/v1/files/save',
        'filesCreateDir' => '/host/v1/files/create-dir',
        'filesDeleteDir' => '/host/v1/files/delete-dir',
        'filesDeleteFile' => '/host/v1/files/delete-file',
        'filesCopy' => '/host/v1/files/copy',
        'filesUpload' => '/host/v1/files/upload',
        'filesDownload' => '/host/v1/files/download',
        'filesUnzip' => '/host/v1/files/unzip',
        'crontabAdd' => '/host/v1/crontab/add',
        'crontabDelete' => '/host/v1/crontab/delete',
        'crontabExecute' => '/host/v1/crontab/execute',
        'crontabLogs' => '/host/v1/crontab/logs',
        'queryTable' => '/host/v1/query-table',
    ];

    /** 供上层注册面板驱动的描述信息 */
    public static function descriptor(): array
    {
        return [
            'panel_name' => self::PANEL_NAME,
            'panel_os' => self::PANEL_OS,
            'panel_os_list' => self::PANEL_OS_LIST,
            'label' => 'CmsProPC 系统',
            'default_api_url' => self::DEFAULT_API_URL,
            'client' => VhostApiClient::class,
            'endpoints' => self::ENDPOINTS,
        ];
    }

    /** 按面板节点（含 api_url / api_sk 属性）构造 API 客户端 */
    public static function client(object $panel, int $timeout = 30, int $retry = 1): VhostApiClient
    {
        return new VhostApiClient($panel, $timeout, $retry);
    }
}
