<?php

namespace App\Support;

use SimpleXMLElement;

/** Extrai do XML do Lattes as informações mostradas no site do docente. */
class LattesXml
{
    const FORMACAO = [
        'GRADUACAO' => 'Graduação',
        'ESPECIALIZACAO' => 'Especialização',
        'MESTRADO' => 'Mestrado',
        'MESTRADO-PROFISSIONALIZANTE' => 'Mestrado profissionalizante',
        'DOUTORADO' => 'Doutorado',
        'POS-DOUTORADO' => 'Pós-doutorado',
        'LIVRE-DOCENCIA' => 'Livre-docência',
    ];

    const ESTATISTICAS = [
        'Artigos' => '//ARTIGO-PUBLICADO',
        'Livros' => '//LIVRO-PUBLICADO-OU-ORGANIZADO',
        'Capítulos' => '//CAPITULO-DE-LIVRO-PUBLICADO',
        'Orientações de mestrado concluídas' => '//ORIENTACOES-CONCLUIDAS-PARA-MESTRADO',
        'Orientações de doutorado concluídas' => '//ORIENTACOES-CONCLUIDAS-PARA-DOUTORADO',
        'Participações em eventos' => '//PARTICIPACAO-EM-EVENTOS-CONGRESSOS/*',
    ];

    /** @return array{resumo: ?string, formacao: array, estatisticas: array, premios: array, orcid: ?string, perfil: array, producao: array} */
    public static function extrair(SimpleXMLElement $xml): array
    {
        $texto = LattesProducao::texto(...);

        $formacao = [];
        foreach (self::FORMACAO as $tag => $titulo) {
            foreach ($xml->xpath("//FORMACAO-ACADEMICA-TITULACAO/{$tag}") as $f) {
                $formacao[] = [
                    'titulo' => $titulo,
                    'curso' => $texto($f['NOME-CURSO']) ?: null,
                    'instituicao' => $texto($f['NOME-INSTITUICAO']),
                    'ano' => $texto($f['ANO-DE-CONCLUSAO']) ?: $texto($f['ANO-DE-OBTENCAO-DO-TITULO']) ?: null,
                ];
            }
        }

        $premios = array_map(fn ($p) => [
            'nome' => $texto($p['NOME-DO-PREMIO-OU-TITULO']),
            'ano' => $texto($p['ANO-DA-PREMIACAO']) ?: null,
        ], $xml->xpath('//PREMIO-TITULO'));
        usort($premios, fn ($a, $b) => $a['ano'] <=> $b['ano']);

        return [
            'resumo' => $texto($xml->{'DADOS-GERAIS'}->{'RESUMO-CV'}['TEXTO-RESUMO-CV-RH']) ?: null,
            'formacao' => $formacao,
            'estatisticas' => array_map(fn ($caminho) => count($xml->xpath($caminho)), self::ESTATISTICAS),
            'premios' => $premios,
            'orcid' => preg_match('/\d{4}-\d{4}-\d{4}-\d{3}[\dX]/', (string) $xml->{'DADOS-GERAIS'}['ORCID-ID'], $m) ? $m[0] : null,
            'perfil' => LattesProducao::perfil($xml),
            'producao' => LattesProducao::extrair($xml),
        ];
    }
}
