<?php

namespace App\Apps\CmsproVhost\Services;

use App\Models\ConfigItem;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * 读取「应用设置」中的连接配置并构造 API 客户端。
 *
 * 接口密钥落库为密文，读取时解密；未配置密钥时明确报错，
 * 避免把空密钥发给面板得到含义不明的 403。
 */
class VhostConnectionService
{
    private const PREFIX = 'app_cmspro_vhost_';

    /** @return array<string,mixed> */
    public static function config(): array
    {
        $config = [];
        foreach (['default_api_url', 'api_key', 'timeout', 'retry', 'preferred_php', 'site_root'] as $key) {
            $raw = ConfigItem::where('code', self::PREFIX . $key)->value('value');
            $config[$key] = $raw === null ? '' : (string) $raw;
        }

        $config['default_api_url'] = $config['default_api_url'] !== ''
            ? $config['default_api_url']
            : (string) config('apps.cmspro.vhost.default_api_url', 'http://127.0.0.1:9502');
        $config['timeout'] = (int) ($config['timeout'] !== '' ? $config['timeout'] : config('apps.cmspro.vhost.timeout', 30));
        $config['retry'] = (int) ($config['retry'] !== '' ? $config['retry'] : config('apps.cmspro.vhost.retry', 1));
        $config['site_root'] = trim((string) ($config['site_root'] !== ''
            ? $config['site_root']
            : config('apps.cmspro.vhost.site_root', '')));

        if ($config['api_key'] !== '') {
            try {
                $config['api_key'] = Crypt::decryptString($config['api_key']);
            } catch (Throwable) {
                // 历史明文或 APP_KEY 变更导致无法解密，视为未配置
                $config['api_key'] = '';
            }
        }

        return $config;
    }

    /** 构造已鉴权的客户端；未配置密钥时抛异常由控制器转成友好提示 */
    public static function client(): VhostApiClient
    {
        $config = self::config();
        if ($config['api_key'] === '') {
            throw new VhostApiException('尚未配置接口密钥，请先到「应用设置 → 连接设置」填写', 'init');
        }

        $panel = new \stdClass();
        $panel->api_url = $config['default_api_url'];
        $panel->api_sk = $config['api_key'];

        return new VhostApiClient($panel, $config['timeout'], $config['retry']);
    }
}
