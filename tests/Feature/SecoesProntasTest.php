<?php

namespace Tests\Feature;

use App\Models\Atividades;
use App\Models\Docente;
use App\Models\Endereco;
use App\Models\Lattes;
use App\Models\Site;
use App\Models\User;
use App\Support\PaginasProntas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** O que cada página automática mostra e em que ordem (sites.secoes_prontas) */
class SecoesProntasTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $docente = Docente::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'situacao' => Docente::ATIVO]);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $item = fn ($titulo, $ano) => ['ano' => $ano, 'titulo' => $titulo, 'autores' => null, 'detalhe' => '', 'link' => null];
        Lattes::create([
            'docente_id' => $docente->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-04', 'resumo' => 'Meu resumo',
            'formacao' => [['titulo' => 'Mestrado', 'curso' => 'Letras', 'instituicao' => 'USP', 'ano' => '2000']],
            'estatisticas' => ['Artigos' => 1, 'Participações em bancas' => 1], 'premios' => [['ano' => '2010', 'nome' => 'Prêmio Jabuti']],
            'perfil' => ['versao' => 3, 'areas' => ['Letras'], 'idiomas' => [], 'linhas' => [['titulo' => 'Poesia', 'descricao' => '']],
                'projetos' => [['titulo' => 'Projeto secreto', 'inicio' => '2020', 'fim' => '', 'descricao' => '', 'financiadores' => []]]],
            'producao' => ['Publicações' => ['Artigos em periódicos' => [$item('Artigo A', '2020')]], 'Bancas' => ['Mestrado' => [$item('Banca B', '2022')]]],
        ]);
        Atividades::create([
            'docente_id' => $docente->id, 'semestre' => '20262',
            'orientacoes' => [['tipo' => 'Mestrado', 'nome' => 'Aluna Um', 'detalhe' => 'Letras', 'coorientacao' => false]],
            'orientacoes_concluidas' => [['ano' => '2020', 'nome' => 'Aluno Antigo', 'tipo' => 'Doutorado', 'detalhe' => 'Tese', 'coorientacao' => false]],
            'disciplinas' => [['nivel' => 'graduacao', 'codigo' => 'FLC0301', 'nome' => 'Literatura', 'turma' => '1', 'horarios' => [], 'inicio' => null, 'fim' => null]],
            'disciplinas_anteriores' => [['nivel' => 'graduacao', 'codigo' => 'FLC0100', 'nome' => 'Antiga', 'periodos' => ['2020/1']]],
            'extensao' => [],
        ]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    private function salvar(array $secoes, array $outros = [])
    {
        return $this->actingAs($this->user)->put('/configuracoes/paginas-prontas/conteudo', ['secoes' => $secoes] + $outros);
    }

    /** Ordem padrão e todos marcados, menos $ocultas */
    private function tudoMenos(string $tipo, array $ocultas, ?array $ordem = null): array
    {
        $ordem ??= array_keys(PaginasProntas::secoesDe($tipo));

        return ['ordem' => $ordem, 'mostrar' => array_values(array_diff($ordem, $ocultas))];
    }

    public function test_sem_escolha_mostra_tudo(): void
    {
        $this->assertNull($this->site->secoes_prontas);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSeeInOrder(['Artigos', 'Resumo', 'Prêmios e títulos', 'Formação acadêmica', 'Áreas de atuação', 'Pesquisa', 'Projeto secreto', 'Publicações', 'Bancas']);
        $this->get('/fulana/disciplinas-do-semestre')->assertOk()->assertSeeInOrder(['Graduação, 2º semestre de 2026', 'Em outros semestres']);
    }

    public function test_esconde_os_projetos_do_lattes(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos'])], ['aba' => 'automaticas'])->assertRedirect(route('configuracoes').'#aba-automaticas');

        $this->assertSame(['lattes' => ['ocultas' => ['projetos']]], $this->site->fresh()->secoes_prontas);
        $this->get('/fulana/lattes')->assertOk()->assertSee('Poesia')->assertDontSee('Projeto secreto')->assertSee('Resumo');
    }

    public function test_esconder_um_grupo_tira_o_numero_e_o_atalho(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['bancas'])]);

        $this->get('/fulana/lattes')->assertOk()->assertDontSee('Banca B')->assertDontSee('Participações em bancas')
            ->assertDontSee('#bancas', false)->assertSee('Artigo A');
    }

    public function test_muda_a_ordem(): void
    {
        $this->salvar(['disciplinas' => $this->tudoMenos('disciplinas', [], ['anteriores', 'graduacao', 'pos'])]);
        $this->get('/fulana/disciplinas-do-semestre')->assertOk()->assertSeeInOrder(['Em outros semestres', 'Graduação, 2º semestre de 2026']);

        // linhas e projetos separados: cada um com o próprio título; a formação antes do resumo vai para a esquerda
        $ordem = ['linhas', 'publicacoes', 'projetos', 'formacao', 'resumo'];
        $this->salvar(['lattes' => $this->tudoMenos('lattes', [], $ordem)]);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSeeInOrder(['id="pesquisa"', 'Linhas de pesquisa', 'Publicações', 'Projetos', 'Projeto secreto', 'Formação acadêmica', 'col-lg-7', 'Resumo'], false);
    }

    public function test_voltar_ao_padrao_limpa_a_escolha(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos']), 'orientacoes' => $this->tudoMenos('orientacoes', ['concluidas'])]);
        $this->get('/fulana/orientacoes-em-andamento')->assertSee('Orientações')->assertDontSee('Aluno Antigo');

        // só mexe na página que veio no formulário
        $this->salvar(['lattes' => $this->tudoMenos('lattes', [])]);
        $this->assertSame(['orientacoes' => ['ocultas' => ['concluidas']]], $this->site->fresh()->secoes_prontas);
        $this->salvar(['orientacoes' => $this->tudoMenos('orientacoes', [])]);
        $this->assertNull($this->site->fresh()->secoes_prontas);
    }

    public function test_tudo_escondido_mostra_a_mensagem_de_vazia(): void
    {
        $this->salvar(['disciplinas' => ['ordem' => ['graduacao', 'pos', 'anteriores'], 'mostrar' => []]]);
        $this->get('/fulana/disciplinas-do-semestre')->assertOk()->assertSee('Nenhuma disciplina no momento.')->assertDontSee('FLC0301');
    }

    public function test_ignora_chaves_e_paginas_que_nao_existem(): void
    {
        $this->salvar([
            'lattes' => ['ordem' => ['inventada', 'projetos'], 'mostrar' => ['inventada']],
            'outra' => ['ordem' => ['x'], 'mostrar' => []],
        ]);

        $lattes = $this->site->fresh()->secoes_prontas['lattes'];
        $this->assertSame('projetos', $lattes['ordem'][0]);
        $this->assertNotContains('inventada', $lattes['ordem']);
        $this->assertArrayNotHasKey('outra', $this->site->fresh()->secoes_prontas);
        $this->assertNotContains('projetos', $this->site->fresh()->secoes('lattes'));
    }

    public function test_engrenagem_e_passo_a_passo_tem_a_opcao(): void
    {
        $this->actingAs($this->user)->get('/configuracoes')->assertOk()->assertSee('data-target="#conteudo-lattes"', false)
            ->assertSee('O que a página Lattes mostra')->assertSee('Projetos')->assertSee('Tudo')
            ->assertSee("$('.lista-secoes').sortable", false)->assertSee("$('#form-blocos .blocos-lista')", false); // os scripts das duas abas
        $this->get('/configuracoes/passo-a-passo/conteudo')->assertOk()->assertSee('O que cada página automática mostra?')->assertSee('Salvar e continuar');

        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos'])], ['passo' => 'menu'])->assertRedirect(route('assistente', 'menu'));
        $this->get('/configuracoes/passo-a-passo/conteudo')->assertSee('14 de 15 blocos');
        $this->get('/configuracoes')->assertSee('14 de 15 blocos');
    }

    public function test_blocos_fechados_vem_so_com_o_titulo(): void
    {
        $orientacoes = $this->tudoMenos('orientacoes', []) + ['estado' => ['andamento' => 'aberto', 'concluidas' => 'fechado']];
        $this->salvar(['orientacoes' => $orientacoes]);

        $this->assertSame(['orientacoes' => ['fechadas' => ['concluidas']]], $this->site->fresh()->secoes_prontas);
        $this->get('/fulana/orientacoes-em-andamento')->assertOk()
            ->assertSeeInOrder(['<h1>Orientações</h1>', '<section', 'Em andamento', 'Aluna Um', '<details class="recolhe">', 'Concluídas', '<span class="total">1</span>', 'Aluno Antigo'], false);
        $this->actingAs($this->user)->get('/configuracoes')->assertSee('Tudo, 1 fechado')
            ->assertSee('id="secao-orientacoes-concluidas-fechado" name="secoes[orientacoes][estado][concluidas]" value="fechado" checked', false);
    }

    public function test_lattes_fechado(): void
    {
        $estado = array_fill_keys(array_keys(PaginasProntas::secoesDe('lattes')), 'fechado');
        $this->salvar(['lattes' => $this->tudoMenos('lattes', []) + ['estado' => ['bancas' => 'aberto', 'inventada' => 'fechado'] + $estado]]);

        // números e atalhos não fecham; nos grupos da produção ficam os títulos das listas, todas fechadas
        $fechadas = $this->site->fresh()->secoes_prontas['lattes']['fechadas'];
        $this->assertNotContains('numeros', $fechadas);
        $this->assertNotContains('bancas', $fechadas);
        $this->assertContains('publicacoes', $fechadas);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSee('class="numeros"', false)
            ->assertSeeInOrder(['<details class="recolhe">', 'Resumo', 'Meu resumo'], false)
            ->assertSee('<details class="lista" id="publicacoes-artigos-em-periodicos" >', false)
            ->assertSee('<details class="lista" id="bancas-mestrado"  open >', false)
            ->assertDontSee('<details class="lista"  open >', false); // linhas e projetos fechados
        $this->actingAs($this->user)->get('/configuracoes')->assertSee('Tudo, 12 fechados');

        $this->salvar(['lattes' => $this->tudoMenos('lattes', []) + ['estado' => $estado]]);
        $this->get('/configuracoes')->assertSee('Tudo fechado');
    }
}
