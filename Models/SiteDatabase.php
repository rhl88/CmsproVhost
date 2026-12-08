<?php

namespace App\Apps\CmsproVhost\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 站点数据库凭据（面板只能建库、查库名与账号，密码由本应用生成并存此表）。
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
