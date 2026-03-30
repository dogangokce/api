<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Api\Http\Requests\DeviceTokenRequest;
use Bipanel\Api\Models\DeviceToken;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Exception;
use Illuminate\Http\Request;

class DeviceTokenController extends BaseApiController
{
    /**
     * Cihaz tokenini kaydet veya güncelle
     *
     * Anlık bildirimler için yeni bir cihaz tokeni kaydeder veya mevcut olanı günceller.
     *
     * @bodyParam token string required FCM cihaz tokeni.
     * @bodyParam platform string Cihaz platformu (android, ios).
     * @bodyParam app_version string Uygulama sürümü.
     * @bodyParam device_id string Benzersiz cihaz tanımlayıcı.
     * @bodyParam user_type string Kullanıcı türü (customer, admin).
     * @bodyParam user_id integer Kullanıcı kimliği.
     *
     * @group Cihaz Tokenleri
     */
    public function store(DeviceTokenRequest $request, BaseHttpResponse $response)
    {
        try {
            $deviceToken = DeviceToken::createOrUpdateToken($request->validated());

            return $response
                ->setData([
                    'id' => $deviceToken->id,
                    'token' => $deviceToken->token,
                    'platform' => $deviceToken->platform,
                    'is_active' => $deviceToken->is_active,
                    'created_at' => $deviceToken->created_at,
                    'updated_at' => $deviceToken->updated_at,
                ])
                ->setMessage(trans('packages/api::api.device_token_saved_success'));
        } catch (Exception $e) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.device_token_save_failed', ['error' => $e->getMessage()]))
                ->setCode(500);
        }
    }

    /**
     * Kullanıcının cihaz tokenlerini getir
     *
     * Kimliği doğrulanmış kullanıcı için tüm cihaz tokenlerini getirir.
     *
     * @group Cihaz Tokenleri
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

        $tokens = DeviceToken::active()
            ->forUser($userType, $user->id)
            ->select(['id', 'token', 'platform', 'app_version', 'device_id', 'last_used_at', 'created_at'])
            ->orderBy('last_used_at', 'desc')
            ->get();

        return $response->setData($tokens);
    }

    /**
     * Cihaz tokenini güncelle
     *
     * Mevcut bir cihaz tokenini günceller.
     *
     * @bodyParam platform string Cihaz platformu (android, ios).
     * @bodyParam app_version string Uygulama sürümü.
     * @bodyParam device_id string Benzersiz cihaz tanımlayıcı.
     *
     * @group Cihaz Tokenleri
     */
    public function update(Request $request, int|string $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $deviceToken = DeviceToken::active()
            ->forUser($userType, $user->id)
            ->find($id);

        if (! $deviceToken) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.device_token_not_found'))
                ->setCode(404);
        }

        $deviceToken->update($request->only(['platform', 'app_version', 'device_id']));
        $deviceToken->markAsUsed();

        return $response
            ->setData([
                'id' => $deviceToken->id,
                'token' => $deviceToken->token,
                'platform' => $deviceToken->platform,
                'app_version' => $deviceToken->app_version,
                'device_id' => $deviceToken->device_id,
                'is_active' => $deviceToken->is_active,
                'last_used_at' => $deviceToken->last_used_at,
                'updated_at' => $deviceToken->updated_at,
            ])
            ->setMessage(trans('packages/api::api.device_token_updated_success'));
    }

    /**
     * Cihaz tokenini sil
     *
     * Anlık bildirimleri almayı durdurmak için bir cihaz tokenini siler.
     *
     * @group Cihaz Tokenleri
     */
    public function destroy(Request $request, int|string $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $deviceToken = DeviceToken::forUser($userType, $user->id)->find($id);

        if (! $deviceToken) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.device_token_not_found'))
                ->setCode(404);
        }

        $deviceToken->delete();

        return $response->setMessage(trans('packages/api::api.device_token_deleted_success'));
    }

    /**
     * Token değerine göre cihaz tokenini sil
     *
     * Token değerini kullanarak bir cihaz tokenini siler.
     *
     * @bodyParam token string required Silinecek FCM cihaz tokeni.
     *
     * @group Cihaz Tokenleri
     */
    public function destroyByToken(Request $request, BaseHttpResponse $response)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $deviceToken = DeviceToken::query()->where('token', $request->input('token'))
            ->forUser($userType, $user->id)
            ->first();

        if (! $deviceToken) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.device_token_not_found'))
                ->setCode(404);
        }

        $deviceToken->delete();

        return $response->setMessage(trans('packages/api::api.device_token_deleted_success'));
    }

    /**
     * Cihaz tokenini devre dışı bırak
     *
     * Bir cihaz tokenini silmeden devre dışı bırakır.
     *
     * @group Cihaz Tokenleri
     */
    public function deactivate(Request $request, int|string $id, BaseHttpResponse $response)
    {
        $user = $request->user();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.unauthorized_access'))
                ->setCode(401);
        }

        $userType = $this->getUserType($user);

        $deviceToken = DeviceToken::forUser($userType, $user->id)->find($id);

        if (! $deviceToken) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.device_token_not_found'))
                ->setCode(404);
        }

        $deviceToken->deactivate();

        return $response->setMessage(trans('packages/api::api.device_token_deactivated_success'));
    }

    protected function getUserType($user): string
    {
        // Model sınıfına göre kullanıcı türünü belirle
        $class = get_class($user);

        if (str_contains($class, 'Customer')) {
            return 'customer';
        }

        if (str_contains($class, 'User')) {
            return 'admin';
        }

        return 'user';
    }
}

