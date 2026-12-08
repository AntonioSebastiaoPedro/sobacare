<?php

namespace Modules\Pacientes\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Pacientes\Models\Paciente;

/**
 * @mixin Paciente
 */
class PacienteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'processo' => $this->processo,
            'nome' => $this->nome,
            'bi' => $this->bi,
            'data_nascimento' => $this->data_nascimento?->toDateString(),
            'idade' => $this->data_nascimento?->age,
            'sexo' => $this->sexo,
            'telefone' => $this->telefone,
            'email' => $this->email,
            'convenio' => $this->convenio,
            'titular' => $this->titular_id === null,
            'parentesco' => $this->parentesco,
            // Ficha com conta de utente (ou dependente de uma): editável só pelo utente.
            'gerida_pelo_utente' => $this->user_id !== null || $this->titular_id !== null,
            'titular_nome' => $this->whenLoaded('titular', fn () => $this->titular?->nome),
            'registado_em' => $this->created_at?->toIso8601String(),
        ];
    }
}
