<?php

namespace App\Apps\CmsproVhost\Services;

use Illuminate\Http\Client\ConnectionException;
use RuntimeException;
use Throwable;

/**
 * 虚拟主机 API 异常。
 *
 * CmsproSaas 已安装时继承其 BtPanelException，保证上层 catch (BtPanelException)
 * 无需改造即可捕获；未安装时（节点只装 CmsproVhost）降级为独立运行时异常。
 *
 * 注意：BtPanelException 的第二个参数是「面板动作名」字符串，而 PHP 内置
 * Exception 的第二个参数是 int $code。降级分支若直接 `extends RuntimeException {}`
 * 并沿用 `(message, 'init')` 调用，PHP 8 会抛
 * "Exception::__construct(): Argument #2 ($code) must be of type int, string given"。
 * 因此降级分支必须自带同签名构造函数。
 */
if (class_exists(\App\Apps\CmsproSaas\Services\BtPanelException::class)) {
    class VhostApiException extends \App\Apps\CmsproSaas\Services\BtPanelException
    {
    }
} else {
    class VhostApiException extends RuntimeException
    {
        public function __construct(
            string $message,
            private readonly string $action = '',
            private readonly array $context = [],
            ?Throwable $previous = null
        ) {
            parent::__construct($message, 0, $previous);
        }

        /** 失败的面板动作名 */
        public function getAction(): string
        {
            return $this->action;
        }

        /** 脱敏后的请求上下文 */
        public function getContext(): array
        {
            return $this->context;
        }

        /** 是否为「无法连接面板接口」类失败 */
        public function isConnectionFailure(): bool
        {
            $previous = $this->getPrevious();
            while ($previous !== null) {
                if ($previous instanceof ConnectionException) {
                    return true;
                }
                $previous = $previous->getPrevious();
            }

            return false;
        }
    }
}
