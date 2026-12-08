<?php

namespace Modules\Shared\Contracts;

/**
 * Direito de acesso aos dados (Lei n.º 22/11): cada módulo que guarda dados pessoais de um utilizador
 * regista uma implementação com a tag "personal-data-exporters" e contribui com a sua parte da exportação.
 */
interface PersonalDataExporter
{
    public const TAG = 'personal-data-exporters';

    /** Chave da secção na exportação (ex.: "consultas"). */
    public function section(): string;

    /** @return array<mixed> */
    public function export(string $userId): array;
}
