<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 站点数据库凭据表。
 *
 * 面板接口只能建库、查库名与账号（database/find 不回密码），密码必须由本应用
 * 生成并自行留存，因此单独落表，按面板站点 ID 关联。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_vhost_site_databases')) {
            return;
        }

        Schema::create('app_cmspro_vhost_site_databases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id')->index()->comment('面板站点 ID');
            $table->string('domain', 120)->default('')->comment('站点主域名');
            $table->string('db_name', 64)->comment('数据库名');
            $table->string('db_user', 64)->comment('数据库账号');
            $table->text('db_password')->comment('数据库密码（加密存储）');
            $table->unsignedBigInteger('db_record_id')->default(0)->comment('面板数据库记录 ID');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_vhost_site_databases');
    }
};
