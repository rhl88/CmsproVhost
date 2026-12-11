<?php

namespace App\Apps\CmsproVhost\Services;

/**
 * 伪静态内置模板 + 用户另存模板。
 *
 * 内置模板只读；另存模板落 storage/app/cmspro-vhost/rewrite-templates/<安全名>.conf，
 * 不进数据库：应用升级、迁移或重装不会丢模板，也便于人工备份与拷贝到别的节点。
 *
 * 模板内容只是 server 级片段，由面板保存到伪静态文件后再 include，
 * 因此模板里不允许出现 server/http/root/listen 等块级或面板托管指令。
 */
class RewriteTemplateService
{
    private const DIR = 'app/cmspro-vhost/rewrite-templates';

    /**
     * 内置模板。取值参考各程序官方伪静态规则，去掉面板托管指令后的最小可用片段。
     *
     * @return array<string, array{label:string, content:string}>
     */
    public static function builtins(): array
    {
        return [
            'none' => [
                'label' => '无伪静态（纯静态 / PHP 直出）',
                // 空片段：面板写入空文件，站点走 nginx 原生行为，不注入 index.php 兜底。
                // 纯静态站、SPA、以及不需要重写的 PHP 程序选这一项。
                'content' => '',
            ],
            'laravel' => [
                'label' => 'Laravel / CmsPro',
                'content' => "location / {\n    try_files \$uri \$uri/ /index.php?\$query_string;\n}\n",
            ],
            'thinkphp' => [
                'label' => 'ThinkPHP',
                'content' => "if (!-e \$request_filename) {\n    rewrite ^(.*)\$ /index.php?s=\$1 last;\n}\n",
            ],
            'wordpress' => [
                'label' => 'WordPress',
                'content' => "if (-f \$request_filename) {\n    break;\n}\n"
                    . "if (-d \$request_filename) {\n    break;\n}\n"
                    . "rewrite ^(.*)\$ /index.php?\$1 last;\n",
            ],
            'wordpress-subdir' => [
                'label' => 'WordPress（子目录）',
                'content' => "if (-f \$request_filename) {\n    break;\n}\n"
                    . "if (-d \$request_filename) {\n    break;\n}\n"
                    . "rewrite ^(.*)\$ /index.php?\$1 last;\n",
            ],
            'discuz' => [
                'label' => 'Discuz',
                'content' => "rewrite ^([^\\.]*)/topic-(.+)\\.html\$ \$1/portal.php?mod=topic&topic=\$2 last;\n"
                    . "rewrite ^([^\\.]*)/forum-(\\w+)-([0-9]+)\\.html\$ \$1/forum.php?mod=forumdisplay&fid=\$2&page=\$3 last;\n"
                    . "rewrite ^([^\\.]*)/thread-([0-9]+)-([0-9]+)-([0-9]+)\\.html\$ \$1/forum.php?mod=viewthread&tid=\$2&page=\$3&authorid=\$4 last;\n",
            ],
            'phpwind' => [
                'label' => 'PHPWind',
                'content' => "rewrite ^(.*)-htm-(.*)\$ \$1.php?\$2 last;\n",
            ],
            'dedecms' => [
                'label' => 'DedeCMS',
                'content' => "rewrite ^/listview-([0-9]+)-([0-9]+)\\.html\$ /plus/list.php?tid=\$1&PageNo=\$2 last;\n"
                    . "rewrite ^/view-([0-9]+)-([0-9]+)\\.html\$ /plus/view.php?aid=\$1&pageno=\$2 last;\n",
            ],
            'typecho' => [
                'label' => 'Typecho',
                'content' => "if (!-e \$request_filename) {\n    rewrite ^(.*)\$ /index.php\$1 last;\n}\n",
            ],
        ];
    }

    /**
     * 全部模板（内置 + 另存），供前端下拉选择。
     *
     * @return array<int, array{name:string, label:string, content:string, custom:bool}>
     */
    public static function all(): array
    {
        $rows = [];
        foreach (self::builtins() as $name => $tpl) {
            $rows[] = [
                'name' => $name,
                'label' => $tpl['label'],
                'content' => $tpl['content'],
                'custom' => false,
            ];
        }

        return array_merge($rows, self::custom());
    }

    /**
     * 已另存的模板。
     *
     * @return array<int, array{name:string, label:string, content:string, custom:bool}>
     */
    public static function custom(): array
    {
        $dir = self::dir();
        if (! is_dir($dir)) {
            return [];
        }

        $rows = [];
        foreach (glob($dir . '/*.conf') ?: [] as $file) {
            $name = basename($file, '.conf');
            $content = @file_get_contents($file);
            $rows[] = [
                'name' => $name,
                'label' => $name,
                'content' => $content === false ? '' : (string) $content,
                'custom' => true,
            ];
        }

        usort($rows, static fn (array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));

        return $rows;
    }

    /** 另存模板，返回落盘后的安全名 */
    public static function save(string $name, string $content): string
    {
        $safe = self::safeName($name);
        if ($safe === '') {
            throw new VhostApiException('模板名称不能为空，且至少包含一个字母、数字、汉字或下划线', 'rewrite-template');
        }
        // 内置模板只读：同名另存会生成一个永远删不掉的重复条目，直接拒绝。
        if (isset(self::builtins()[$safe])) {
            throw new VhostApiException('不能覆盖内置模板，请换一个名称', 'rewrite-template');
        }

        $dir = self::dir();
        if (! is_dir($dir) && ! @mkdir($dir, 0o755, true) && ! is_dir($dir)) {
            throw new VhostApiException('创建模板目录失败：' . $dir, 'rewrite-template');
        }

        if (@file_put_contents($dir . '/' . $safe . '.conf', $content) === false) {
            throw new VhostApiException('模板写入失败，请检查 storage 目录写权限', 'rewrite-template');
        }

        return $safe;
    }

    /** 删除另存模板（内置模板不可删） */
    public static function delete(string $name): bool
    {
        $safe = self::safeName($name);
        if ($safe === '' || isset(self::builtins()[$safe])) {
            return false;
        }
        $file = self::dir() . '/' . $safe . '.conf';

        return is_file($file) && @unlink($file);
    }

    /** 模板名转安全文件名：保留字母/数字/汉字/下划线/连字符，其余替换为下划线 */
    public static function safeName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }
        $safe = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $name) ?? '';

        return trim($safe, '_');
    }

    private static function dir(): string
    {
        return storage_path(self::DIR);
    }
}
