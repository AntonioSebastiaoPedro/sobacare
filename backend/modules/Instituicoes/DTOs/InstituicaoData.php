<?php

namespace Modules\Instituicoes\DTOs;

use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;
use Modules\Shared\DTOs\Dto;

readonly class InstituicaoData extends Dto
{
    public function __construct(
        public string $nome,
        public TipoInstituicao $tipo,
        public ?string $nif,
        public ?string $email,
        public ?string $telefone,
        public string $provincia,
        public ?string $municipio,
        public ?string $endereco,
        public ?string $descricao,
        public Plano $plano,
        public ModoConectividade $modoConectividade,
    ) {}

    /** @return array<string, mixed> colunas da tabela instituicoes */
    public function toAttributes(): array
    {
        return [
            'nome' => $this->nome,
            'tipo' => $this->tipo,
            'nif' => $this->nif,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'provincia' => $this->provincia,
            'municipio' => $this->municipio,
            'endereco' => $this->endereco,
            'descricao' => $this->descricao,
            'plano' => $this->plano,
            'modo_conectividade' => $this->modoConectividade,
        ];
    }
}
