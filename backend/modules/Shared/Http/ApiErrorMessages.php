<?php

namespace Modules\Shared\Http;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * A plataforma fala sempre português de Angola. O Laravel e o Symfony respondem a alguns erros em inglês
 * ("Unauthenticated.", "No query results for model…", "CSRF token mismatch."…): aqui passam a português.
 * As mensagens escritas pela aplicação (abort(403, '…'), validação) ficam como estão.
 */
class ApiErrorMessages
{
    /**
     * @var array<int, string>
     */
    public const BY_STATUS = [
        401 => 'A sua sessão terminou. Entre outra vez.',
        403 => 'Não tem permissão para esta acção.',
        404 => 'Não encontrado.',
        405 => 'Pedido não permitido.',
        413 => 'O ficheiro é demasiado grande para enviar.',
        419 => 'A página expirou. Recarregue-a e tente outra vez.',
        429 => 'Demasiadas tentativas. Aguarde um pouco e tente outra vez.',
        500 => 'Ocorreu um erro no servidor. Tente outra vez daqui a pouco.',
        503 => 'A SobaCare está em manutenção. Volte daqui a pouco.',
    ];

    /**
     * Mensagens do framework (em inglês) que são substituídas pela mensagem do estado HTTP.
     */
    private const FRAMEWORK = [
        '/^Unauthenticated\.$/',
        '/^This action is unauthorized\.$/',
        '/^No query results for model/',
        '/^The route .+ could not be found\.$/',
        '/^The \w+ method is not supported/',
        '/^CSRF token mismatch\.$/',
        '/^Too Many Attempts\.$/',
        '/^Server Error$/',
        '/^Service Unavailable$/',
        '/^Not Found$/',
        '/^Forbidden$/',
        '/^Unauthorized$/',
        '/^Payload Too Large$/',
        '/^The POST data is too large\.?$/',
    ];

    public static function translate(Response $response): Response
    {
        $status = $response->getStatusCode();
        if (! $response instanceof JsonResponse || $status < 400 || ! isset(self::BY_STATUS[$status])) {
            return $response;
        }

        $data = $response->getData(true);
        $message = is_array($data) ? (string) ($data['message'] ?? '') : '';
        if ($message !== '' && ! self::isFramework($message)) {
            return $response;
        }

        // Em modo de depuração, os erros 500 trazem a excepção verdadeira: não a esconder.
        if ($status === 500 && $message !== 'Server Error' && config('app.debug')) {
            return $response;
        }

        $data['message'] = self::BY_STATUS[$status];

        return $response->setData($data);
    }

    private static function isFramework(string $message): bool
    {
        foreach (self::FRAMEWORK as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }
}
