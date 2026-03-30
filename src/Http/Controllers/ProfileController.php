<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\Api\Facades\ApiHelper;
use Bipanel\Api\Http\Requests\UpdateUserSettingsRequest;
use Bipanel\Api\Http\Resources\UserResource;
use Bipanel\Api\Models\UserSetting;
use Bipanel\Base\Facades\BaseHelper;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Bipanel\Media\Facades\RvMedia;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProfileController extends BaseApiController
{
    /**
     * Kullanıcı profil bilgilerini getir.
     *
     * @group Profil
     * @authenticated
     */
    public function getProfile(Request $request, BaseHttpResponse $response)
    {
        return $response->setData(new UserResource($request->user()));
    }

    /**
     * Avatar Güncelle
     *
     * @bodyParam avatar file required Avatar dosyası.
     *
     * @group Profil
     * @authenticated
     */
    public function updateAvatar(Request $request, BaseHttpResponse $response)
    {
        $validator = Validator::make($request->all(), [
            'avatar' => RvMedia::imageValidationRule(),
        ]);

        if ($validator->fails()) {
            return $response
                ->setError()
                ->setCode(422)
                ->setMessage(trans('packages/api::api.data_invalid') . ' ' . implode(' ', $validator->errors()->all()) . '.');
        }

        try {
            $file = RvMedia::handleUpload($request->file('avatar'), 0, 'users');
            if (Arr::get($file, 'error') !== true) {
                $user = $request->user();
                $user->update(['avatar' => $file['data']->url]);

                return $response
                    ->setData([
                        'avatar' => $user->avatar_url,
                    ])
                    ->setMessage(trans('packages/api::api.update_avatar_success'));
            }

            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.update_failed'));
        } catch (Exception $ex) {
            return $response
                ->setError()
                ->setMessage($ex->getMessage());
        }
    }

    /**
     * Profili güncelle
     *
     * @bodyParam name string required Ad.
     * @bodyParam email string E-posta.
     * @bodyParam dob date nullable Doğum tarihi (format: Y-m-d).
     * @bodyParam gender string Cinsiyet (male, female, other).
     * @bodyParam description string Açıklama
     * @bodyParam phone string required Telefon.
     *
     * @group Profil
     * @authenticated
     */
    public function updateProfile(Request $request, BaseHttpResponse $response)
    {
        $user = $request->user();
        $userId = $user->getKey();

        $validator = Validator::make($request->input(), [
            'first_name' => ['nullable', 'required_without:name', 'string', 'max:120', 'min:2'],
            'last_name' => ['nullable', 'required_without:name', 'string', 'max:120', 'min:2'],
            'name' => ['nullable', 'required_without:first_name', 'string', 'max:120', 'min:2'],
            'phone' => ['nullable', 'string', ...BaseHelper::getPhoneValidationRule(true)],
            'dob' => ['nullable', 'string', 'sometimes', 'date_format:' . BaseHelper::getDateFormat(), 'max:20'],
            'gender' => ['nullable', 'string', Rule::in(['male', 'female', 'other'])],
            'description' => ['nullable', 'string', 'max:1000'],
            'email' => [
                'nullable',
                'email',
                'max:60',
                'min:6',
                'unique:' . ApiHelper::getTable() . ',email,' . $userId,
            ],
        ]);

        if ($validator->fails()) {
            return $response
                ->setError()
                ->setCode(422)
                ->setMessage(trans('packages/api::api.data_invalid') . ' ' . implode(' ', $validator->errors()->all()) . '.');
        }

        try {
            $data = $validator->validated();
            $user->fill($data);
            if (! empty($data['dob'])) {
                $user->dob = Carbon::parse($data['dob']);
            }
            $user->save();

            return $response
                ->setData(new UserResource($request->user()))
                ->setMessage(trans('packages/api::api.update_profile_success'));
        } catch (Exception $ex) {
            return $response
                ->setError()
                ->setMessage($ex->getMessage());
        }
    }

    /**
     * Şifreyi güncelle
     *
     * @bodyParam password string required Kullanıcının yeni şifresi.
     * @bodyParam old_password string required Kullanıcının mevcut şifresi.
     *
     * @group Profil
     * @authenticated
     */
    public function updatePassword(Request $request, BaseHttpResponse $response)
    {
        $validator = Validator::make($request->input(), [
            'password' => ['required', 'string', 'min:6', 'max:60'],
            'old_password' => ['required', 'string', 'min:6', 'max:60'],
        ]);

        if ($validator->fails()) {
            return $response
                ->setError()
                ->setCode(422)
                ->setMessage(trans('packages/api::api.data_invalid') . ' ' . implode(' ', $validator->errors()->all()) . '.');
        }

        if (! Hash::check($request->input('old_password'), $request->user()->getAuthPassword())) {
            return $response
                ->setError()
                ->setCode(403)
                ->setMessage(trans('packages/api::api.current_password_invalid'));
        }

        $request->user()->update([
            'password' => Hash::make($request->input('password')),
        ]);

        return $response->setMessage(trans('packages/api::api.update_password_success'));
    }

    /**
     * Kullanıcı ayarlarını getir
     *
     * @group Profil
     * @authenticated
     */
    public function getSettings(Request $request, BaseHttpResponse $response)
    {
        $user = $request->user();
        $userType = $this->getUserType($user);

        $settings = UserSetting::getUserSettings($userType, $user->getKey());

        // Ortak ayarlar için varsayılan değerleri belirle
        $defaultSettings = [
            'biometric_enabled' => false,
            'notification_enabled' => true,
            'language' => 'en',
            'currency' => 'USD',
            'theme' => 'light',
            'timezone' => 'UTC',
        ];

        $settings = array_merge($defaultSettings, $settings);

        return $response->setData($settings);
    }

    /**
     * Kullanıcı ayarlarını güncelle
     *
     * @bodyParam biometric_enabled boolean Biyometrik doğrulamayı etkinleştir/devre dışı bırak.
     * @bodyParam notification_enabled boolean Bildirimleri etkinleştir/devre dışı bırak.
     * @bodyParam language string Kullanıcının tercih ettiği dil.
     * @bodyParam currency string Kullanıcının tercih ettiği para birimi.
     * @bodyParam theme string Kullanıcının tercih ettiği tema (light, dark, auto).
     * @bodyParam timezone string Kullanıcının saat dilimi.
     *
     * @group Profil
     * @authenticated
     */
    public function updateSettings(UpdateUserSettingsRequest $request, BaseHttpResponse $response)
    {
        try {
            $user = $request->user();
            $userType = $this->getUserType($user);

            $validatedData = $request->validated();

            // Her bir ayarı ayrı ayrı güncelle
            foreach ($validatedData as $key => $value) {
                UserSetting::setUserSetting($userType, $user->getKey(), $key, $value);
            }

            // Döndürülecek güncel ayarları al
            $updatedSettings = UserSetting::getUserSettings($userType, $user->getKey());

            return $response
                ->setData([
                    'message' => trans('packages/api::api.settings_updated_success'),
                    'settings' => $updatedSettings,
                ])
                ->setMessage(trans('packages/api::api.settings_updated_success'));
        } catch (Exception $ex) {
            return $response
                ->setError()
                ->setMessage($ex->getMessage());
        }
    }

    /**
     * Model sınıfına göre kullanıcı türünü getir
     */
    protected function getUserType($user): string
    {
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

