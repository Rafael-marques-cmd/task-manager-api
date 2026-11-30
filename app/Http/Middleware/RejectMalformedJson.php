<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * O Laravel trata um JSON ilegível como corpo vazio, e a validação responde "título obrigatório" (422),
 * escondendo o problema real. Aqui o corpo ilegível vira 400 antes de chegar à validação.
 */
class RejectMalformedJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $body = $request->getContent();

        if ($request->isJson() && $body !== '' && ! json_validate($body)) {
            throw new BadRequestHttpException('O corpo da requisição não é um JSON válido.');
        }

        return $next($request);
    }
}
