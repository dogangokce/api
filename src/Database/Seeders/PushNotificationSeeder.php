<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Database\Seeders;

use Bipanel\Api\Models\PushNotification;
use Bipanel\Api\Models\PushNotificationRecipient;
use Bipanel\Base\Supports\BaseSeeder;
use Bipanel\Ecommerce\Models\Customer;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PushNotificationSeeder extends BaseSeeder
{
    public function run(): void
    {
        PushNotification::truncate();
        PushNotificationRecipient::truncate();

        $customers = Customer::query()->limit(20)->get();

        if ($customers->isEmpty()) {
            $this->command->warn(trans('packages/api::api.seeders.no_customers_found'));

            return;
        }

        $notificationTypes = [
            'order',
            'promotion',
            'cart',
            'wishlist',
            'account',
        ];

        $targetTypes = ['all', 'platform', 'user_type', 'user'];
        $platforms = ['ios', 'android', 'web'];

        $notifications = [];
        $recipients = [];

        for ($i = 0; $i < 100; $i++) {
            $type = Arr::random($notificationTypes);
            
            $titles = trans("packages/api::api.seeders.notifications.{$type}.titles");
            $messages = trans("packages/api::api.seeders.notifications.{$type}.messages");

            $title = Arr::random($titles);
            $message = Arr::random($messages);

            $message = str_replace(
                [':order_id', ':discount', ':code', ':product', ':count', ':category', ':device'],
                [
                    'ORD-' . rand(10000, 99999),
                    rand(10, 50),
                    strtoupper(Str::random(6)),
                    $this->fake()->word(),
                    rand(1, 5),
                    $this->fake()->word(),
                    $this->fake()->randomElement(['iPhone', 'Android Phone', 'Web Browser']),
                ],
                $message
            );

            $createdAt = $this->fake()->dateTimeBetween('-3 months', 'now');
            $scheduledAt = $this->fake()->optional(0.3)->dateTimeBetween($createdAt, '+1 week');
            $status = $scheduledAt && $scheduledAt > now() ? 'scheduled' : Arr::random(['sent', 'failed']);
            $sentAt = $status === 'sent' ? ($scheduledAt && $scheduledAt < now() ? $scheduledAt : $createdAt) : null;

            $data = $this->generateNotificationData($type);

            $targetType = Arr::random($targetTypes);
            $targetValue = match($targetType) {
                'all' => null,
                'platform' => Arr::random($platforms),
                'user_type' => Customer::class,
                'user' => null, // Will be handled with recipients
                default => null,
            };

            $sentCount = $status === 'sent' ? rand(50, 200) : 0;
            $deliveredCount = $status === 'sent' ? rand(40, min(190, $sentCount)) : 0;
            $readCount = $status === 'sent' ? rand(10, min(100, $deliveredCount)) : 0;
            $failedCount = $status === 'sent' ? rand(0, 10) : ($status === 'failed' ? rand(1, 50) : 0);

            $notification = [
                'id' => $i + 1,
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'target_type' => $targetType,
                'target_value' => $targetValue,
                'data' => json_encode($data),
                'image_url' => $this->fake()->optional(0.3)->imageUrl(600, 400, 'products'),
                'action_url' => $this->fake()->optional(0.7)->url(),
                'status' => $status,
                'sent_count' => $sentCount,
                'failed_count' => $failedCount,
                'delivered_count' => $deliveredCount,
                'read_count' => $readCount,
                'scheduled_at' => $scheduledAt,
                'sent_at' => $sentAt,
                'created_by' => $this->fake()->optional(0.8)->numberBetween(1, 5),
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];

            $notifications[] = $notification;

            if ($targetType === 'user' || ($targetType !== 'all' && $this->fake()->boolean(70))) {
                $recipientCount = rand(1, 5);
                $selectedCustomers = $customers->random(min($recipientCount, $customers->count()));

                foreach ($selectedCustomers as $customer) {
                    $readAt = $sentAt && $this->fake()->boolean(70)
                        ? $this->fake()->dateTimeBetween($sentAt, 'now')
                        : null;

                    $recipients[] = [
                        'push_notification_id' => $i + 1,
                        'user_id' => $customer->id,
                        'user_type' => Customer::class,
                        'read_at' => $readAt,
                        'created_at' => $createdAt,
                        'updated_at' => $readAt ?: $createdAt,
                    ];
                }
            }
        }

        DB::table('push_notifications')->insert($notifications);
        DB::table('push_notification_recipients')->insert($recipients);

        $this->command->info(trans('packages/api::api.seeders.push_notifications_seeded', ['count' => count($notifications)]));
    }

    private function generateNotificationData(string $type): array
    {
        $faker = $this->fake();

        return match($type) {
            'order' => [
                'order_id' => 'ORD-' . rand(10000, 99999),
                'order_status' => $faker->randomElement(['pending', 'processing', 'shipped', 'delivered']),
                'tracking_number' => $faker->optional()->regexify('[A-Z]{2}[0-9]{9}[A-Z]{2}'),
                'estimated_delivery' => $faker->boolean(70) ? $faker->dateTimeBetween('+1 day', '+1 week')->format('Y-m-d') : null,
            ],
            'promotion' => [
                'promotion_id' => 'PROMO-' . rand(1000, 9999),
                'discount_percentage' => rand(10, 50),
                'valid_until' => $faker->dateTimeBetween('+1 day', '+1 month')->format('Y-m-d H:i:s'),
                'minimum_purchase' => $faker->optional()->randomElement([50, 100, 150, 200]),
                'category' => $faker->optional()->word(),
            ],
            'cart' => [
                'cart_items_count' => rand(1, 10),
                'cart_total' => $faker->randomFloat(2, 10, 500),
                'abandoned_since' => $faker->dateTimeBetween('-7 days', '-1 day')->format('Y-m-d H:i:s'),
            ],
            'wishlist' => [
                'product_id' => rand(1, 100),
                'product_name' => $faker->words(3, true),
                'original_price' => $faker->randomFloat(2, 20, 200),
                'sale_price' => $faker->optional()->randomFloat(2, 10, 150),
                'stock_status' => $faker->randomElement(['in_stock', 'low_stock', 'out_of_stock']),
            ],
            'account' => [
                'action' => $faker->randomElement(['login', 'register', 'update_profile', 'change_password']),
                'ip_address' => $faker->ipv4(),
                'user_agent' => $faker->userAgent(),
                'location' => $faker->boolean(70) ? $faker->city() . ', ' . $faker->country() : null,
            ],
            default => [],
        };
    }
}
