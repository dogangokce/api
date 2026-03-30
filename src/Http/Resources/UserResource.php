<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Resources;

use Bipanel\ACL\Models\User;
use Bipanel\Api\Models\UserSetting;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray($request): array
    {
        $data = [
            'id' => $this->id,
        ];

        if ($this->first_name || $this->last_name) {
            $data['first_name'] = $this->first_name;
            $data['last_name'] = $this->last_name;
        }

        // Ayarlar için kullanıcı türünü al
        $userType = $this->getUserType();

        // Kullanıcı ayarlarını al
        $settings = UserSetting::getUserSettings($userType, $this->getKey());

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

        return [
            ...$data,
            'email' => $this->email,
            'name' => $this->name,
            'phone' => $this->phone,
            'avatar' => $this->avatar_url,
            'dob' => $this->dob,
            'gender' => $this->gender,
            'description' => $this->description,
            'settings' => $settings,
        ];
    }

    /**
     * Model sınıfına göre kullanıcı türünü getir
     */
    protected function getUserType(): string
    {
        $class = get_class($this->resource);

        if (str_contains($class, 'Customer')) {
            return 'customer';
        }

        if (str_contains($class, 'User')) {
            return 'admin';
        }

        return 'user';
    }
}

