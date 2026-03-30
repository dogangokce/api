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

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! ApiHelper::hasApiKey()) {
            return $next($request);
        }

        $apiKey = ApiHelper::getApiKey();
        $requestApiKey = $request->header('X-API-KEY');

        if (! $requestApiKey || $requestApiKey !== $apiKey) {
            return response()->json([
                'message' => trans('packages/api::api.invalid_api_key'),
                'error' => trans('packages/api::api.unauthorized'),
            ], \Symfony\Component\HttpFoundation\Response::HTTP_UNAUTHORIZED);
        }

        return $next($request);
    }
}
