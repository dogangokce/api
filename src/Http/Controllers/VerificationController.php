<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use App\Models\User;
use Bipanel\Api\Facades\ApiHelper;
use Bipanel\Api\Http\Requests\ResendEmailVerificationRequest;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class VerificationController extends BaseApiController
{
    /**
     * E-posta doğrulamasını yeniden gönder
     *
     * E-posta doğrulama bildirimini yeniden gönderir.
     *
     * @bodyParam email string required Kullanıcının e-posta adresi.
     *
     * @group Kimlik Doğrulama
     */
    public function resend(ResendEmailVerificationRequest $request, BaseHttpResponse $response)
    {
        $user = ApiHelper::newModel()->where(['email' => $request->input('email')])->first();

        if (! $user) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.user_not_found'))
                ->setCode(404);
        }

        /**
         * @var User $user
         */
        if ($user->hasVerifiedEmail()) {
            return $response
                ->setError()
                ->setMessage(trans('packages/api::api.email_already_verified'));
        }

        $token = Hash::make(Str::random(32));

        $user->email_verify_token = $token;
        $user->save();

        $user->sendEmailVerificationNotification();

        return $response
            ->setMessage(trans('packages/api::api.resend_verification_success'));
    }
}
