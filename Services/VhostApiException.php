<?php

namespace App\Apps\CmsproVhost\Services;

use RuntimeException;

/**
 * 虚拟主机 API 异常。
 *
 * CmsproSaas 已安装时继承其 BtPanelException，保证上层 catch (BtPanelException)
 * 无需改造即可捕获；未安装时降级为普通运行时异常，应用可独立安装使用。
 */
if (class_exists(\App\Apps\CmsproSaas\Services\BtPanelException::class)) {
    class VhostApiException extends \App\Apps\CmsproSaas\Services\BtPanelException
    {
    }
} else {
    class VhostApiException extends RuntimeException
    {
    }
}
