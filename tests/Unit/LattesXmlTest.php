<?php

namespace Tests\Unit;

use App\Support\LattesXml;
use PHPUnit\Framework\TestCase;

class LattesXmlTest extends TestCase
{
    private function extrair(string $miolo): array
    {
        return LattesXml::extrair(simplexml_load_string("<CURRICULO-VITAE><DADOS-GERAIS/>{$miolo}</CURRICULO-VITAE>"));
    }

    private function no(string $tag, string $basicos, string $detalhes = ''): string
    {
        return "<{$tag}><DADOS-BASICOS-{$tag} {$basicos}/><DETALHAMENTO-{$tag} {$detalhes}/></{$tag}>";
    }

    public function test_supervisao_de_pos_doutorado_nao_tem_titulo_e_nao_pode_sumir(): void
    {
        $l = $this->extrair(
            $this->no('ORIENTACOES-CONCLUIDAS-PARA-POS-DOUTORADO', 'TITULO="" ANO="2024"', 'NOME-DO-ORIENTADO="Fulana" NOME-DA-INSTITUICAO="USP"')
            .$this->no('ORIENTACAO-EM-ANDAMENTO-DE-POS-DOUTORADO', 'NATUREZA="Supervisão de pós-doutorado" TITULO-DO-TRABALHO="" ANO="2026"', 'NOME-DO-ORIENTANDO="Beltrano"')
        );

        $this->assertSame(1, $l['estatisticas']['Supervisões de pós-doutorado concluídas']);
        $this->assertSame(['Fulana', 'USP'], [$l['producao']['Orientações']['Pós-doutorado'][0]['titulo'], $l['producao']['Orientações']['Pós-doutorado'][0]['detalhe']]);
        $this->assertSame('Beltrano', $l['producao']['Orientações']['Em andamento'][0]['titulo']);
        $this->assertSame('Supervisão de pós-doutorado', $l['producao']['Orientações']['Em andamento'][0]['detalhe']);
    }

    public function test_registro_sem_titulo_continua_contado(): void
    {
        $l = $this->extrair(
            $this->no('ARTIGO-PUBLICADO', 'TITULO-DO-ARTIGO="" ANO-DO-ARTIGO="2025"', 'TITULO-DO-PERIODICO-OU-REVISTA="Revista X"')
            .$this->no('ARTIGO-PUBLICADO', 'TITULO-DO-ARTIGO="" TITULO-DO-ARTIGO-INGLES="In English" ANO-DO-ARTIGO="2024"')
        );

        $this->assertSame(2, $l['estatisticas']['Artigos']);
        $this->assertSame(['Sem título no Lattes', 'In English'], array_column($l['producao']['Publicações']['Artigos em periódicos'], 'titulo'));
    }

    public function test_eventos_e_bancas_sao_contados_em_separado(): void
    {
        $l = $this->extrair(
            $this->no('PARTICIPACAO-EM-SEMINARIO', 'TITULO="A" ANO="2015"')
            .$this->no('APRESENTACAO-DE-TRABALHO', 'TITULO="B" ANO="2016"').$this->no('APRESENTACAO-DE-TRABALHO', 'TITULO="C" ANO="2017"')
            .$this->no('PARTICIPACAO-EM-BANCA-DE-MESTRADO', 'TITULO="D" ANO="2018"')
            .$this->no('PARTICIPACAO-EM-BANCA-DE-EXAME-QUALIFICACAO', 'TITULO="E" ANO="2018"')
        );

        $this->assertSame(1, $l['estatisticas']['Participações em eventos']);
        $this->assertSame(2, $l['estatisticas']['Apresentações de trabalho']);
        $this->assertSame(2, $l['estatisticas']['Participações em bancas']);
    }

    public function test_projetos_com_o_mesmo_nome_em_periodos_diferentes(): void
    {
        $p = fn ($inicio, $fim, $situacao) => "<PROJETO-DE-PESQUISA NOME-DO-PROJETO=\"Temático\" ANO-INICIO=\"{$inicio}\" ANO-FIM=\"{$fim}\" SITUACAO=\"{$situacao}\"/>";
        $projetos = $this->extrair($p('2010', '2016', 'CONCLUIDO').$p('2017', '2021', 'CONCLUIDO').$p('2017', '2021', 'CONCLUIDO').$p('2018', '', 'DESATIVADO'))['perfil']['projetos'];

        $this->assertSame(['2018', '2017', '2010'], array_column($projetos, 'inicio'));
        $this->assertTrue($projetos[0]['desativado']);
    }

    public function test_curso_nao_concluido_fica_marcado(): void
    {
        $l = $this->extrair('<FORMACAO-ACADEMICA-TITULACAO><GRADUACAO NOME-CURSO="Física" STATUS-DO-CURSO="INCOMPLETO"/><MESTRADO NOME-CURSO="Letras" STATUS-DO-CURSO="CONCLUIDO"/></FORMACAO-ACADEMICA-TITULACAO>');

        $this->assertSame(['incompleto', null], array_column($l['formacao'], 'situacao'));
    }

    public function test_so_conserta_interrogacao_que_nao_pode_ser_de_verdade(): void
    {
        $casos = [
            'Brazil?s crisis' => 'Brazil’s crisis',
            'L?histoire et l?art' => 'L’histoire et l’art',
            'veem ?alto risco? na candidatura' => 'veem “alto risco” na candidatura',
            'Constituinte de 1933 ? 34' => 'Constituinte de 1933 – 34',
            'Mesmas instituições, mesmos resultados? Comparando' => 'Mesmas instituições, mesmos resultados? Comparando',
            'Por quê? Para quem?' => 'Por quê? Para quem?',
            'Que faire ? Une étude' => 'Que faire ? Une étude',
            'a m?fia' => 'a m?fia',
        ];
        foreach ($casos as $entrada => $saida) {
            $l = $this->extrair($this->no('LIVRO-PUBLICADO-OU-ORGANIZADO', "TITULO-DO-LIVRO=\"{$entrada}\" ANO=\"2020\""));
            $this->assertSame($saida, $l['producao']['Publicações']['Livros'][0]['titulo']);
        }
    }
}
