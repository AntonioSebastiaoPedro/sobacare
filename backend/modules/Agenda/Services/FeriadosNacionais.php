<?php

namespace Modules\Agenda\Services;

use Carbon\CarbonImmutable;

/**
 * Feriados nacionais de Angola (Lei n.º 10/11, alterada pela Lei n.º 11/18).
 * Pela Lei n.º 11/18, um feriado à terça faz ponte na segunda anterior e um feriado à quinta na sexta seguinte.
 */
class FeriadosNacionais
{
    /** @var array<string, string> mês-dia => nome */
    private const FIXOS = [
        '01-01' => 'Dia do Ano Novo',
        '02-04' => 'Dia do Início da Luta Armada de Libertação Nacional',
        '03-08' => 'Dia Internacional da Mulher',
        '03-23' => 'Dia da Libertação da África Austral',
        '04-04' => 'Dia da Paz e Reconciliação Nacional',
        '05-01' => 'Dia Internacional do Trabalhador',
        '09-17' => 'Dia do Fundador da Nação e do Herói Nacional',
        '11-02' => 'Dia dos Finados',
        '11-11' => 'Dia da Independência Nacional',
        '12-25' => 'Dia de Natal e da Família',
    ];

    /** @var array<int, array<string, string>> */
    private array $cache = [];

    /** @return array<string, string> data (Y-m-d) => nome, com as pontes, por ordem */
    public function doAno(int $ano): array
    {
        if (isset($this->cache[$ano])) {
            return $this->cache[$ano];
        }

        $pascoa = $this->pascoa($ano);
        $feriados = [];
        foreach (self::FIXOS as $mesDia => $nome) {
            $feriados[] = [CarbonImmutable::parse("{$ano}-{$mesDia}"), $nome];
        }
        $feriados[] = [$pascoa->subDays(47), 'Dia do Carnaval'];
        $feriados[] = [$pascoa->subDays(2), 'Sexta-Feira Santa'];

        $dias = [];
        foreach ($feriados as [$dia, $nome]) {
            $dias[$dia->toDateString()] = $nome;
        }
        foreach ($feriados as [$dia, $nome]) {
            $ponte = match ($dia->dayOfWeekIso) {
                2 => $dia->subDay(),
                4 => $dia->addDay(),
                default => null,
            };
            if ($ponte !== null && ! isset($dias[$ponte->toDateString()])) {
                $dias[$ponte->toDateString()] = "{$nome} (ponte)";
            }
        }
        ksort($dias);

        return $this->cache[$ano] = $dias;
    }

    /** @return array<string, string> feriados entre as datas (inclusive) */
    public function entre(CarbonImmutable $de, CarbonImmutable $ate): array
    {
        $dias = [];
        for ($ano = $de->year; $ano <= $ate->year; $ano++) {
            $dias += $this->doAno($ano);
        }

        return array_filter($dias, fn (string $data) => $data >= $de->toDateString() && $data <= $ate->toDateString(), ARRAY_FILTER_USE_KEY);
    }

    public function nome(CarbonImmutable $dia): ?string
    {
        return $this->doAno($dia->year)[$dia->toDateString()] ?? null;
    }

    /** Domingo de Páscoa (calendário gregoriano, algoritmo de Meeus/Jones/Butcher). */
    private function pascoa(int $ano): CarbonImmutable
    {
        $a = $ano % 19;
        $b = intdiv($ano, 100);
        $c = $ano % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return CarbonImmutable::create($ano, $mes, $dia)->startOfDay();
    }
}
