<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Commands;

use Bipanel\Api\Models\PushNotification;
use Bipanel\Api\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:push-notification:process-scheduled', 'Zamanlanmış anlık bildirimleri işle ve gönder')]
class ProcessScheduledNotificationsCommand extends Command
{
    protected $signature = 'cms:push-notification:process-scheduled
                            {--limit=50 : İşlenecek maksimum bildirim sayısı}
                            {--dry-run : Gerçekten göndermeden neyin işleneceğini göster}';

    protected $description = 'Zamanı gelmiş zamanlanmış anlık bildirimleri işle ve gönder';

    protected PushNotificationService $pushNotificationService;

    public function __construct(PushNotificationService $pushNotificationService)
    {
        parent::__construct();
        $this->pushNotificationService = $pushNotificationService;
    }

    public function handle(): int
    {
        $limit = (int) $this->option('limit');
        $dryRun = $this->option('dry-run');

        $this->info(trans('packages/api::api.commands.processing_scheduled'));
        $this->line('');

        // Zamanı gelmiş zamanlanmış bildirimleri al
        $notifications = PushNotification::query()
            ->where('status', 'scheduled')
            ->where(function ($query) {
                $query->whereNull('scheduled_at')
                    ->orWhere('scheduled_at', '<=', Carbon::now());
            })
            ->orderBy('scheduled_at')
            ->limit($limit)
            ->get();

        if ($notifications->isEmpty()) {
            $this->info(trans('packages/api::api.commands.no_scheduled_found'));

            return self::SUCCESS;
        }

        $this->info(trans('packages/api::api.commands.found_notifications', ['count' => $notifications->count()]));
        $this->line('');

        if ($dryRun) {
            $this->warn(trans('packages/api::api.commands.test_mode'));
            $this->line('');
        }

        $processed = 0;
        $successful = 0;
        $failed = 0;

        /** @var \Bipanel\Api\Models\PushNotification $notification */
        foreach ($notifications as $notification) {
            $processed++;

            $this->line(trans('packages/api::api.commands.processing_notification', [
                'id' => $notification->id,
                'title' => $notification->title
            ]));

            if ($dryRun) {
                $this->line(trans('packages/api::api.commands.target_info', [
                    'target' => $notification->target_type . ($notification->target_value ? " ({$notification->target_value})" : '')
                ]));

                continue;
            }

            try {
                $result = $this->sendNotification($notification);

                if ($result['success']) {
                    $successful++;
                    $this->line(trans('packages/api::api.commands.sent_success', [
                        'sent_count' => $result['sent_count'],
                        'failed_count' => $result['failed_count']
                    ]));
                } else {
                    $failed++;
                    $this->line(trans('packages/api::api.commands.error', ['message' => $result['message']]));
                }

            } catch (\Exception $e) {
                $failed++;
                $this->line(trans('packages/api::api.commands.error', ['message' => $e->getMessage()]));

                // Bildirimi başarısız olarak işaretle
                $notification->markAsFailed($e->getMessage());

                logger()->error('Zamanlanmış bildirim işleme hatası', [
                    'notification_id' => $notification->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->line('');
        $this->info(trans('packages/api::api.commands.process_summary'));
        $this->table(
            [trans('packages/api::api.commands.metric'), trans('packages/api::api.commands.count')],
            [
                [trans('packages/api::api.commands.total_processed'), $processed],
                [trans('packages/api::api.commands.successful'), $successful],
                [trans('packages/api::api.commands.failed'), $failed],
            ]
        );

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    protected function sendNotification(PushNotification $notification): array
    {
        $notificationData = [
            'title' => $notification->title,
            'message' => $notification->message,
            'type' => $notification->type,
            'target_type' => $notification->target_type,
            'target_value' => $notification->target_value,
            'action_url' => $notification->action_url,
            'image_url' => $notification->image_url,
            'data' => $notification->data,
        ];

        $result = match ($notification->target_type) {
            'all' => $this->pushNotificationService->sendToAll($notificationData),
            'platform' => $this->pushNotificationService->sendToPlatform($notification->target_value, $notificationData),
            'user_type' => $this->pushNotificationService->sendToUserType($notification->target_value, $notificationData),
            'user' => $this->pushNotificationService->sendToUser('customer', (int) $notification->target_value, $notificationData),
            default => throw new \InvalidArgumentException("Geçersiz hedef türü: {$notification->target_type}")
        };

        // Bildirim durumunu güncelle
        if ($result['success']) {
            $notification->markAsSent($result['sent_count'], $result['failed_count']);
        } else {
            $notification->markAsFailed($result['message'] ?? 'Bilinmeyen hata');
        }

        return $result;
    }
}
