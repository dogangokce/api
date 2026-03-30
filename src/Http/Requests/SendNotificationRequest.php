<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Requests;

use Bipanel\Support\Http\Requests\Request;

class SendNotificationRequest extends Request
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string', 'max:500'],
            'target' => ['nullable', 'string', 'in:all,android,ios,customers'],
            'action_url' => ['nullable', 'url', 'max:255'],
            'image_url' => ['nullable', 'url', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => trans('packages/api::api.request.title_required'),
            'title.max' => trans('packages/api::api.request.title_max'),
            'message.required' => trans('packages/api::api.request.message_required'),
            'message.max' => trans('packages/api::api.request.message_max'),
            'target.in' => trans('packages/api::api.request.target_in'),
            'action_url.url' => trans('packages/api::api.request.action_url_url'),
            'action_url.max' => trans('packages/api::api.request.action_url_max'),
            'image_url.url' => trans('packages/api::api.request.image_url_url'),
            'image_url.max' => trans('packages/api::api.request.image_url_max'),
        ];
    }
}
