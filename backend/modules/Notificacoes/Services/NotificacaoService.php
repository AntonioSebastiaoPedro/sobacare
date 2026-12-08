<?php

namespace Modules\Notificacoes\Services;

use Illuminate\Support\Facades\Log;
use Modules\Identidade\Contracts\DTOs\UserSummary;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Notificacoes\DTOs\Mensagem;
use Modules\Notificacoes\Enums\TipoNotificacao;
use Modules\Notificacoes\Repositories\Contracts\NotificacaoRepositoryInterface;
use Modules\Notificacoes\Services\Canais\Canal;
use Throwable;

/**
 * Envia uma notificação de marcação pelos canais certos:
 * WhatsApp (primário); SMS só se o WhatsApp estiver desligado nas preferências; e-mail como complemento.
 * Pacientes sem conta (registados na recepção) recebem por WhatsApp e e-mail, se houver contactos.
 */
class NotificacaoService
{
    /** @param array<string, Canal> $canais indexados pelo nome */
    public function __construct(
        private readonly array $canais,
        private readonly MensagensDeMarcacao $mensagens,
        private readonly NotificacaoRepositoryInterface $registo,
        private readonly UserDirectory $users,
        private readonly MensagensDeInstituicao $mensagensDeInstituicao,
        private readonly InstituicaoDirectory $instituicoes,
    ) {}

    public function notificarMarcacao(TipoNotificacao $tipo, MarcacaoSummary $marcacao, ?string $inicioAnterior = null): void
    {
        $mensagem = $this->mensagens->para($tipo, $marcacao, $inicioAnterior);
        $preferencias = $this->preferencias($marcacao->contaUserId);

        $destinos = [];
        if ($marcacao->pacienteTelefone) {
            if ($preferencias['whatsapp'] ?? true) {
                $destinos['whatsapp'] = $marcacao->pacienteTelefone;
            } elseif ($preferencias['sms'] ?? true) {
                $destinos['sms'] = $marcacao->pacienteTelefone;
            }
        }
        if ($marcacao->pacienteEmail && ($preferencias['email'] ?? true)) {
            $destinos['email'] = $marcacao->pacienteEmail;
        }

        foreach ($destinos as $canal => $destino) {
            $this->enviar($canal, $destino, $mensagem, $tipo, $marcacao);
        }
    }

    /** Resposta da equipa SobaCare a um ticket: só por e-mail (complementar). */
    public function avisarRespostaDeSuporte(string $userId, string $ticketId, string $codigo, string $assunto, string $resposta): void
    {
        $conta = $this->users->find($userId);
        if ($conta === null || ($conta->preferenciasNotificacao['email'] ?? true) === false) {
            return;
        }

        $this->enviarEmailAConta($conta, new Mensagem(
            assunto: "Resposta ao pedido de suporte {$codigo}",
            saudacao: 'Olá, '.(strtok($conta->nome, ' ') ?: $conta->nome),
            linhas: ["A equipa SobaCare respondeu ao seu pedido \"{$assunto}\":", mb_strimwidth($resposta, 0, 600, '…')],
            textoCurto: "SobaCare: resposta ao pedido {$codigo}.",
            accaoTexto: 'Ver o pedido',
            accaoUrl: rtrim((string) config('sobacare.frontend_url'), '/').($conta->papel === 'utente' ? '/utente/suporte' : '/instituicao/suporte'),
        ), 'suporte_resposta', $ticketId);
    }

    /**
     * Aprovação, rejeição, suspensão ou reactivação: e-mail aos administradores activos da instituição.
     * É um aviso de serviço (contrato), por isso não depende das preferências de notificação.
     */
    public function avisarEstadoInstituicao(string $instituicaoId, string $de, string $para, ?string $motivo): void
    {
        $instituicao = $this->instituicoes->find($instituicaoId);
        if ($instituicao === null) {
            return;
        }

        foreach ($this->users->findMany($this->instituicoes->administradoresDe($instituicaoId)) as $conta) {
            $mensagem = $this->mensagensDeInstituicao->estado($instituicao->nome, $de, $para, $motivo, $this->primeiroNome($conta));
            if ($mensagem === null) {
                return;
            }
            if ($conta->activo) {
                $this->enviarEmailAConta($conta, $mensagem, "instituicao_{$para}", $instituicaoId);
            }
        }
    }

    /** Novo pedido de adesão: e-mail a todos os super-admins activos. */
    public function avisarNovaAdesao(string $instituicaoId, string $responsavelId): void
    {
        $instituicao = $this->instituicoes->find($instituicaoId);
        if ($instituicao === null) {
            return;
        }
        $responsavel = $this->users->find($responsavelId);
        $quem = $responsavel ? "{$responsavel->nome} ({$responsavel->email})" : '—';

        foreach ($this->users->superAdmins() as $conta) {
            $this->enviarEmailAConta(
                $conta,
                $this->mensagensDeInstituicao->novaAdesao($instituicao->nome, $instituicao->plano, $instituicao->provincia, $quem, $this->primeiroNome($conta)),
                'adesao_solicitada',
                $instituicaoId,
            );
        }
    }

    private function enviarEmailAConta(UserSummary $conta, Mensagem $mensagem, string $tipo, ?string $referenciaId): void
    {
        try {
            $this->canais['email']->enviar($conta->email, $mensagem);
            $estado = 'enviada';
            $erro = null;
        } catch (Throwable $e) {
            Log::warning("Falha ao enviar {$tipo} por e-mail: {$e->getMessage()}");
            $estado = 'falhou';
            $erro = mb_substr($e->getMessage(), 0, 250);
        }

        $this->registo->create([
            'user_id' => $conta->id, 'canal' => 'email', 'destino' => $conta->email, 'tipo' => $tipo,
            'referencia_id' => $referenciaId, 'estado' => $estado, 'erro' => $erro,
        ]);
    }

    private function primeiroNome(UserSummary $conta): string
    {
        return strtok($conta->nome, ' ') ?: $conta->nome;
    }

    private function enviar(string $canal, string $destino, Mensagem $mensagem, TipoNotificacao $tipo, MarcacaoSummary $marcacao): void
    {
        if ($this->registo->jaEnviada($marcacao->id, $tipo->value, $canal)) {
            return;
        }

        try {
            $this->canais[$canal]->enviar($destino, $mensagem);
            $estado = 'enviada';
            $erro = null;
        } catch (Throwable $e) {
            // Um canal em baixo não impede os outros; fica registado para o suporte.
            Log::warning("Falha ao enviar {$tipo->value} por {$canal}: {$e->getMessage()}");
            $estado = 'falhou';
            $erro = mb_substr($e->getMessage(), 0, 250);
        }

        $this->registo->create([
            'user_id' => $marcacao->contaUserId,
            'canal' => $canal,
            'destino' => $destino,
            'tipo' => $tipo->value,
            'referencia_id' => $marcacao->id,
            'estado' => $estado,
            'erro' => $erro,
        ]);
    }

    /** @return array<string, bool> */
    private function preferencias(?string $userId): array
    {
        $conta = $userId !== null ? $this->users->find($userId) : null;

        return $conta === null ? [] : $conta->preferenciasNotificacao;
    }
}
