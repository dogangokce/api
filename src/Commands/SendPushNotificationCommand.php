<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Commands;

use Bipanel\Api\Models\PushNotification;
use Bipanel\Api\Services\PushNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand('cms:push-notification:send', 'Mobil uygulamalara anlık bildirim gönder')]
class SendPushNotificationCommand extends Command
{
    protected $signature = 'cms:push-notification:send
                            {--title= : Bildirim başlığı}
                            {--message= : Bildirim mesajı}
                            {--type=general : Bildirim türü (general, order, promotion, system)}
                            {--target=all : Hedef kitle (all, platform, user_type, user)}
                            {--target-value= : Hedef değeri (platform için android/ios, user_type için customer/admin, user için user_id)}
                            {--action-url= : Bildirime tıklandığında açılacak URL}
                            {--image-url= : Zengin bildirimler için resim URL\'si}
                            {--data= : Ek JSON verisi}
                            {--schedule= : Bildirimi zamanla (Y-m-d H:i:s formatında)}
                            {--user-type=customer : Hedef kullanıcı olduğunda kullanıcı türü (customer, admin)}
                            {--interactive : Etkileşimli modda çalıştır}';

    protected $description = 'Çeşitli hedefleme seçenekleriyle mobil uygulamalara anlık bildirimler gönderir';

    protected PushNotificationService $pushNotificationService;

    public function __construct(PushNotificationService $pushNotificationService)
    {
        parent::__construct();
        $this->pushNotificationService = $pushNotificationService;
    }

    public function handle(): int
    {
        if ($this->option('interactive')) {
            return $this->handleInteractive();
        }

        return $this->handleNonInteractive();
    }

    protected function handleInteractive(): int
    {
        $this->info(trans('packages/api::api.commands.sending_push'));
        $this->line('');

        // Bildirim detaylarını al
        $title = $this->ask('Bildirim başlığı');
        if (empty($title)) {
            $this->error('Başlık gereklidir');

            return self::FAILURE;
        }

        $message = $this->ask('Bildirim mesajı');
        if (empty($message)) {
            $this->error('Mesaj gereklidir');

            return self::FAILURE;
        }

        $type = $this->choice('Bildirim türü', ['general', 'order', 'promotion', 'system'], 'general');

        $target = $this->choice('Hedef kitle', ['all', 'platform', 'user_type', 'user'], 'all');

        $targetValue = null;
        if ($target === 'platform') {
            $targetValue = $this->choice('Platform seçin', ['android', 'ios']);
        } elseif ($target === 'user_type') {
            $targetValue = $this->choice('Kullanıcı türü seçin', ['customer', 'admin']);
        } elseif ($target === 'user') {
            $userType = $this->choice('Kullanıcı türü seçin', ['customer', 'admin']);
            $userId = $this->ask('Kullanıcı ID girin');
            if (! is_numeric($userId)) {
                $this->error('Kullanıcı ID sayısal olmalıdır');

                return self::FAILURE;
            }
            $targetValue = $userId;
        }

        $actionUrl = $this->ask('İşlem URL\'si (isteğe bağlı)');
        $imageUrl = $this->ask('Resim URL\'si (isteğe bağlı)');

        $addData = $this->confirm('Özel veri eklensin mi?', false);
        $data = null;
        if ($addData) {
            $dataInput = $this->ask('JSON verisini girin');
            if ($dataInput) {
                $data = json_decode($dataInput, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->error('Geçersiz JSON verisi');

                    return self::FAILURE;
                }
            }
        }

        $schedule = null;
        if ($this->confirm('Bildirim zamanlansın mı?', false)) {
            $schedule = $this->ask('Zamanlama saati (Y-m-d H:i:s formatında)');
            if ($schedule && ! strtotime($schedule)) {
                $this->error('Geçersiz tarih formatı');

                return self::FAILURE;
            }
        }

        $notificationData = [
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'target_type' => $target,
            'target_value' => $targetValue,
            'action_url' => $actionUrl,
            'image_url' => $imageUrl,
            'data' => $data,
            'user_type' => $target === 'user' ? $userType : null,
        ];

        if ($schedule) {
            $notificationData['scheduled_at'] = $schedule;
        }

        return $this->sendNotification($notificationData);
    }

    protected function handleNonInteractive(): int
    {
        $title = $this->option('title');
        $message = $this->option('message');

        if (empty($title) || empty($message)) {
            $this->error('Başlık ve mesaj gereklidir. --title ve --message seçeneklerini kullanın veya --interactive ile çalıştırın');

            return self::FAILURE;
        }

        $target = $this->option('target');
        $targetValue = $this->option('target-value');

        // Hedef ve hedef değeri kombinasyonunu doğrula
        if (in_array($target, ['platform', 'user_type', 'user']) && empty($targetValue)) {
            $this->error("Hedef '{$target}' olduğunda hedef değeri gereklidir");

            return self::FAILURE;
        }

        $data = null;
        if ($this->option('data')) {
            $data = json_decode($this->option('data'), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error('Geçersiz JSON verisi');

                return self::FAILURE;
            }
        }

        $schedule = $this->option('schedule');
        if ($schedule && ! strtotime($schedule)) {
            $this->error('Geçersiz zamanlama tarihi formatı');

            return self::FAILURE;
        }

        $notificationData = [
            'title' => $title,
            'message' => $message,
            'type' => $this->option('type'),
            'target_type' => $target,
            'target_value' => $targetValue,
            'action_url' => $this->option('action-url'),
            'image_url' => $this->option('image-url'),
            'data' => $data,
            'user_type' => $this->option('user-type'),
        ];

        if ($schedule) {
            $notificationData['scheduled_at'] = $schedule;
        }

        return $this->sendNotification($notificationData);
    }

    protected function sendNotification(array $notificationData): int
    {
        try {
            $this->line('');
            $this->info(trans('packages/api::api.commands.sending_push'));

            // Bildirim kaydı oluştur
            $pushNotification = PushNotification::createFromRequest($notificationData, Auth::id());

            if (isset($notificationData['scheduled_at']) && $notificationData['scheduled_at']) {
                $this->info("✅ Bildirim zamanlandı: {$notificationData['scheduled_at']}");
                $this->info("Bildirim ID: {$pushNotification->id}");

                return self::SUCCESS;
            }

            // Hemen gönder
            $result = $this->sendBasedOnTarget($notificationData);

            $this->displayResult($result, $pushNotification);

            return $result['success'] ? self::SUCCESS : self::FAILURE;

        } catch (\Exception $e) {
            $this->error(trans('packages/api::api.commands.notification_failed', ['message' => $e->getMessage()]));
            logger()->error('Push notification command failed', [
                'error' => $e->getMessage(),
                'data' => $notificationData,
            ]);

            return self::FAILURE;
        }
    }

    protected function sendBasedOnTarget(array $notificationData): array
    {
        $target = $notificationData['target_type'];
        $targetValue = $notificationData['target_value'];

        switch ($target) {
            case 'all':
                return $this->pushNotificationService->sendToAll($notificationData);

            case 'platform':
                return $this->pushNotificationService->sendToPlatform($targetValue, $notificationData);

            case 'user_type':
                return $this->pushNotificationService->sendToUserType($targetValue, $notificationData);

            case 'user':
                $userType = $notificationData['user_type'] ?? 'customer';

                return $this->pushNotificationService->sendToUser($userType, (int) $targetValue, $notificationData);

            default:
                throw new \InvalidArgumentException("Geçersiz hedef türü: {$target}");
        }
    }

    protected function displayResult(array $result, PushNotification $pushNotification): void
    {
        $this->line('');

        if ($result['success']) {
            $this->info(trans('packages/api::api.commands.notification_sent', [
                'success' => $result['sent_count'] ?? 0,
                'failed' => $result['failed_count'] ?? 0
            ]));
        } else {
            $this->error(trans('packages/api::api.commands.notification_failed', ['message' => $result['message'] ?? 'Bilinmeyen hata']));
        }

        $this->table([trans('packages/api::api.commands.metric'), trans('packages/api::api.commands.count')], [
            [trans('packages/api::api.commands.successful'), $result['sent_count'] ?? 0],
            [trans('packages/api::api.commands.failed'), $result['failed_count'] ?? 0],
        ]);

        if (isset($result['message']) && ! $result['success']) {
            $this->line("Mesaj: {$result['message']}");
        }

        $this->line("Bildirim ID: {$pushNotification->id}");
        $this->line('');
    }
}
