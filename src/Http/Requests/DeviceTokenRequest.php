<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Requests;

use Bipanel\Support\Http\Requests\Request;

class DeviceTokenRequest extends Request
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'in:android,ios'],
            'app_version' => ['nullable', 'string', 'max:50'],
            'device_id' => ['nullable', 'string', 'max:255'],
            'user_type' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => trans('packages/api::api.request.token_required'),
            'token.string' => trans('packages/api::api.request.token_string'),
            'token.max' => trans('packages/api::api.request.token_max'),
            'platform.in' => trans('packages/api::api.request.platform_in'),
            'app_version.max' => trans('packages/api::api.request.app_version_max'),
            'device_id.max' => trans('packages/api::api.request.device_id_max'),
            'user_type.max' => trans('packages/api::api.request.user_type_max'),
            'user_id.integer' => trans('packages/api::api.request.user_id_integer'),
            'user_id.min' => trans('packages/api::api.request.user_id_min'),
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'token' => [
                'description' => trans('packages/api::api.request.fcm_token_desc'),
                'example' => 'bu_bir_ornek_fcm_tokenidir',
            ],
            'platform' => [
                'description' => trans('packages/api::api.request.platform_desc'),
                'example' => 'android',
            ],
            'app_version' => [
                'description' => trans('packages/api::api.request.app_version_desc'),
                'example' => '1.0.0',
            ],
            'device_id' => [
                'description' => trans('packages/api::api.request.device_id_desc'),
                'example' => 'cihaz-123-abc',
            ],
            'user_type' => [
                'description' => trans('packages/api::api.request.user_type_desc'),
                'example' => 'customer',
            ],
            'user_id' => [
                'description' => trans('packages/api::api.request.user_id_desc'),
                'example' => 1,
            ],
        ];
    }
}
