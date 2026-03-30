<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Database\Seeders;

use Bipanel\Base\Supports\BaseSeeder;
use Illuminate\Support\Facades\DB;

class ApiDatabaseSeeder extends BaseSeeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');

        $this->call([
            DeviceTokenSeeder::class,
            PersonalAccessTokenSeeder::class,
            UserSettingSeeder::class,
            PushNotificationSeeder::class,
        ]);

        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $this->finished();
    }
}
