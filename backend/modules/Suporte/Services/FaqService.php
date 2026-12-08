<?php

namespace Modules\Suporte\Services;

/** Perguntas frequentes (conteúdo editorial do MVP; passa a ser gerido no admin numa fase seguinte). */
class FaqService
{
    /** @return list<array{pergunta: string, resposta: string, publico: string}> */
    public function listar(?string $publico): array
    {
        $faqs = [
            ['publico' => 'utente', 'pergunta' => 'Como marcar uma nova consulta?', 'resposta' => 'Em Consultas, carregue em "+ Nova Marcação", escolha a especialidade, o médico e o horário. Também pode começar pela pesquisa pública de médicos.'],
            ['publico' => 'utente', 'pergunta' => 'Como cancelar ou reagendar uma marcação?', 'resposta' => 'Em Consultas → Próximas, use "Remarcar" ou "Cancelar". Pelo portal pode fazê-lo até 2 horas antes; depois disso contacte a instituição.'],
            ['publico' => 'utente', 'pergunta' => 'Porque é que a minha consulta está "pendente"?', 'resposta' => 'As marcações feitas no portal são confirmadas pela instituição. Recebe a confirmação por WhatsApp, SMS ou e-mail.'],
            ['publico' => 'utente', 'pergunta' => 'Posso marcar consultas para os meus filhos?', 'resposta' => 'Sim. Adicione-os em Família e escolha-os no primeiro passo da marcação.'],
            ['publico' => 'utente', 'pergunta' => 'Como funciona a teleconsulta?', 'resposta' => 'Escolha a modalidade "Teleconsulta" ao marcar (só com médicos que a oferecem). O acesso por vídeo é enviado antes da hora da consulta.'],
            ['publico' => 'utente', 'pergunta' => 'A SobaCare cobra pelas marcações?', 'resposta' => 'Não. O portal é gratuito para os utentes; o pagamento da consulta é feito directamente na instituição.'],
            ['publico' => 'instituicao', 'pergunta' => 'Como acrescento médicos e horários?', 'resposta' => 'Em Médicos e Escalas registe o médico e, na ficha, adicione os turnos semanais. As vagas aparecem logo aos utentes.'],
            ['publico' => 'instituicao', 'pergunta' => 'O que é o Modo Standalone?', 'resposta' => 'A SobaCare funciona como a agenda da instituição, sem necessidade de integração com outro sistema. Mais tarde pode migrar para a integração por API.'],
            ['publico' => 'instituicao', 'pergunta' => 'Como dou acesso a um médico ou à recepção?', 'resposta' => 'Recepção e administradores: em Equipa. Médicos: na ficha do médico, "Dar acesso ao portal". Cada pessoa recebe um e-mail para definir a palavra-passe.'],
        ];

        return array_values(array_filter($faqs, fn ($f) => $publico === null || $f['publico'] === $publico));
    }
}
