<?php

return [
    // 面板类型标识（与 CmsproSaas 面板节点表单保持一致）
    'panel_name' => 'cmspropc',
    'panel_os' => 'windows',

    // CmsProPC 控制面板默认接口地址，新增面板节点时可预填
    'default_api_url' => 'http://127.0.0.1:9502',

    // 用户配置的 API 密钥（落库加密），默认空表示未配置
    'api_key' => '',

    // API 调用超时（秒）与失败重试次数
    'timeout' => 30,
    'retry' => 1,

    // 站点根目录（仅用于站点管理新增站点时自动拼接目录），留空用面板站点根
    'site_root' => '',
];
