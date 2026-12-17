<?php

namespace App\Support;

use App\Models\Atividades;
use App\Models\Lattes;
use Illuminate\Support\Str;

/**
 * O replicado da FFLCH só tem orientações de programas da FFLCH: alunos do PROCAM, pós-doutorandos do IEA etc.
 * ficam de fora. Completa com as que o docente declarou em andamento no Lattes e que o replicado não tem.
 */
class OrientacoesLattes
{
    /** Por quantos anos, desde o início, uma orientação do Lattes ainda conta como em andamento: há quem esqueça de dar baixa */
    const PRAZO = ['Doutorado' => 6, 'Mestrado' => 4, 'Pós-doutorado' => 4, 'Iniciação científica' => 3];

    /** @return array<array{tipo: string, nome: string, detalhe: string, coorientacao: bool, lattes: true}> */
    public static function complemento(?Atividades $atividades, ?Lattes $lattes): array
    {
        $doLattes = $lattes?->perfil['orientacoes'] ?? [];
        if (! $doLattes) {
            return [];
        }
        // quem já está no replicado em andamento, de qualquer tipo, ou já concluiu o mesmo tipo (o Lattes às vezes fica sem baixa);
        // quem concluiu o mestrado pode estar no doutorado
        $conhecidos = array_merge(
            array_map(fn ($o) => [null, self::tokens($o['nome'])], $atividades?->orientacoes ?? []),
            array_map(fn ($o) => [$o['tipo'], self::tokens($o['nome'])], $atividades?->orientacoes_concluidas ?? []),
        );

        $ano = now()->year;
        $lista = [];
        foreach ($doLattes as $o) {
            if ((int) $o['ano'] < $ano - (self::PRAZO[$o['tipo']] ?? 4)) {
                continue;
            }
            $nome = self::tokens($o['nome']);
            if (array_filter($conhecidos, fn ($c) => ($c[0] === null || $c[0] === $o['tipo']) && self::mesmaPessoa($nome, $c[1]))) {
                continue;
            }
            $conhecidos[] = [null, $nome];
            $pos = in_array($o['tipo'], ['Mestrado', 'Doutorado'], true);
            $lista[] = [
                'tipo' => $o['tipo'],
                'nome' => $o['nome'],
                // como no replicado: o programa na pós, o projeto no pós-doutorado e na iniciação científica
                'detalhe' => ($pos ? $o['curso'] : $o['titulo']) ?: ($pos ? $o['titulo'] : $o['curso']),
                'coorientacao' => $o['coorientacao'],
                'lattes' => true,
            ];
        }

        return $lista;
    }

    /** Replicado e Lattes juntos, agrupados por tipo na ordem da página */
    public static function todas(?Atividades $atividades, ?Lattes $lattes): array
    {
        $ordem = array_flip(['Doutorado', 'Mestrado', 'Pós-doutorado', 'Iniciação científica']);
        $todas = array_merge($atividades?->orientacoes ?? [], self::complemento($atividades, $lattes));
        // o replicado já vem na ordem certa; os tipos novos vêm do Lattes e entram no lugar deles
        $tipos = array_values(array_unique(array_column($todas, 'tipo')));
        usort($tipos, fn ($a, $b) => ($ordem[$a] ?? 9) <=> ($ordem[$b] ?? 9));

        return array_merge(array_fill_keys($tipos, []), collect($todas)->groupBy('tipo')->map->all()->all());
    }

    /** @return string[] */
    private static function tokens(string $nome): array
    {
        return array_values(array_diff(preg_split('/[^a-z]+/', Str::lower(Str::ascii($nome)), -1, PREG_SPLIT_NO_EMPTY), ['da', 'de', 'do', 'das', 'dos', 'e']));
    }

    /**
     * "Leticia" e "Letícia", "Leita" e "Leite" (erro de digitação), "Cássia Peguim" e "Cássia Peguim Silva" (nome de casada):
     * mesmo primeiro nome e o resto quase igual, ou um nome contido no outro.
     */
    private static function mesmaPessoa(array $a, array $b): bool
    {
        if (! $a || ! $b || $a[0] !== $b[0]) {
            return false;
        }
        if (levenshtein(implode(' ', $a), implode(' ', $b)) <= 2) {
            return true;
        }
        [$menor, $maior] = count($a) <= count($b) ? [$a, $b] : [$b, $a];

        return count($menor) >= 2 && ! array_diff($menor, $maior);
    }
}
