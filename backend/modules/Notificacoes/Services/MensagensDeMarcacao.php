<?php

namespace Modules\Notificacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;
use Modules\Notificacoes\DTOs\Mensagem;
use Modules\Notificacoes\Enums\TipoNotificacao;

/** Textos (português de Angola) das notificações de marcações. */
class MensagensDeMarcacao
{
    public function para(TipoNotificacao $tipo, MarcacaoSummary $m, ?string $inicioAnterior = null): Mensagem
    {
        $quando = $this->quando($m->inicio);
        $onde = $m->modalidade === 'teleconsulta'
            ? 'Teleconsulta (receberá o acesso antes da hora)'
            : trim(($m->unidadeNome ? "{$m->instituicaoNome} – {$m->unidadeNome}" : $m->instituicaoNome).($m->gabinete ? ", {$m->gabinete}" : ''));
        $detalhes = ["Consulta de {$m->especialidadeNome} com {$m->medicoNome}.", "Data: {$quando}.", "Local: {$onde}.", "Código: {$m->codigo}."];
        $url = rtrim((string) config('sobacare.frontend_url'), '/').'/utente/consultas';
        $nome = strtok($m->pacienteNome, ' ') ?: $m->pacienteNome;

        return match ($tipo) {
            TipoNotificacao::PedidoRecebido => new Mensagem(
                "Pedido de consulta recebido — {$m->codigo}", "Olá, {$nome}",
                ['Recebemos o seu pedido de consulta. A instituição vai confirmá-lo em breve.', ...$detalhes],
                "SobaCare: pedido de consulta {$m->codigo} recebido ({$m->especialidadeNome}, {$quando}). Aguarda confirmação da instituição.",
                'Ver as minhas consultas', $url,
            ),
            TipoNotificacao::ConsultaMarcada, TipoNotificacao::ConsultaConfirmada => new Mensagem(
                "Consulta confirmada — {$quando}", "Olá, {$nome}",
                ['A sua consulta está confirmada.', ...$detalhes, 'Chegue 15 minutos antes e traga o seu B.I.'],
                "SobaCare: consulta confirmada {$quando}, {$m->especialidadeNome} com {$m->medicoNome}. Local: {$onde}. Código {$m->codigo}.",
                'Ver detalhes', $url,
            ),
            TipoNotificacao::ConsultaCancelada => new Mensagem(
                "Consulta cancelada — {$m->codigo}", "Olá, {$nome}",
                ["A consulta de {$m->especialidadeNome} de {$quando} foi cancelada.", ...($m->motivoCancelamento ? ["Motivo: {$m->motivoCancelamento}."] : []), 'Pode marcar uma nova consulta no portal.'],
                "SobaCare: a consulta {$m->codigo} de {$quando} foi cancelada.".($m->motivoCancelamento ? " Motivo: {$m->motivoCancelamento}." : ''),
                'Marcar nova consulta', $url,
            ),
            TipoNotificacao::ConsultaReagendada => new Mensagem(
                "Consulta reagendada para {$quando}", "Olá, {$nome}",
                ['A sua consulta mudou de horário.', ...($inicioAnterior ? ['Horário anterior: '.$this->quando($inicioAnterior).'.'] : []), ...$detalhes],
                "SobaCare: consulta reagendada para {$quando} ({$m->especialidadeNome}, {$m->medicoNome}). Código {$m->codigo}.",
                'Ver detalhes', $url,
            ),
            TipoNotificacao::Lembrete => new Mensagem(
                "Lembrete: consulta {$quando}", "Olá, {$nome}",
                ['Lembramos a sua consulta.', ...$detalhes, 'Se não puder comparecer, cancele ou reagende no portal.'],
                "SobaCare lembra: consulta {$quando}, {$m->especialidadeNome} com {$m->medicoNome}. Local: {$onde}.",
                'Ver ou reagendar', $url,
            ),
            TipoNotificacao::MedicoAusente => new Mensagem(
                "Alteração na sua consulta de {$quando}", "Olá, {$nome}",
                [
                    "{$m->medicoNome} não vai estar disponível na data da sua consulta.",
                    ...$detalhes,
                    'A instituição vai contactá-lo para combinar um novo horário. Se preferir, pode reagendar ou cancelar já no portal.',
                ],
                "SobaCare: {$m->medicoNome} não estará disponível na sua consulta de {$quando} ({$m->codigo}). A instituição vai contactá-lo; pode também reagendar no portal.",
                'Reagendar a consulta', $url,
            ),
        };
    }

    private function quando(string $iso): string
    {
        return CarbonImmutable::parse($iso)->setTimezone(config('app.timezone'))->locale('pt')->translatedFormat('l, d \d\e F \à\s H:i');
    }
}
