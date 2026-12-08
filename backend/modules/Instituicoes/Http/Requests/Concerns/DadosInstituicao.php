<?php

namespace Modules\Instituicoes\Http\Requests\Concerns;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\DTOs\InstituicaoData;
use Modules\Instituicoes\DTOs\ResponsavelData;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Enums\TipoInstituicao;

/** Regras e DTOs comuns à adesão pública e ao registo pelo super-admin. */
trait DadosInstituicao
{
    /** @return array<string, mixed> */
    protected function regrasInstituicao(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'tipo' => ['required', Rule::enum(TipoInstituicao::class)],
            'nif' => ['nullable', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:160'],
            'telefone' => ['required', 'string', 'regex:/^\+?244\d{9}$/'],
            'provincia' => ['required', Rule::in(config('sobacare.provincias'))],
            'municipio' => ['required', 'string', 'max:80'],
            'endereco' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:2000'],
            'plano' => ['required', Rule::in([Plano::Start->value, Plano::Essential->value, Plano::Professional->value, Plano::Enterprise->value])],
            'modo_conectividade' => ['required', Rule::enum(ModoConectividade::class)],
            'responsavel_nome' => ['required', 'string', 'min:3', 'max:120'],
            'responsavel_email' => ['required', 'email:rfc', 'max:160'],
            'responsavel_telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/'],
        ];
    }

    protected function normalizarTelefones(): void
    {
        foreach (['telefone', 'responsavel_telefone'] as $campo) {
            if ($this->filled($campo)) {
                $this->merge([$campo => preg_replace('/\s+/', '', (string) $this->input($campo))]);
            }
        }
        if ($this->filled('responsavel_email')) {
            $this->merge(['responsavel_email' => mb_strtolower(trim((string) $this->input('responsavel_email')))]);
        }
    }

    public function instituicaoData(): InstituicaoData
    {
        return new InstituicaoData(
            nome: $this->string('nome')->trim()->toString(),
            tipo: TipoInstituicao::from($this->string('tipo')->toString()),
            nif: $this->nullableString('nif'),
            email: $this->nullableString('email'),
            telefone: $this->nullableString('telefone'),
            provincia: $this->string('provincia')->toString(),
            municipio: $this->nullableString('municipio'),
            endereco: $this->nullableString('endereco'),
            descricao: $this->nullableString('descricao'),
            plano: Plano::from($this->string('plano')->toString()),
            modoConectividade: ModoConectividade::from($this->string('modo_conectividade')->toString()),
        );
    }

    public function responsavelData(): ResponsavelData
    {
        return new ResponsavelData(
            nome: $this->string('responsavel_nome')->trim()->toString(),
            email: $this->string('responsavel_email')->toString(),
            telefone: $this->nullableString('responsavel_telefone'),
            password: $this->filled('password') ? $this->string('password')->toString() : null,
        );
    }
}
