<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Api\Models\PushNotificationRecipient;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Illuminate\Http\Request;

class NotificationController extends BaseApiController
{
    /**
     * Kullanıcı bildirimlerini getir
     *
     * Kimliği doğrulanmış kullanıcı için bildirimleri getirir.
     *
     * @queryParam page integer Sayfalama için sayfa numarası. Örnek: 1
     * @queryParam per_page integer Sayfa başına bildirim sayısı (maks 50). Örnek: 20
     * @queryParam unread_only boolean Sadece okunmamış bildirimleri göster. Örnek: false
     * @queryParam type string Bildirim türüne göre filtrele. Örnek: genel (general)
     *
     * @group Bildirimler
     */
    public function index(Request $request, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);
        $perPage = min($request->input('per_page', 20), 50);

        $query = PushNotificationRecipient::with(['pushNotification'])
            ->forUser($userType, $user->id)
            ->orderBy('created_at', 'desc');

        // Okunma durumuna göre filtrele
        if ($request->boolean('unread_only')) {
            $query->unread();
        }

        // Bildirim türüne göre filtrele
        if ($request->filled('type')) {
            $query->whereHas('pushNotification', function ($q) use ($request) {
                $q->where('type', $request->input('type'));
            });
        }

        $notifications = $query->paginate($perPage);

        // Veriyi dönüştür
        $transformedNotifications = $notifications->getCollection()->map(function ($recipient) {
            $notification = $recipient->pushNotification;

            return [
                'id' => $recipient->id,
                'notification_id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'type' => $notification->type,
                'action_url' => $notification->action_url,
                'image_url' => $notification->image_url,
                'data' => $notification->data,
                'is_read' => $recipient->isRead(),
                'is_clicked' => $recipient->isClicked(),
                'sent_at' => $recipient->sent_at,
                'read_at' => $recipient->read_at,
                'clicked_at' => $recipient->clicked_at,
                'created_at' => $recipient->created_at,
            ];
        });

        return $response->setData([
            'notifications' => $transformedNotifications,
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
                'has_more' => $notifications->hasMorePages(),
            ],
            'unread_count' => PushNotificationRecipient::forUser($userType, $user->id)->unread()->count(),
        ]);
    }

    /**
     * Bildirimi okundu olarak işaretle
     *
     * Kimliği doğrulanmış kullanıcı için belirli bir bildirimi okundu olarak işaretler.
     *
     * @group Bildirimler
     */
    public function markAsRead(Request $request, int $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $recipient = PushNotificationRecipient::forUser($userType, $user->id)->find($id);

        if (! $recipient) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.notification_not_found'))
                ->setCode(404);
        }

        $recipient->markAsRead();

        return $response->setMessage(trans('packages/api::api.notification_marked_as_read'));
    }

    /**
     * Bildirimi tıklandı olarak işaretle
     *
     * Kullanıcı bildirime dokunduğunda tıklandı olarak işaretler.
     *
     * @group Bildirimler
     */
    public function markAsClicked(Request $request, int $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $recipient = PushNotificationRecipient::forUser($userType, $user->id)->find($id);

        if (! $recipient) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.notification_not_found'))
                ->setCode(404);
        }

        $recipient->markAsClicked();

        return $response->setMessage(trans('packages/api::api.notification_marked_as_clicked'));
    }

    /**
     * Tüm bildirimleri okundu olarak işaretle
     *
     * Kimliği doğrulanmış kullanıcı için tüm bildirimleri okundu olarak işaretler.
     *
     * @group Bildirimler
     */
    public function markAllAsRead(Request $request, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $count = PushNotificationRecipient::forUser($userType, $user->id)
            ->unread()
            ->update([
                'status' => 'read',
                'read_at' => now(),
            ]);

        return $response
            ->setData(['marked_count' => $count])
            ->setMessage(trans('packages/api::api.notifications_marked_as_read', ['count' => $count]));
    }

    /**
     * Bildirim istatistiklerini getir
     *
     * Kimliği doğrulanmış kullanıcı için bildirim istatistiklerini getirir.
     *
     * @group Bildirimler
     */
    public function getStats(Request $request, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $stats = [
            'total' => PushNotificationRecipient::forUser($userType, $user->id)->count(),
            'unread' => PushNotificationRecipient::forUser($userType, $user->id)->unread()->count(),
            'read' => PushNotificationRecipient::forUser($userType, $user->id)->read()->count(),
            'clicked' => PushNotificationRecipient::forUser($userType, $user->id)->whereNotNull('clicked_at')->count(),
        ];

        return $response->setData($stats);
    }

    /**
     * Bildirimi sil
     *
     * Bir bildirimi kullanıcının listesinden siler.
     *
     * @group Bildirimler
     */
    public function destroy(Request $request, int $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $recipient = PushNotificationRecipient::forUser($userType, $user->id)->find($id);

        if (! $recipient) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.notification_not_found'))
                ->setCode(404);
        }

        $recipient->delete();

        return $response->setMessage(trans('packages/api::api.notification_deleted_success'));
    }

    protected function getUserType($user): string
    {
        // Model sınıfına göre kullanıcı türünü belirle
        $class = $user::class;

        if (str_contains($class, 'Customer')) {
            return 'customer';
        }

        if (str_contains($class, 'User')) {
            return 'admin';
        }

        return 'user';
    }
}

