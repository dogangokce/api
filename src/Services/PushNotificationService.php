<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Services;

use Bipanel\Api\Models\DeviceToken;
use Bipanel\Api\Models\PushNotification;
use Bipanel\Api\Models\PushNotificationRecipient;
use Carbon\Carbon;
use Exception;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PushNotificationService
{
    protected string $fcmV1Url = 'https://fcm.googleapis.com/v1/projects/{project_id}/messages:send';

    protected ?string $accessToken = null;

    public function sendToAll(array $notification): array
    {
        $tokens = DeviceToken::query()->active()->get();

        if ($tokens->isEmpty()) {
            return [
                'success' => false,
                'message' => trans('packages/api::api.no_active_tokens'),
                'sent_count' => 0,
                'failed_count' => 0,
            ];
        }

        // Bildirimi veritabanına kaydet
        $pushNotification = $this->saveNotificationToDatabase($notification, 'all');

        return $this->sendToDeviceTokens($tokens, $notification, $pushNotification);
    }

    public function sendToPlatform(string $platform, array $notification): array
    {
        $tokens = DeviceToken::query()
            ->active()
            ->forPlatform($platform)
            ->get();

        if ($tokens->isEmpty()) {
            return [
                'success' => false,
                'message' => trans('packages/api::api.no_active_platform_tokens', ['platform' => $platform]),
                'sent_count' => 0,
                'failed_count' => 0,
            ];
        }

        // Bildirimi veritabanına kaydet
        $pushNotification = $this->saveNotificationToDatabase($notification, 'platform', $platform);

        return $this->sendToDeviceTokens($tokens, $notification, $pushNotification);
    }

    public function sendToUserType(string $userType, array $notification): array
    {
        $tokens = DeviceToken::query()
            ->active()
            ->where('user_type', $userType)
            ->get();

        if ($tokens->isEmpty()) {
            return [
                'success' => false,
                'message' => trans('packages/api::api.no_tokens_for_user_type', ['type' => $userType]),
                'sent_count' => 0,
                'failed_count' => 0,
            ];
        }

        // Bildirimi veritabanına kaydet
        $pushNotification = $this->saveNotificationToDatabase($notification, 'user_type', $userType);

        return $this->sendToDeviceTokens($tokens, $notification, $pushNotification);
    }

    public function sendToUser(string $userType, int $userId, array $notification): array
    {
        $tokens = DeviceToken::query()
            ->active()
            ->forUser($userType, $userId)
            ->get();

        if ($tokens->isEmpty()) {
            return [
                'success' => false,
                'message' => trans('packages/api::api.no_tokens_for_user', ['user' => "{$userType}#{$userId}"]),
                'sent_count' => 0,
                'failed_count' => 0,
            ];
        }

        // Bildirimi veritabanına kaydet
        $pushNotification = $this->saveNotificationToDatabase($notification, 'user', $userId);

        return $this->sendToDeviceTokens($tokens, $notification, $pushNotification);
    }

    public function sendToDeviceTokens($deviceTokens, array $notification, PushNotification $pushNotification): array
    {
        $tokens = $deviceTokens->pluck('token')->toArray();

        $projectId = setting('fcm_project_id');
        $serviceAccountPath = setting('fcm_service_account_path');

        if (empty($projectId) || empty($serviceAccountPath)) {
            $pushNotification->markAsFailed(trans('packages/api::api.fcm_config_incomplete'));

            return [
                'success' => false,
                'message' => trans('packages/api::api.fcm_not_configured_error'),
                'sent_count' => 0,
                'failed_count' => count($tokens),
            ];
        }

        // FCM v1 API için erişim belirteci(token) al
        try {
            $accessToken = $this->getAccessToken($serviceAccountPath);
        } catch (Exception $e) {
            $pushNotification->markAsFailed(trans('packages/api::api.failed_to_get_fcm_token', ['error' => $e->getMessage()]));

            return [
                'success' => false,
                'message' => trans('packages/api::api.failed_to_authenticate_fcm', ['error' => $e->getMessage()]),
                'sent_count' => 0,
                'failed_count' => count($tokens),
            ];
        }

        // İzleme için alıcı kayıtları oluştur
        foreach ($deviceTokens as $deviceToken) {
            PushNotificationRecipient::createForUser(
                $pushNotification->id,
                $deviceToken->user_type ?? 'unknown',
                $deviceToken->user_id ?? 0,
                $deviceToken->token,
                $deviceToken->platform
            );
        }

        $sentCount = 0;
        $failedCount = 0;
        $invalidTokens = [];

        // FCM v1 API toplu olarak değil, bireysel token'lara gönderir
        foreach ($deviceTokens as $deviceToken) {
            $result = $this->sendToSingleToken($deviceToken->token, $notification, $accessToken, $projectId, $deviceToken, $pushNotification);
            if ($result['success']) {
                $sentCount++;
            } else {
                $failedCount++;
                if ($result['invalid_token']) {
                    $invalidTokens[] = $deviceToken->token;
                }
            }
        }

        // Geçersiz token'ları kaldır
        if (! empty($invalidTokens)) {
            DeviceToken::query()->whereIn('token', $invalidTokens)->delete();
        }

        // Bildirim durumunu güncelle
        $pushNotification->markAsSent($sentCount, $failedCount);

        return [
            'success' => $sentCount > 0,
            'message' => $sentCount > 0
                ? trans('packages/api::api.successfully_sent_to_devices', ['count' => $sentCount])
                : trans('packages/api::api.failed_to_send_to_any_devices'),
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'removed_invalid_tokens' => count($invalidTokens),
        ];
    }

    protected function sendToSingleToken(string $token, array $notification, string $accessToken, string $projectId, $deviceToken = null, ?PushNotification $pushNotification = null): array
    {
        try {
            $url = str_replace('{project_id}', $projectId, $this->fcmV1Url);

            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $notification['title'],
                        'body' => $notification['message'],
                    ],
                    'data' => [
                        'title' => $notification['title'],
                        'message' => $notification['message'],
                        'action_url' => $notification['action_url'] ?? '',
                        'image_url' => $notification['image_url'] ?? '',
                        'type' => $notification['type'] ?? 'general',
                        'sent_at' => Carbon::now()->toISOString(),
                    ],
                ],
            ];

            // Varsa bildirime resim ekle
            if (! empty($notification['image_url'])) {
                $payload['message']['notification']['image'] = $notification['image_url'];
            }

            // Android'e özel yapılandırma ekle
            $payload['message']['android'] = [
                'notification' => [
                    'click_action' => $notification['action_url'] ?? '',
                    'sound' => 'default',
                ],
                'priority' => 'high',
            ];

            // iOS'a özel yapılandırma ekle
            $payload['message']['apns'] = [
                'payload' => [
                    'aps' => [
                        'alert' => [
                            'title' => $notification['title'],
                            'body' => $notification['message'],
                        ],
                        'sound' => 'default',
                        'badge' => 1,
                    ],
                ],
            ];

            if (! empty($notification['action_url'])) {
                $payload['message']['apns']['payload']['aps']['category'] = 'OPEN_URL';
            }

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ])->post($url, $payload);

            if ($response->successful()) {
                // Mümkünse alıcı durumunu güncelle
                if ($deviceToken && $pushNotification) {
                    /** @var \Bipanel\Api\Models\PushNotificationRecipient $recipient */
                    $recipient = PushNotificationRecipient::query()
                        ->where('push_notification_id', $pushNotification->id)
                        ->where('device_token', $token)
                        ->first();

                    if ($recipient) {
                        $recipient->update([
                            'status' => 'delivered',
                            'delivered_at' => Carbon::now(),
                            'fcm_response' => $response->json(),
                        ]);
                    }
                }

                return [
                    'success' => true,
                    'invalid_token' => false,
                ];
            } else {
                $responseData = $response->json();
                $isInvalidToken = $this->isInvalidTokenError($responseData);

                // Mümkünse alıcı durumunu güncelle
                if ($deviceToken && $pushNotification) {
                    /** @var \Bipanel\Api\Models\PushNotificationRecipient $recipient */
                    $recipient = PushNotificationRecipient::query()
                        ->where('push_notification_id', $pushNotification->id)
                        ->where('device_token', $token)
                        ->first();

                    if ($recipient) {
                        $recipient->markAsFailed(
                            $responseData['error']['message'] ?? trans('packages/api::api.unknown_error'),
                            $responseData
                        );
                    }
                }

                Log::error('FCM v1 isteği başarısız oldu', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'token' => substr($token, 0, 20) . '...',
                ]);

                return [
                    'success' => false,
                    'invalid_token' => $isInvalidToken,
                ];
            }
        } catch (Exception $e) {
            Log::error('FCM v1 gönderim hatası: ' . $e->getMessage(), [
                'token' => substr($token, 0, 20) . '...',
                'notification' => $notification,
            ]);

            return [
                'success' => false,
                'invalid_token' => false,
            ];
        }
    }

    protected function getAccessToken(string $serviceAccountPath): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            // Yolun tam yol mu yoksa depolama alanına göreceli mi olduğunu kontrol et
            if (! file_exists($serviceAccountPath)) {
                $serviceAccountPath = storage_path('app/' . $serviceAccountPath);
            }

            if (! file_exists($serviceAccountPath)) {
                throw new Exception(trans('packages/api::api.service_account_not_found', ['path' => $serviceAccountPath]));
            }

            $serviceAccountJson = json_decode(file_get_contents($serviceAccountPath), true);

            if (! $serviceAccountJson) {
                throw new Exception(trans('packages/api::api.invalid_service_account_json'));
            }

            $credentials = new ServiceAccountCredentials(
                'https://www.googleapis.com/auth/firebase.messaging',
                $serviceAccountJson
            );

            $httpHandler = HttpHandlerFactory::build();
            $token = $credentials->fetchAuthToken($httpHandler);

            if (! isset($token['access_token'])) {
                throw new Exception(trans('packages/api::api.failed_to_get_access_token'));
            }

            $this->accessToken = $token['access_token'];

            return $this->accessToken;

        } catch (Exception $e) {
            Log::error('FCM erişim belirteci alınamadı: ' . $e->getMessage());

            throw $e;
        }
    }

    protected function isInvalidTokenError(array $responseData): bool
    {
        if (! isset($responseData['error']['details'])) {
            return false;
        }

        foreach ($responseData['error']['details'] as $detail) {
            if (isset($detail['errorCode']) &&
                in_array($detail['errorCode'], ['UNREGISTERED', 'INVALID_ARGUMENT'])) {
                return true;
            }
        }

        // Ana hata kodunu da kontrol et
        if (isset($responseData['error']['status']) &&
            in_array($responseData['error']['status'], ['NOT_FOUND', 'INVALID_ARGUMENT'])) {
            return true;
        }

        return false;
    }

    public function validateNotification(array $notification): array
    {
        $errors = [];

        if (empty($notification['title'])) {
            $errors[] = trans('packages/api::api.title_required');
        } elseif (strlen($notification['title']) > 100) {
            $errors[] = trans('packages/api::api.title_max');
        }

        if (empty($notification['message'])) {
            $errors[] = trans('packages/api::api.message_required');
        } elseif (strlen($notification['message']) > 500) {
            $errors[] = trans('packages/api::api.message_max');
        }

        if (! empty($notification['action_url']) && ! filter_var($notification['action_url'], FILTER_VALIDATE_URL)) {
            $errors[] = trans('packages/api::api.invalid_action_url');
        }

        if (! empty($notification['image_url']) && ! filter_var($notification['image_url'], FILTER_VALIDATE_URL)) {
            $errors[] = trans('packages/api::api.invalid_image_url');
        }

        return $errors;
    }

    public function getDeviceTokensCount(): array
    {
        return [
            'total' => DeviceToken::query()->active()->count(),
            'android' => DeviceToken::query()->active()->forPlatform('android')->count(),
            'ios' => DeviceToken::query()->active()->forPlatform('ios')->count(),
            'customers' => DeviceToken::query()->active()->where('user_type', 'customer')->count(),
        ];
    }

    protected function saveNotificationToDatabase(array $notification, string $targetType, ?string $targetValue = null): PushNotification
    {
        return PushNotification::createFromRequest([
            'title' => $notification['title'],
            'message' => $notification['message'],
            'type' => $notification['type'] ?? 'general',
            'target_type' => $targetType,
            'target_value' => $targetValue,
            'action_url' => $notification['action_url'] ?? null,
            'image_url' => $notification['image_url'] ?? null,
            'data' => $notification['data'] ?? null,
        ], Auth::id());
    }
}
