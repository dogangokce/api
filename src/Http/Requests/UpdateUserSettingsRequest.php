<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Requests;

class UpdateUserSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'biometric_enabled' => ['sometimes', 'boolean'],
            'notification_enabled' => ['sometimes', 'boolean'],
            'language' => ['sometimes', 'string', 'max:10'],
            'currency' => ['sometimes', 'string', 'max:10'],
            'theme' => ['sometimes', 'string', 'in:light,dark,auto'],
            'timezone' => ['sometimes', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'biometric_enabled.boolean' => 'Biyometrik etkinleştirme doğru veya yanlış olmalıdır.',
            'notification_enabled.boolean' => 'Bildirim etkinleştirme doğru veya yanlış olmalıdır.',
            'language.string' => 'Dil geçerli bir metin olmalıdır.',
            'language.max' => 'Dil 10 karakteri geçmemelidir.',
            'currency.string' => 'Para birimi geçerli bir metin olmalıdır.',
            'currency.max' => 'Para birimi 10 karakteri geçmemelidir.',
            'theme.in' => 'Tema şunlardan biri olmalıdır: light, dark, auto.',
            'timezone.string' => 'Saat dilimi geçerli bir metin olmalıdır.',
            'timezone.max' => 'Saat dilimi 50 karakteri geçmemelidir.',
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'biometric_enabled' => [
                'description' => 'Biyometrik kimlik doğrulamayı etkinleştir veya devre dışı bırak',
                'example' => true,
            ],
            'notification_enabled' => [
                'description' => 'Anlık bildirimleri etkinleştir veya devre dışı bırak',
                'example' => true,
            ],
            'language' => [
                'description' => 'Tercih edilen dil kodu',
                'example' => 'tr',
            ],
            'currency' => [
                'description' => 'Tercih edilen para birimi kodu',
                'example' => 'TRY',
            ],
            'theme' => [
                'description' => 'Uygulama tema tercihi',
                'example' => 'light',
            ],
            'timezone' => [
                'description' => 'Kullanıcı saat dilimi',
                'example' => 'Europe/Istanbul',
            ],
        ];
    }
}
