<?php

namespace App\Apps\CmsproVhost\Controllers\Admin;

use App\Http\Responses\ApiResponse;
use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use Throwable;

/**
 * 后台 · 应用设置。
 *
 * 读写 manifest 声明的两组配置（连接设置 / 调用设置）。
 * group_code 与 manifest 严格对齐：app_cmspro_vhost_{group_name}。
 */
class SettingController extends BaseController
{
    private const CONFIG_PREFIX = 'app_cmspro_vhost_';

    /** 配置项 → 所属配置组（与 manifest.json config_groups 一致） */
    /** 敏感配置项：落库加密、读取解密后明文回显（F58 与 S6 兼顾） */
    private const ENCRYPTED_KEYS = ['api_key'];

    private const ITEM_GROUPS = [
        'default_api_url' => 'vhost_basic',
        'api_key' => 'vhost_basic',
        'timeout' => 'vhost_basic',
        'retry' => 'vhost_basic',
        'preferred_php' => 'vhost_call',
        'site_root' => 'vhost_call',
    ];

    /** 允许保存的配置项白名单，禁止接收 $request->all() */
    private const ALLOWED_KEYS = [
        'default_api_url', 'api_key', 'timeout', 'retry', 'preferred_php', 'site_root',
    ];

    public function index()
    {
        if (! $this->hasPermission('setting.view')) {
            abort(403, '无权查看应用设置');
        }

        return view('cmspro.vhost::Admin.settings.index');
    }

    /** 读取当前配置（明文回显，便于直接编辑） */
    public function getConfig(): JsonResponse
    {
        if (! $this->hasPermission('setting.view')) {
            return $this->forbidden('查看应用设置');
        }

        $config = [];
        try {
            foreach (self::ALLOWED_KEYS as $key) {
                $value = ConfigItem::where('code', self::CONFIG_PREFIX . $key)->value('value');
                $value = $value === null ? '' : (string) $value;
                if ($value !== '' && in_array($key, self::ENCRYPTED_KEYS, true)) {
                    try {
                        $value = Crypt::decryptString($value);
                    } catch (Throwable) {
                        // 历史明文或密钥变更导致无法解密时按空处理，不把密文暴露给页面
                        $value = '';
                    }
                }
                $config[$key] = $value;
            }
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '配置读取失败：' . $e->getMessage()));
        }

        return response()->json(ApiResponse::success([
            'config' => $config,
            'groups' => self::ITEM_GROUPS,
        ]));
    }

    /** 保存配置（白名单 + 分组精确匹配 + 保存后清缓存） */
    public function updateConfig(Request $request): JsonResponse
    {
        if (! $this->hasPermission('setting.edit')) {
            return $this->forbidden('修改应用设置');
        }

        $validated = $request->validate([
            'default_api_url' => 'nullable|string|max:255',
            'api_key' => 'nullable|string|max:500',
            'timeout' => 'nullable|integer|min:1|max:300',
            'retry' => 'nullable|integer|min:0|max:5',
            'preferred_php' => 'nullable|string|size:2|regex:/^[0-9]{2}$/',
            'site_root' => 'nullable|string|max:255',
        ], [], [
            'default_api_url' => '接口地址',
            'api_key' => '接口密钥',
            'timeout' => '超时秒数',
            'retry' => '重试次数',
            'preferred_php' => '默认版本',
            'site_root' => '网站路径',
        ]);

        $payload = array_intersect_key($validated, array_flip(self::ALLOWED_KEYS));

        // F29 空值规范化：空串经 ConvertEmptyStringsToNull 转为 null，
        // 数值列若直接写入会被 cast 成 0、文本列会被清空，故一律视为「本次不改」并剔除。
        foreach ($payload as $key => $value) {
            if ($value === null || (is_string($value) && trim($value) === '')) {
                unset($payload[$key]);
            }
        }
        if ($payload === []) {
            return response()->json(ApiResponse::error(40001, '没有需要保存的配置项'));
        }

        // 接口地址必须是带协议与端口的完整 URL，避免上层客户端拼出非法地址
        if (array_key_exists('default_api_url', $payload)
            && ! preg_match('#^https?://[^\s]+$#i', trim((string) $payload['default_api_url']))) {
            return response()->json(ApiResponse::error(40001, '接口地址需包含协议与端口，如 http://127.0.0.1:9502'));
        }

        // 网站路径必须是绝对路径，且去掉尾部多余分隔符，避免拼接站点目录时出现双斜杠
        if (array_key_exists('site_root', $payload)) {
            $siteRoot = trim((string) $payload['site_root']);
            if ($siteRoot !== ''
                && ! preg_match('#^[A-Za-z]:[\\\\/]#', $siteRoot)
                && ! str_starts_with($siteRoot, '/')) {
                return response()->json(ApiResponse::error(40001, '网站路径需为绝对路径：Linux 如 /www，Windows 如 E:\\wwwroot'));
            }

            $siteRoot = rtrim($siteRoot, "\\/");
            if (preg_match('/^[A-Za-z]:$/', $siteRoot)) {
                $siteRoot .= '\\';
            }
            $payload['site_root'] = $siteRoot;
        }

        try {
            $groupIds = ConfigGroup::where('app_id', 'cmspro.vhost')->pluck('id', 'code')->all();
            $manifestItems = $this->manifestItemDefinitions();

            foreach ($payload as $key => $value) {
                $storedValue = (string) $value;
                if (in_array($key, self::ENCRYPTED_KEYS, true)) {
                    $storedValue = Crypt::encryptString($storedValue);
                }
                $code = self::CONFIG_PREFIX . $key;
                $groupCode = self::CONFIG_PREFIX . (self::ITEM_GROUPS[$key] ?? 'vhost_basic');
                $groupId = (int) ($groupIds[$groupCode] ?? 0);
                if ($groupId <= 0) {
                    continue;
                }

                $item = ConfigItem::where('code', $code)->where('group_id', $groupId)->first();
                if ($item !== null) {
                    $item->update(['value' => $storedValue]);
                    continue;
                }

                ConfigItem::where('code', $code)->where('group_id', '!=', $groupId)->delete();
                $definition = $manifestItems[$key] ?? [];
                ConfigItem::create([
                    'code' => $code,
                    'group_id' => $groupId,
                    'name' => (string) ($definition['title'] ?? $key),
                    'type' => (string) ($definition['type'] ?? 'text'),
                    'value' => $storedValue,
                    'tips' => (string) ($definition['tips'] ?? ''),
                    'sort' => (int) ($definition['sort'] ?? 90),
                    'status' => 1,
                ]);
            }

            \Illuminate\Support\Facades\Cache::forget('cmspro.vhost:config');

            return response()->json(ApiResponse::success(null, '设置已保存'));
        } catch (Throwable $e) {
            return response()->json(ApiResponse::error(50001, '配置保存失败：' . $e->getMessage()));
        }
    }

    /** 从 manifest 读取配置项的 title/type/tips/sort，供新建记录回填 */
    protected function manifestItemDefinitions(): array
    {
        $path = base_path('app/Apps/CmsproVhost/manifest.json');
        if (! is_file($path)) {
            return [];
        }
        $manifest = json_decode((string) file_get_contents($path), true);
        $definitions = [];
        foreach (($manifest['config_groups'] ?? []) as $group) {
            foreach (($group['items'] ?? []) as $index => $item) {
                if (! isset($item['name'])) {
                    continue;
                }
                $definitions[$item['name']] = [
                    'title' => $item['title'] ?? $item['name'],
                    'type' => $item['type'] ?? 'text',
                    'tips' => $item['tips'] ?? '',
                    'sort' => $index,
                ];
            }
        }

        return $definitions;
    }
}
