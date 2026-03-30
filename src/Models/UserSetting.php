<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Models;

use Bipanel\Base\Models\BaseModel;
use Bipanel\Base\Models\Concerns\HasUuidsOrIntegerIds;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserSetting extends BaseModel
{
    use HasUuidsOrIntegerIds;

    protected $table = 'user_settings';

    protected $fillable = [
        'user_type',
        'user_id',
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'array',
    ];

    public function user(): MorphTo
    {
        return $this->morphTo('user', 'user_type', 'user_id');
    }

    /**
     * Bir kullanıcı için ayar değerini getir
     */
    public static function getUserSetting(string $userType, int $userId, string $key, $default = null)
    {
        $setting = static::query()
            ->where('user_type', $userType)
            ->where('user_id', $userId)
            ->where('key', $key)
            ->first();

        return $setting ? $setting->value : $default;
    }

    /**
     * Bir kullanıcı için ayar değeri belirle
     */
    public static function setUserSetting(string $userType, int $userId, string $key, $value): self
    {
        return static::query()->updateOrCreate(
            [
                'user_type' => $userType,
                'user_id' => $userId,
                'key' => $key,
            ],
            [
                'value' => $value,
            ]
        );
    }

    /**
     * Bir kullanıcıya ait tüm ayarları getir
     */
    public static function getUserSettings(string $userType, int $userId): array
    {
        $settings = static::query()
            ->where('user_type', $userType)
            ->where('user_id', $userId)
            ->get();

        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->key] = $setting->value;
        }

        return $result;
    }

    /**
     * Bir kullanıcı için birden fazla ayar belirle
     */
    public static function setUserSettings(string $userType, int $userId, array $settings): void
    {
        foreach ($settings as $key => $value) {
            static::setUserSetting($userType, $userId, $key, $value);
        }
    }

    /**
     * Bir kullanıcı için ayarı sil
     */
    public static function deleteUserSetting(string $userType, int $userId, string $key): bool
    {
        return static::query()
            ->where('user_type', $userType)
            ->where('user_id', $userId)
            ->where('key', $key)
            ->delete() > 0;
    }

    /**
     * Bir kullanıcı için biyometrik ayarı getir
     */
    public static function getBiometricEnabled(string $userType, int $userId): bool
    {
        return (bool) static::getUserSetting($userType, $userId, 'biometric_enabled', false);
    }

    /**
     * Bir kullanıcı için biyometrik ayarı belirle
     */
    public static function setBiometricEnabled(string $userType, int $userId, bool $enabled): self
    {
        return static::setUserSetting($userType, $userId, 'biometric_enabled', $enabled);
    }
}
