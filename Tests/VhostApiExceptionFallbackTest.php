<?php

namespace App\Apps\CmsproVhost\Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;
use Symfony\Component\Process\Process;

/**
 * VhostApiException 降级分支（节点未安装 CmsproSaas 时）的构造签名验证。
 *
 * 该分支只在 class_exists(BtPanelException) 为 false 时生效，而测试进程通常
 * 已装 Saas，故用独立 PHP 进程（不加载 Composer 自动加载器）真实执行降级分支。
 */
class VhostApiExceptionFallbackTest extends BaseTestCase
{
    public function test_fallback_branch_accepts_string_action(): void
    {
        $exceptionFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'VhostApiException.php';
        $this->assertFileExists($exceptionFile);

        $script = <<<'PHP'
<?php
// 只加载 CmsproVhost 命名空间，不注册 App\Apps\CmsproSaas 的自动加载，
// 模拟节点服务器上只安装 CmsproVhost、未安装 CmsproSaas 的情形。
$root = $argv[1];
spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'App\\Apps\\CmsproVhost\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $path = $root . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require $root . '/Services/VhostApiException.php';

$e = new \App\Apps\CmsproVhost\Services\VhostApiException('尚未配置接口密钥', 'init', ['k' => 'v']);
echo json_encode([
    'class' => get_class($e),
    'message' => $e->getMessage(),
    'action' => $e->getAction(),
    'context' => $e->getContext(),
    'connection' => $e->isConnectionFailure(),
], JSON_UNESCAPED_UNICODE);
PHP;

        $scriptFile = tempnam(sys_get_temp_dir(), 'vhost_exc_') . '.php';
        file_put_contents($scriptFile, $script);

        try {
            $process = new Process([PHP_BINARY ?: 'php', $scriptFile, dirname(__DIR__)]);
            $process->run();

            $this->assertTrue($process->isSuccessful(), '降级分支执行失败：' . $process->getErrorOutput());

            $out = json_decode(trim($process->getOutput()), true);
            $this->assertSame('App\Apps\CmsproVhost\Services\VhostApiException', $out['class'] ?? null);
            $this->assertSame('尚未配置接口密钥', $out['message'] ?? null);
            $this->assertSame('init', $out['action'] ?? null);
            $this->assertSame(['k' => 'v'], $out['context'] ?? null);
            $this->assertFalse($out['connection'] ?? null);
        } finally {
            @unlink($scriptFile);
        }
    }
}
