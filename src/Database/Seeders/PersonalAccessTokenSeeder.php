<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Database\Seeders;

use Bipanel\Api\Models\PersonalAccessToken;
use Bipanel\Base\Supports\BaseSeeder;
use Bipanel\Ecommerce\Models\Customer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PersonalAccessTokenSeeder extends BaseSeeder
{
    public function run(): void
    {
        PersonalAccessToken::truncate();

        $customers = Customer::query()->limit(15)->get();

        if ($customers->isEmpty()) {
            $this->command->warn(trans('packages/api::api.seeders.no_customers_found'));

            return;
        }

        $abilities = [
            ['*'],
            ['read', 'write'],
            ['read'],
            ['products:read', 'orders:read'],
            ['products:read', 'products:write', 'orders:read', 'orders:write'],
            ['profile:read', 'profile:write'],
            ['notifications:read', 'notifications:write'],
        ];

        $tokenNames = [
            trans('packages/api::api.seeders.token_names.mobile_app'),
            trans('packages/api::api.seeders.token_names.web_app'),
            trans('packages/api::api.seeders.token_names.api_client'),
            trans('packages/api::api.seeders.token_names.testing_token'),
            trans('packages/api::api.seeders.token_names.development_token'),
            trans('packages/api::api.seeders.token_names.third_party_integration'),
            trans('packages/api::api.seeders.token_names.analytics_service'),
            trans('packages/api::api.seeders.token_names.backup_service'),
        ];

        $data = [];

        foreach ($customers as $customer) {
            $numberOfTokens = rand(1, 4);

            for ($i = 0; $i < $numberOfTokens; $i++) {
                $createdAt = $this->fake()->dateTimeBetween('-6 months', 'now');
                $lastUsedAt = $this->fake()->dateTimeBetween($createdAt, 'now');
                $expiresAt = $this->fake()->optional(0.3)->dateTimeBetween('now', '+1 year');

                $data[] = [
                    'tokenable_type' => Customer::class,
                    'tokenable_id' => $customer->id,
                    'name' => Arr::random($tokenNames) . ' #' . ($i + 1),
                    'token' => hash('sha256', Str::random(40)),
                    'abilities' => json_encode(Arr::random($abilities)),
                    'last_used_at' => $this->fake()->optional(0.7)->passthrough($lastUsedAt),
                    'expires_at' => $expiresAt,
                    'created_at' => $createdAt,
                    'updated_at' => $lastUsedAt,
                ];
            }
        }

        DB::table('personal_access_tokens')->insert($data);

        $this->command->info(trans('packages/api::api.seeders.personal_tokens_seeded', ['count' => count($data)]));
    }
}
