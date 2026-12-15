<?php

namespace App\Http\Middleware;

use App\Enums\CredentialTokenType;
use App\Services\CredentialTokenVerifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyMessageToken
{
    /**
     * 驗證訊息建立 API Token。
     */
    public function handle(Request $request, Closure $next): Response
    {
        $result = app(CredentialTokenVerifier::class)->verify(
            $request,
            CredentialTokenType::Message
        );

        if ($result instanceof Response) {
            return $result;
        }

        $request->attributes->set('authenticated_system', $result);

        return $next($request);
    }
}
