<?php

namespace Modules\Notificacoes\Services;

use Modules\Notificacoes\DTOs\Mensagem;

/** Textos (português de Angola) dos avisos sobre a adesão e o estado das instituições. */
class MensagensDeInstituicao
{
    private const RODAPE_INSTITUICAO = 'Recebe esta mensagem por ser administrador desta instituição na SobaCare.';

    private const RODAPE_EQUIPA = 'Recebe esta mensagem por fazer parte da equipa de administração da SobaCare.';

    /** Mensagem para os administradores da instituição; null quando a transição não justifica aviso. */
    public function estado(string $instituicao, string $de, string $para, ?string $motivo, string $nome): ?Mensagem
    {
        $portal = $this->url('/instituicao');
        $suporte = 'Se tiver dúvidas, responda a este e-mail ou contacte o suporte SobaCare.';
        $comMotivo = $motivo ? ["Motivo: {$motivo}."] : [];
        $saudacao = "Olá, {$nome}";

        return match (true) {
            $de === 'pendente' && $para === 'activa' => new Mensagem(
                "{$instituicao} foi aprovada na SobaCare", $saudacao,
                [
                    "O pedido de adesão de {$instituicao} foi aprovado. O portal da instituição já está disponível.",
                    'Próximos passos: confirme as unidades, acrescente as especialidades e os médicos e defina os turnos. As vagas ficam visíveis aos utentes assim que houver turnos.',
                ],
                "SobaCare: {$instituicao} foi aprovada. O portal da instituição já está disponível.",
                'Entrar no portal', $portal, self::RODAPE_INSTITUICAO,
            ),
            $para === 'rejeitada' => new Mensagem(
                "Pedido de adesão de {$instituicao} não aprovado", $saudacao,
                ["Analisámos o pedido de adesão de {$instituicao} e, por agora, não o podemos aprovar.", ...$comMotivo, $suporte],
                "SobaCare: o pedido de adesão de {$instituicao} não foi aprovado.",
                null, null, self::RODAPE_INSTITUICAO,
            ),
            $para === 'suspensa' => new Mensagem(
                "Acesso de {$instituicao} suspenso", $saudacao,
                [
                    "O acesso de {$instituicao} à SobaCare foi suspenso. Enquanto durar a suspensão, o portal fica fechado e a instituição não aparece na pesquisa pública.",
                    ...$comMotivo,
                    $suporte,
                ],
                "SobaCare: o acesso de {$instituicao} foi suspenso.",
                null, null, self::RODAPE_INSTITUICAO,
            ),
            $de === 'suspensa' && $para === 'activa' => new Mensagem(
                "{$instituicao} foi reactivada", $saudacao,
                ["O acesso de {$instituicao} à SobaCare foi reactivado. O portal e a pesquisa pública voltaram a estar disponíveis."],
                "SobaCare: {$instituicao} foi reactivada.",
                'Entrar no portal', $portal, self::RODAPE_INSTITUICAO,
            ),
            default => null,
        };
    }

    public function novaAdesao(string $instituicao, string $plano, string $provincia, string $responsavel, string $nome): Mensagem
    {
        return new Mensagem(
            "Novo pedido de adesão: {$instituicao}", "Olá, {$nome}",
            [
                "{$instituicao} ({$provincia}) pediu adesão à SobaCare no plano ".mb_strtoupper($plano).'.',
                "Responsável: {$responsavel}.",
                'O pedido aguarda a sua análise em Hospitais & Redes.',
            ],
            "SobaCare: novo pedido de adesão de {$instituicao}.",
            'Analisar o pedido', $this->url('/admin/instituicoes'), self::RODAPE_EQUIPA,
        );
    }

    private function url(string $caminho): string
    {
        return rtrim((string) config('sobacare.frontend_url'), '/').$caminho;
    }
}
