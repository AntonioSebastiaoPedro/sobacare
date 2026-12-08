<?php

namespace Modules\Shared\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Regra de negócio violada (ex.: horário já ocupado). Os Services lançam-na; a API responde
 * com a mensagem (em português) e o estado HTTP indicado, por omissão 422.
 */
class DomainException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 422, private readonly ?string $errorCode = null)
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    public function render(): JsonResponse
    {
        return response()->json(array_filter([
            'message' => $this->getMessage(),
            'code' => $this->errorCode,
        ]), $this->status);
    }
}
