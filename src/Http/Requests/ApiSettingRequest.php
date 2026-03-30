<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Requests;

use Bipanel\Base\Rules\OnOffRule;
use Bipanel\Support\Http\Requests\Request;

class ApiSettingRequest extends Request
{
    public function rules(): array
    {
        return [
            'api_enabled' => [new OnOffRule()],
            'api_key' => ['nullable', 'string', 'max:255'],
            'push_notifications_enabled' => [new OnOffRule()],
            'fcm_project_id' => ['nullable', 'string', 'max:255'],
            'fcm_service_account_path' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'api_enabled' => [
                'description' => 'API\'yi etkinleştir veya devre dışı bırak',
                'example' => 'on',
            ],
            'api_key' => [
                'description' => 'Kimlik doğrulama için API anahtarı (isteğe bağlı)',
                'example' => 'gizli-api-anahtarınız',
            ],
            'push_notifications_enabled' => [
                'description' => 'Anlık bildirimleri etkinleştir veya devre dışı bırak',
                'example' => 'on',
            ],
            'fcm_project_id' => [
                'description' => 'Firebase proje kimliği',
                'example' => 'firebase-projem',
            ],
            'fcm_service_account_path' => [
                'description' => 'Firebase servis hesabı JSON dosyası yolu',
                'example' => 'firebase/service-account.json',
            ],
        ];
    }
}
