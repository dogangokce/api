<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Requests;

use Bipanel\Api\Facades\ApiHelper;
use Bipanel\Base\Facades\BaseHelper;
use Bipanel\Support\Http\Requests\Request;
use Illuminate\Validation\Rule;

class RegisterRequest extends Request
{
    public function rules(): array
    {
        return [
            'first_name' => ['nullable', 'required_without:name', 'string', 'max:120', 'min:2'],
            'last_name' => ['nullable', 'required_without:name', 'string', 'max:120', 'min:2'],
            'name' => ['nullable', 'required_without:first_name', 'string', 'max:120', 'min:2'],
            'email' => ['required', 'email', Rule::unique(ApiHelper::getTable()), 'max:60', 'min:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'phone' => ['nullable', 'string', ...BaseHelper::getPhoneValidationRule(true)],
        ];
    }

    public function bodyParameters(): array
    {
        return [
            'first_name' => [
                'description' => trans('packages/api::api.request.first_name_desc'),
                'example' => 'Ahmet',
            ],
            'last_name' => [
                'description' => trans('packages/api::api.request.last_name_desc'),
                'example' => 'Yılmaz',
            ],
            'name' => [
                'description' => trans('packages/api::api.request.name_desc'),
                'example' => 'Ahmet Yılmaz',
            ],
            'email' => [
                'description' => trans('packages/api::api.request.email_desc'),
                'example' => 'ahmet.yilmaz@ornek.com',
            ],
            'password' => [
                'description' => trans('packages/api::api.request.password_desc'),
                'example' => 'guvenli_sifre',
            ],
            'password_confirmation' => [
                'description' => trans('packages/api::api.request.password_confirmation_desc'),
                'example' => 'guvenli_sifre',
            ],
            'phone' => [
                'description' => trans('packages/api::api.request.phone_desc'),
                'example' => '+905001234567',
            ],
        ];
    }
}
