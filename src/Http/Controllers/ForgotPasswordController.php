<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use Bipanel\ACL\Traits\SendsPasswordResetEmails;
use Bipanel\Api\Facades\ApiHelper;
use Bipanel\Api\Http\Requests\ForgotPasswordRequest;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends BaseApiController
{
    use SendsPasswordResetEmails;

    /**
     * Şifremi unuttum
     *
     * Belirtilen kullanıcıya şifre sıfırlama bağlantısı gönderir.
     *
     * @bodyParam email string required Kullanıcının e-posta adresi.
     *
     * @group Kimlik Doğrulama
     */
    public function sendResetLinkEmail(ForgotPasswordRequest $request)
    {
        $this->validateEmail($request);

        // Şifre sıfırlama bağlantısını bu kullanıcıya göndereceğiz. Gönderme girişiminden
        // sonra yanıtı inceleyecek ve tam olarak hangi mesajı göstereceğimize
        // karar vereceğiz. Son olarak uygun bir yanıt döneceğiz.
        $response = $this->broker()->sendResetLink(
            $request->only('email')
        );

        return $response == Password::RESET_LINK_SENT
            ? $this->sendResetLinkResponse($request, $response)
            : $this->sendResetLinkFailedResponse($request, $response);
    }

    public function broker()
    {
        return Password::broker(ApiHelper::passwordBroker());
    }
}

