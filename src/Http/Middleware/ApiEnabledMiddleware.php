<?php

/**
 * @author Doğan GÖKÇE <iletisim@dogangokce.com>
 * @project Bipanel CMS API
 * @description Bu dosya, API işlevlerinin sorunsuz çalışması için özel olarak geliştirilmiş bağlantı noktalarını ve temel sınıfları yönetir. Tüm modül Bipanel'e özgü olarak yapılandırılmıştır.
 */

namespace Bipanel\Api\Http\Middleware;

use Bipanel\Api\Facades\ApiHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ApiEnabledMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! ApiHelper::enabled()) {
            return response()->json([
                'error' => true,
                'message' => trans('packages/api::api.api_disabled_message'),
                'data' => null,
            ], \Symfony\Component\HttpFoundation\Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $next($request);
    }
}
