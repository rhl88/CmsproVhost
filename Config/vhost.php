<?php

return [
    // 面板类型标识（与 CmsproSaas 面板节点表单保持一致）
    'panel_name' => 'cmspropc',
    'panel_os' => 'windows',

    // CmsProPC 控制面板默认接口地址，新增面板节点时可预填
    'default_api_url' => 'http://127.0.0.1:9502',

    // API 调用超时（秒）与失败重试次数
    'timeout' => 30,
    'retry' => 1,
];
