<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Controllers;

use App\Models\User;
use Bipanel\Api\Facades\ApiHelper;
use Bipanel\Api\Http\Requests\CheckEmailRequest;
use Bipanel\Api\Http\Requests\LoginRequest;
use Bipanel\Api\Http\Requests\RegisterRequest;
use Bipanel\Base\Http\Responses\BaseHttpResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthenticationController extends BaseApiController
{
    /**
     * Kayıt Ol
     *
     * @bodyParam name string required Kullanıcının tam adı.
     * @bodyParam email string required Kullanıcının e-posta adresi.
     * @bodyParam phone string required Kullanıcının telefon numarası.
     * @bodyParam password string required Oluşturulacak kullanıcının şifresi.
     * @bodyParam password_confirmation string required Şifre onayı.
     *
     * @response {
     * "error": false,
     * "data": null,
     * "message": "Başarıyla kayıt oldunuz! Hesabınızı doğrulamak için size bir e-posta gönderdik!"
     * }
     * @response 422 {
     * "message": "Verilen veriler geçersiz.",
     * "errors": {
     *     "name": [
     *         "The name field is required."
     *     ],
     *     "email": [
     *         "The email field is required."
     *     ],
     *     "password": [
     *         "The password field is required."
     *     ]
     *   }
     * }
     *
     * @group Kimlik Doğrulama
     */
    public function register(RegisterRequest $request, BaseHttpResponse $response)
    {
        $request->merge(['password' => Hash::make($request->input('password'))]);

        if (! $request->has('name')) {
            $request->merge(['name' => $request->input('first_name') . ' ' . $request->input('last_name')]);
        }

        $user = ApiHelper::newModel()->create($request->only([
            'first_name',
            'last_name',
            'name',
            'email',
            'phone',
            'password',
        ]));

        if (ApiHelper::getConfig('verify_email')) {
            $token = Hash::make(Str::random(32));

            $user->email_verify_token = $token;
            $user->sendEmailVerificationNotification();
        } else {
            $user->confirmed_at = Carbon::now();
        }

        $user->save();

        return $response
            ->setMessage(trans('packages/api::api.register_success'));
    }

    /**
     * Giriş Yap
     *
     * @bodyParam email string required Kullanıcının e-posta adresi.
     * @bodyParam password string required Kullanıcının şifresi.
     *
     * @response {
     * "error": false,
     * "data": {
     *    "token": "1|aF5s7p3xxx1lVL8hkSrPN72m4wPVpTvTs..."
     * },
     * "message": null
     * }
     *
     * @group Kimlik Doğrulama
     */
    public function login(LoginRequest $request, BaseHttpResponse $response)
    {
        if (
            Auth::guard(ApiHelper::guard())
                ->attempt([
                    'email' => $request->input('email'),
                    'password' => $request->input('password'),
                ])
        ) {
            $user = $request->user(ApiHelper::guard());

            if (empty($user->confirmed_at)) {
                Auth::guard(ApiHelper::guard())->logout();

                return $response
                    ->setError()
                    ->setCode(422)
                    ->setMessage(trans('packages/api::api.email_not_verified'));
            }

            $token = $user->createToken($request->input('token_name', trans('packages/api::api.personal_access_token')));

            return $response
                ->setData(['token' => $token->plainTextToken]);
        }

        return $response
            ->setError()
            ->setCode(422)
            ->setMessage(trans('packages/api::api.login_failed'));
    }

    /**
     * Oturumu Kapat
     *
     * @group Kimlik Doğrulama
     * @authenticated
     */
    public function logout(Request $request, BaseHttpResponse $response)
    {
        if (! $request->user()) {
            abort(401);
        }

        $request->user()->tokens()->delete();

        return $response
            ->setMessage(trans('packages/api::api.logout_success'));
    }

    /**
     * E-posta adresi kontrolü
     *
     * @bodyParam email string required Kullanıcının e-posta adresi.
     *
     * @response {
     *  "error": false,
     *  "data": {
     *     "exists": true
     *  },
     *  "message": null
     *  }
     *
     * @group Kimlik Doğrulama
     */
    public function checkEmail(CheckEmailRequest $request, BaseHttpResponse $response)
    {
        $user = ApiHelper::newModel()->where('email', $request->input('email'))->first();

        $data = [
            'exists' => (bool) $user,
        ];

        if ($user) {
            $data['user'] = [];

            if ($user->first_name || $user->last_name) {
                $data['user']['first_name'] = $user->first_name;
                $data['user']['last_name'] = $user->last_name;
            }

            $data['user']['name'] = $user->name;
            $data['user']['email'] = $user->email;
        }

        return $response
            ->setData($data);
    }
}
