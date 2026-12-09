<?php

namespace App\Apps\CmsproVhost\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 站点数据库凭据（加密存储）。
 *
 * 面板 api_version >= 3 起密码可由面板回读（`database/find`、`site/database`），
 * 本表降级为「展示缓存 + 历史兼容」：老面板仍靠本应用生成密码并留存。
 *
 * @property int $id
 * @property int $site_id
 * @property string $domain
 * @property string $db_name
 * @property string $db_user
 * @property string $db_password
 * @property int $db_record_id
 */
class SiteDatabase extends Model
{
    protected $table = 'app_cmspro_vhost_site_databases';

    protected $fillable = [
        'site_id',
        'domain',
        'db_name',
        'db_user',
        'db_password',
        'db_record_id',
    ];

    protected $hidden = ['db_password'];

    protected function casts(): array
    {
        return [
            'db_password' => 'encrypted',
            'site_id' => 'integer',
            'db_record_id' => 'integer',
        ];
    }
}
