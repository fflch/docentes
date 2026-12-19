<?php

namespace Tests\Feature;

use App\Models\Atividades;
use App\Models\Docente;
use App\Models\Endereco;
use App\Models\Imagem;
use App\Models\Lattes;
use App\Models\MenuItem;
use App\Models\Site;
use App\Models\User;
use App\Services\ReplicadoAtividades;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class MenuTest extends TestCase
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
        Atividades::create([
            'docente_id' => $docente->id, 'semestre' => '20262',
            'orientacoes' => [['tipo' => 'Mestrado', 'nome' => 'Aluna <b>Um</b>', 'detalhe' => 'Letras', 'coorientacao' => true]],
            'disciplinas' => [
                ['nivel' => 'graduacao', 'codigo' => 'FLC0301', 'nome' => 'Literatura', 'turma' => '2026224', 'horarios' => ['quarta 10h–12h'], 'inicio' => null, 'fim' => null],
                ['nivel' => 'pos', 'codigo' => 'FLG5191', 'nome' => 'Espaço', 'turma' => '1', 'horarios' => [], 'inicio' => '2026-09-28', 'fim' => '2026-12-20'],
            ],
            'extensao' => [],
        ]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    private function pagina(string $titulo, string $slug)
    {
        return $this->site->paginas()->create(['titulo' => $titulo, 'slug' => $slug]);
    }

    private function salvarMenu(array $itens, array $outros = [])
    {
        return $this->actingAs($this->user)->put('/configuracoes/menu', ['com_menu' => 1, 'itens' => $itens] + $outros);
    }

    public function test_pagina_pronta_abre_pelo_endereco_mesmo_fora_do_menu(): void
    {
        $this->salvarMenu([]);
        $this->get('/fulana/disciplinas')->assertOk()->assertDontSee('Cursos de extensão');

        $this->salvarMenu([
            ['alvo' => 'grupo', 'titulo' => 'Ensino', 'subitem' => 0],
            ['alvo' => 'disciplinas', 'titulo' => '', 'subitem' => 1],
            ['alvo' => 'orientacoes', 'titulo' => 'Meus <i>orientandos</i>', 'subitem' => 1],
            ['alvo' => 'extensao', 'titulo' => null, 'subitem' => 0],
        ])->assertSessionHasNoErrors();

        $this->get('/fulana/disciplinas')->assertOk()
            ->assertSee('Graduação, 2º semestre de 2026')->assertSee('quarta 10h–12h')->assertSee('de 28/09/2026 a 20/12/2026')
            ->assertSeeInOrder(['Ensino', 'Disciplinas', 'Meus &lt;i&gt;orientandos&lt;/i&gt;', 'Cursos de extensão'], false);
        $this->get('/fulana/orientacoes')->assertOk()->assertSee('Aluna &lt;b&gt;Um&lt;/b&gt; (coorientação)', false);
        $this->get('/fulana/cursos-de-extensao')->assertOk()->assertSee('Nenhum curso de extensão');
        $this->get('/configuracoes')->assertOk()->assertSee('value="Ensino"', false);
        $this->get('/configuracoes/passo-a-passo/menu')->assertOk();
        $this->get('/configuracoes/passo-a-passo/prontas')->assertOk()->assertSee('Orientações');
    }

    public function test_paginas_prontas_vem_no_menu_por_padrao(): void
    {
        $tipos = ['lattes', 'orientacoes', 'disciplinas', 'extensao', 'posgraduacao'];
        $this->assertSame($tipos, $this->site->menuItens()->pluck('tipo')->all());
        $this->get('/fulana/orientacoes')->assertOk()->assertSeeInOrder(['Orientações', 'Disciplinas', 'Cursos de extensão']);

        // quem não é docente (admin) não tem essas páginas
        $this->assertSame(0, Site::create(['codpes' => 7654321, 'nome' => 'Admin'])->menuItens()->count());
    }

    public function test_migration_poe_as_prontas_so_em_quem_nao_tinha_nenhuma(): void
    {
        $migration = require database_path('migrations/2026_12_16_120001_poe_paginas_prontas_no_menu.php');
        $pagina = $this->pagina('Contato', 'contato');

        $this->salvarMenu([['alvo' => 'pagina:'.$pagina->id]]);
        $migration->up();
        $this->assertSame(['pagina', 'lattes', 'orientacoes', 'disciplinas', 'extensao'], $this->site->menuItens()->pluck('tipo')->all());

        $this->salvarMenu([['alvo' => 'disciplinas']]);
        $migration->up();
        $this->assertSame(['disciplinas'], $this->site->menuItens()->pluck('tipo')->all());
    }

    public function test_docente_pode_nao_querer_uma_pagina(): void
    {
        $link = 'href="'.route('site', 'fulana').'"';
        $this->pagina('Contato', 'contato');
        $this->get('/')->assertSee($link, false);

        $this->actingAs($this->user)->put('/configuracoes/ter-pagina', ['ter_pagina' => 0])->assertSessionHasNoErrors();
        foreach (['/fulana', '/fulana/contato', '/fulana/disciplinas'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/')->assertOk()->assertSee('Fulana de Tal')->assertDontSee($link, false);
        $this->get('/configuracoes')->assertOk()->assertSee('Não quero ter uma página')->assertDontSee('Minhas páginas');
        $this->get('/configuracoes/passo-a-passo')->assertOk()->assertSee('Passo 1 de 3');
        $this->get('/configuracoes/passo-a-passo/pronto')->assertOk()->assertSee('Sua página está desativada');

        $this->put('/configuracoes/ter-pagina', ['ter_pagina' => 1, 'passo' => 'foto'])->assertRedirect(route('assistente', 'foto'));
        $this->get('/fulana/contato')->assertOk();
        $this->get('/')->assertSee($link, false);
        $this->get('/configuracoes')->assertOk()->assertSee('Minhas páginas')->assertSee('Blocos laterais');
    }

    public function test_mostra_o_endereco_para_divulgar(): void
    {
        $url = fn (string $slug) => '<span class="url">'.Str::after(route('site', $slug), '://').'</span>';
        $copiar = fn (string $slug) => 'data-link="'.route('site', $slug).'"';
        $this->get('/')->assertSee($url('fulana'), false);
        $this->get('/fulana')->assertSee($copiar('fulana'), false);

        // com link alternativo, é ele que aparece, mesmo para quem chegou pelo do e-mail
        $this->actingAs($this->user)->put('/configuracoes/endereco', ['slug' => 'vvvv'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get('/')->assertSee($url('vvvv'), false)->assertDontSee($url('fulana'), false);
        foreach (['/vvvv', '/fulana', '/fulana/disciplinas'] as $pagina) {
            $this->get($pagina)->assertOk()->assertSee($copiar('vvvv'), false);
        }

        $this->site->update(['sem_pagina' => true]);
        $this->get('/')->assertDontSee('class="url"', false);
    }

    public function test_sync_decodifica_entidades_html(): void
    {
        $porDocente = new \ReflectionMethod(ReplicadoAtividades::class, 'porDocente');
        $linhas = [['codpes' => '1234567', 'nome' => 'Ana', 'detalhe' => '&#x201c;Queimadores&#x201d;: A &amp; B', 'coorientacao' => true]];
        $saida = $porDocente->invoke(new ReplicadoAtividades, $linhas, [1234567], fn ($l) => $l, fn ($l) => $l['nome']);

        $this->assertSame('“Queimadores”: A & B', $saida[1234567][0]['detalhe']);
        $this->assertTrue($saida[1234567][0]['coorientacao']);
    }

    public function test_pagina_com_subitens_e_a_primeira_da_lista(): void
    {
        $ensino = $this->pagina('Ensino', 'ensino');
        $this->salvarMenu([
            ['alvo' => 'pagina:'.$ensino->id, 'subitem' => 1], // o primeiro nunca é subitem
            ['alvo' => 'disciplinas', 'subitem' => 1],
            ['alvo' => 'disciplinas', 'subitem' => 0], // repetido: ignorado
        ]);

        [$pai, $filho] = $this->site->menuItens()->get()->all();
        $this->assertNull($pai->pai_id);
        $this->assertSame($pai->id, $filho->pai_id);
        $this->assertSame(2, $this->site->menuItens()->count());
        $this->get('/fulana/ensino')->assertOk()->assertSee('href="'.route('site', ['fulana', 'ensino']).'"', false);

        // apagar a página deixa o subitem no menu, como item
        $ensino->delete();
        $this->assertNull($this->site->menuItens()->sole()->pai_id);
    }

    public function test_nao_aceita_pagina_de_outro_site_nem_grupo_sem_nome(): void
    {
        $outro = Site::create(['codpes' => 7654321, 'nome' => 'Outro']);
        $alheia = $outro->paginas()->create(['titulo' => 'Alheia', 'slug' => 'alheia']);
        $this->salvarMenu([['alvo' => 'pagina:'.$alheia->id], ['alvo' => 'inexistente']])->assertSessionHasNoErrors();
        $this->assertSame(0, MenuItem::count());

        $this->salvarMenu([['alvo' => 'grupo', 'titulo' => '']])->assertSessionHasErrors('itens.0.titulo');
    }

    public function test_formulario_aberto_antes_da_atualizacao_nao_apaga_o_menu(): void
    {
        $this->salvarMenu([['alvo' => 'disciplinas']]);
        $this->actingAs($this->user)->put('/configuracoes/menu', ['ordem' => [0], 'no_menu' => [0]])->assertSessionHasNoErrors();
        $this->assertSame(1, MenuItem::count());
    }

    public function test_qualquer_pagina_pode_ser_a_inicial(): void
    {
        $ensino = $this->pagina('Ensino', 'ensino');
        $this->get('/fulana')->assertOk()->assertDontSee('Aluna');

        // pronta, fora do menu
        $this->salvarMenu([], ['pagina_inicial' => 'orientacoes'])->assertSessionHasNoErrors();
        $this->get('/fulana')->assertOk()->assertSee('Orientações');
        $this->get('/fulana/disciplinas')->assertOk();
        $this->get('/configuracoes')->assertOk()->assertSee('<option value="orientacoes" selected', false);

        // no menu, o item leva ao endereço do site
        $this->salvarMenu([['alvo' => 'orientacoes']], ['pagina_inicial' => 'orientacoes']);
        $this->get('/fulana')->assertSee('href="'.route('site', 'fulana').'"', false)->assertDontSee('/fulana/orientacoes');

        // própria: no formato novo e no do formulário antigo
        foreach (['pagina:'.$ensino->id, $ensino->id] as $valor) {
            $this->salvarMenu([], ['pagina_inicial' => (string) $valor])->assertSessionHasNoErrors();
            $this->assertSame('pagina:'.$ensino->id, $this->site->fresh()->inicial([]));
            $this->get('/fulana')->assertOk()->assertSee('<h1 class="h3">Ensino</h1>', false);
        }

        // apagada a página inicial, volta ao padrão
        $ensino->delete();
        $this->assertNull($this->site->fresh()->inicial([]));
        $this->get('/fulana')->assertOk();
    }

    public function test_mostrar_no_menu_no_formulario_da_pagina(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/paginas', ['titulo' => 'Contato', 'no_menu' => 1])->assertSessionHasNoErrors();
        $pagina = $this->site->paginas()->sole();
        $this->assertTrue($pagina->menuItem()->exists());

        $this->put('/configuracoes/paginas/'.$pagina->id, ['titulo' => 'Contato'])->assertSessionHasNoErrors();
        $this->assertFalse($pagina->menuItem()->exists());
        $this->get('/fulana/contato')->assertOk();

        $this->post('/configuracoes/paginas', ['titulo' => 'X', 'slug' => 'disciplinas-do-semestre'])->assertSessionHasErrors('slug');
    }

    public function test_pagina_antiga_com_endereco_de_pagina_pronta_continua_valendo(): void
    {
        $antiga = $this->pagina('Minha lista', 'orientacoes-em-andamento');
        $this->get('/fulana/orientacoes-em-andamento')->assertOk()->assertSee('Minha lista');
        $this->get('/fulana/orientacoes')->assertOk()->assertSee('Orientações')->assertDontSee('Minha lista');
        $this->actingAs($this->user)->put('/configuracoes/paginas/'.$antiga->id, ['titulo' => 'Minha lista', 'slug' => $antiga->slug])
            ->assertSessionHasNoErrors();
    }

    public function test_endereco_antigo_de_pagina_pronta_leva_ao_novo(): void
    {
        $this->get('/fulana/orientacoes-em-andamento')->assertRedirect('/fulana/orientacoes')->assertStatus(301);
        $this->get('/fulana/disciplinas-do-semestre')->assertRedirect('/fulana/disciplinas');
        $this->get('/fulana/cursos-de-extensao-ativos')->assertRedirect('/fulana/cursos-de-extensao');
    }

    public function test_passo_das_paginas_prontas(): void
    {
        $this->salvarMenu([['alvo' => 'grupo', 'titulo' => 'Ensino'], ['alvo' => 'disciplinas', 'titulo' => 'Aulas', 'subitem' => 1]]);
        $this->put('/configuracoes/paginas-prontas', ['prontas' => ['disciplinas', 'orientacoes', 'lattes']])->assertRedirect();

        // a que já estava fica como estava; o Lattes não existe para esta pessoa
        $this->assertSame([['grupo', 'Ensino'], ['disciplinas', 'Aulas'], ['orientacoes', null]],
            $this->site->menuItens()->get()->map(fn ($i) => [$i->tipo, $i->titulo])->all());
    }

    public function test_migration_copia_o_menu_que_ja_existia(): void
    {
        $b = $this->pagina('B', 'b');
        $a = $this->pagina('A', 'a');
        $fora = $this->pagina('Fora', 'fora');
        DB::table('paginas')->where('id', $b->id)->update(['ordem' => 3]);
        DB::table('paginas')->where('id', $a->id)->update(['ordem' => 1]);
        DB::table('paginas')->where('id', $fora->id)->update(['ordem' => 4, 'no_menu' => false]);
        DB::table('sites')->update(['mostrar_lattes' => true, 'lattes_ordem' => 2]);

        (require database_path('migrations/2026_12_16_100001_copia_menu_para_menu_itens.php'))->up();

        $this->assertSame(['pagina:'.$a->id, 'lattes', 'pagina:'.$b->id], $this->site->menuItens()->get()->map->alvo()->all());
    }

    public function test_sync_grava_e_nao_altera_nada_se_vier_vazio(): void
    {
        $concluida = ['tipo' => 'Mestrado', 'nome' => 'C', 'detalhe' => 'Tese', 'coorientacao' => false, 'ano' => 2020];
        $this->mock(ReplicadoAtividades::class, function (MockInterface $m) use ($concluida) {
            $m->shouldReceive('orientacoes')->times(3)->andReturn([], [1234567 => [['tipo' => 'Doutorado', 'nome' => 'N', 'detalhe' => '', 'coorientacao' => false]]]);
            $m->shouldReceive('disciplinas')->twice()->andReturn([]);
            $m->shouldReceive('extensao')->twice()->andReturn([]);
            // no segundo sync o histórico vem vazio para todos: falha do replicado
            $m->shouldReceive('orientacoesConcluidas')->twice()->andReturn([1234567 => [$concluida]], []);
            $m->shouldReceive('disciplinasAnteriores')->twice()->andReturn([], []);
            $m->shouldReceive('extensaoConcluida')->twice()->andReturn([], []);
            $m->shouldReceive('programas')->twice()->andReturn([], []);
        });

        $this->artisan('atividades:sync')->assertFailed();
        $this->assertSame('Mestrado', Atividades::sole()->orientacoes[0]['tipo']);
        $this->artisan('atividades:sync')->assertSuccessful();
        $this->assertSame('Doutorado', Atividades::sole()->orientacoes[0]['tipo']);
        $this->assertSame([], Atividades::sole()->disciplinas);
        $this->assertSame([$concluida], Atividades::sole()->orientacoes_concluidas);
        $this->assertNull(Atividades::sole()->disciplinas_anteriores); // nunca veio nada: continua como antes da coluna existir

        $this->artisan('atividades:sync')->assertSuccessful();
        $this->assertSame([$concluida], Atividades::sole()->orientacoes_concluidas);
    }

    public function test_paginas_prontas_mostram_o_que_ja_terminou(): void
    {
        $this->salvarMenu([['alvo' => 'orientacoes'], ['alvo' => 'disciplinas'], ['alvo' => 'extensao']]);

        // antes do primeiro sync com o histórico, as páginas ficam como eram
        $this->get('/fulana/orientacoes')->assertOk()->assertSee('Orientações')->assertDontSee('Concluídas');
        $this->get('/fulana/cursos-de-extensao')->assertOk()->assertSee('Nenhum curso de extensão em andamento no momento.');

        Atividades::sole()->update([
            'orientacoes_concluidas' => [['tipo' => 'Doutorado', 'nome' => 'Beto', 'detalhe' => 'Uma <tese>', 'coorientacao' => false, 'ano' => 2019]],
            'disciplinas_anteriores' => [['nivel' => 'graduacao', 'codigo' => 'EDM0402', 'nome' => 'Didática', 'periodos' => ['2018/1', '2019/2', '2024/1']]],
            'extensao_concluida' => [['nome' => 'Curso de Verão', 'modalidade' => 'Difusão', 'a_distancia' => true, 'papeis' => ['Coordenação'], 'inicio' => '2025-02-03', 'fim' => '2025-02-12']],
        ]);

        $this->get('/fulana/orientacoes')->assertOk()
            ->assertSeeInOrder(['Em andamento', 'Aluna', 'Concluídas', '2019', 'Beto', 'Doutorado', 'Uma &lt;tese&gt;'], false);
        $this->get('/fulana/disciplinas')->assertOk()
            ->assertSeeInOrder(['FLC0301', 'Em outros semestres', 'EDM0402', 'Didática', '3', '2018/1 a 2024/1']);
        $this->get('/fulana/cursos-de-extensao')->assertOk()
            ->assertSeeInOrder(['Nenhum curso de extensão em andamento no momento.', 'Concluídos', '2025', 'Curso de Verão', 'Coordenação']);
    }

    public function test_nome_do_curso_de_extensao_leva_ao_apolo(): void
    {
        $this->salvarMenu([['alvo' => 'extensao']]);
        $curso = fn ($nome, $atividade) => ['nome' => $nome, 'modalidade' => 'Difusão', 'a_distancia' => false, 'papeis' => ['Docente'],
            'inicio' => '2025-02-03', 'fim' => '2099-02-12'] + ($atividade ? ['atividade' => $atividade] : []);
        Atividades::sole()->update([
            'extensao' => [$curso('Catalão III', 151314)],
            'extensao_concluida' => [$curso('Curso antigo', 96487), $curso('Sem código', null)], // gravado antes do código: só o nome
        ]);
        $apolo = fn ($codigo, $nome) => '<a href="https://uspdigital.usp.br/apolo/apoObterAtividade?cod_oferecimentoatv='.$codigo.'" target="_blank" rel="noopener">'.$nome.'</a>';

        $this->get('/fulana/cursos-de-extensao')->assertOk()
            ->assertSeeInOrder([$apolo(151314, 'Catalão III'), 'Concluídos', $apolo(96487, 'Curso antigo'), '<td>Sem código</td>'], false);
    }

    public function test_orientacoes_de_fora_da_fflch_vem_do_lattes(): void
    {
        $this->salvarMenu([['alvo' => 'orientacoes']]);
        Atividades::sole()->update(['orientacoes_concluidas' => [['tipo' => 'Mestrado', 'nome' => 'Henrique Barbosa', 'detalhe' => 'X', 'coorientacao' => false, 'ano' => 2024]]]);
        $o = fn ($tipo, $nome, $ano, $curso = '', $titulo = '') => compact('tipo', 'nome', 'ano', 'curso', 'titulo') + ['coorientacao' => false];
        Lattes::create(['docente_id' => Docente::sole()->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-01',
            'formacao' => [], 'estatisticas' => [], 'premios' => [], 'producao' => [], 'perfil' => ['orientacoes' => [
                $o('Mestrado', 'Aluna Um', '2025', 'Letras'),                       // já está no replicado
                $o('Doutorado', 'Henrique Barbosa', '2026', 'Ciência ambiental'),   // concluiu o mestrado, está no doutorado
                $o('Pós-doutorado', 'Cássia Peguim', '2024', '', 'Água no IEA'),    // de outra unidade
                $o('Doutorado', 'Esquecido', '2010', 'Letras'),                     // sem baixa no Lattes
            ]]]);

        $this->get('/fulana/orientacoes')->assertOk()
            ->assertSeeInOrder(['Doutorado', 'Henrique Barbosa', 'Lattes', 'Ciência ambiental', 'Mestrado', 'Aluna', 'Pós-doutorado', 'Cássia Peguim', 'Água no IEA'])
            ->assertDontSee('vêm do Currículo Lattes')
            ->assertDontSee('Esquecido');
        $this->assertSame(1, substr_count($this->get('/fulana/orientacoes')->getContent(), 'Aluna'));
    }

    public function test_foto_aparece_em_qualquer_pagina_inicial(): void
    {
        $foto = Imagem::create(['site_id' => $this->site->id, 'caminho' => 'imagens/foto.jpg']);
        $url = route('imagens.show', $foto, false);
        $this->get('/fulana')->assertOk()->assertDontSee('<img class="retrato-inicial"', false);
        $this->site->update(['foto_id' => $foto->id]);

        // padrão sem Lattes: os dados da pessoa
        $this->get('/fulana')->assertOk()->assertSee('class="retrato-inicial" src="'.$url.'"', false);

        // pronta: só como página inicial
        $this->salvarMenu([['alvo' => 'orientacoes'], ['alvo' => 'disciplinas']], ['pagina_inicial' => 'orientacoes']);
        $this->get('/fulana')->assertSee('<img class="retrato-inicial"', false);
        $this->get('/fulana/disciplinas')->assertOk()->assertDontSee('<img class="retrato-inicial"', false);

        // própria: se a pessoa já pôs a foto no texto, não repete
        $inicio = $this->pagina('Início', 'inicio');
        $this->salvarMenu([], ['pagina_inicial' => 'pagina:'.$inicio->id]);
        $this->get('/fulana')->assertSee('<img class="retrato-inicial"', false);
        $inicio->update(['conteudo' => '<p><img src="'.$url.'"></p>']);
        $this->get('/fulana')->assertDontSee('<img class="retrato-inicial"', false);
    }

    public function test_formulario_mostra_que_a_pagina_fica_dentro_do_site(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/paginas/create')->assertOk()
            ->assertSee('<span class="prefixo" title="Endereço do seu site">'.preg_replace('#^https?://#', '', route('site', 'fulana')).'/</span>', false);
    }

    public function test_pagina_da_pos_graduacao(): void
    {
        $this->salvarMenu([['alvo' => 'posgraduacao']]);
        $this->get('/fulana/pos-graduacao')->assertOk()->assertSee('Nenhum programa de pós-graduação no momento.');

        Atividades::sole()->update(['programas' => [
            'credenciamentos' => [['programa' => 'Geografia (Geografia Humana)', 'area' => 'Geografia Humana', 'nivel' => 'Mestrado e doutorado', 'desde' => 2000, 'ate' => '2027-12-21']],
        ]]);
        $this->site->docente->lattes()->create(['id_lattes' => '1', 'atualizado_em' => '2026-12-04', 'formacao' => [], 'estatisticas' => [], 'premios' => [], 'producao' => [],
            'perfil' => ['areas' => [], 'idiomas' => [], 'projetos' => [], 'linhas' => [['titulo' => 'mudanças climáticas', 'descricao' => 'Negociações']]]]);

        $this->get('/fulana/pos-graduacao')->assertOk()->assertSeeInOrder([
            'Programas em que orienta', 'Geografia (Geografia Humana)', 'Mestrado e doutorado · orienta no programa desde 2000',
            'Linhas de pesquisa', 'Mudanças climáticas', 'Negociações', 'Do Currículo Lattes',
        ]);
        $this->get('/fulana/pos-graduacao')->assertDontSee('Área: Geografia Humana')->assertDontSee('Coordenação');
    }

    public function test_cada_aba_salva_so_a_parte_dela(): void
    {
        $contato = $this->pagina('Contato', 'contato');
        $horario = $this->pagina('Horário', 'horario');
        $this->salvarMenu([['alvo' => 'pagina:'.$contato->id], ['alvo' => 'orientacoes']], ['pagina_inicial' => 'orientacoes']);

        // blocos: não mexe na página inicial nem no menu
        $this->put('/configuracoes/menu', ['aba' => 'blocos', 'ordem' => [$horario->id, $contato->id], 'lateral' => [$horario->id => 'direita']])
            ->assertRedirect(route('configuracoes').'#aba-blocos');
        $this->assertSame('orientacoes', $this->site->fresh()->pagina_inicial_pronta);
        $this->assertSame(['pagina', 'orientacoes'], $this->site->menuItens()->pluck('tipo')->all());
        $this->assertSame(['direita', 1], [$horario->fresh()->lateral, $horario->fresh()->ordem]);
        $this->assertNull($contato->fresh()->lateral);

        // página inicial: não mexe no menu nem nos blocos
        $this->put('/configuracoes/menu', ['aba' => 'geral', 'pagina_inicial' => 'pagina:'.$horario->id])->assertRedirect(route('configuracoes').'#aba-geral');
        $this->assertSame($horario->id, $this->site->fresh()->pagina_inicial_id);
        $this->assertSame(['pagina', 'orientacoes'], $this->site->menuItens()->pluck('tipo')->all());
        $this->assertSame('direita', $horario->fresh()->lateral);

        // menu: não mexe na página inicial
        $this->put('/configuracoes/menu', ['aba' => 'menu', 'com_menu' => 1, 'itens' => [['alvo' => 'disciplinas']]])->assertRedirect(route('configuracoes').'#aba-menu');
        $this->assertSame($horario->id, $this->site->fresh()->pagina_inicial_id);
        $this->assertSame(['disciplinas'], $this->site->menuItens()->pluck('tipo')->all());

        $this->get('/configuracoes')->assertOk()
            ->assertSeeInOrder(['Geral', 'Minhas páginas', 'Arquivos', 'Páginas automáticas', 'Menu', 'Blocos laterais'])
            ->assertSee(preg_replace('#^https?://#', '', route('site', ['fulana', 'horario'])))
            ->assertSee('Fora do menu: abre só pelo endereço');
    }

    public function test_blocos_com_paginas_proprias_e_automaticas(): void
    {
        $contato = $this->pagina('Contato', 'contato');
        $this->site->update(['pagina_inicial_id' => $contato->id]);
        $this->salvarMenu([]);

        $this->put('/configuracoes/menu', ['aba' => 'blocos', 'blocos' => [
            'disciplinas' => ['alvo' => 'disciplinas', 'lado' => 'direita'],
            'pagina-'.$contato->id => ['alvo' => 'pagina:'.$contato->id, 'lado' => 'direita'],
            'orientacoes' => ['alvo' => 'orientacoes', 'lado' => ''],
        ]])->assertRedirect(route('configuracoes').'#aba-blocos');

        $this->assertSame([['tipo' => 'disciplinas', 'lado' => 'direita', 'ordem' => 1]], $this->site->fresh()->blocos_prontos);
        $this->assertSame(['direita', 2], [$contato->fresh()->lateral, $contato->fresh()->ordem]);
        $this->assertSame($contato->id, $this->site->fresh()->pagina_inicial_id); // não mexe na inicial

        // no site: o resumo vem antes do Contato, com link para a página inteira; na própria página não se repete
        $this->get('/fulana/orientacoes')->assertOk()
            ->assertSeeInOrder(['bloco-pronto', 'Disciplinas', 'FLC0301 Literatura', 'Ver tudo', 'Contato'], false)
            ->assertSee('href="'.route('site', ['fulana', 'disciplinas']).'"', false);
        $this->get('/fulana/disciplinas')->assertOk()->assertDontSee('class="bloco bloco-pronto"', false);
        $this->get('/configuracoes')->assertOk()->assertSee('Páginas automáticas')->assertSee('(automática)');
    }

    public function test_passo_a_passo_segue_as_abas(): void
    {
        $contato = $this->pagina('Contato', 'contato');
        $this->actingAs($this->user);
        $passos = ['ter-pagina', 'foto', 'cores', 'link', 'paginas', 'prontas', 'conteudo', 'menu', 'blocos', 'inicial', 'pronto'];
        foreach ($passos as $n => $passo) {
            $this->get('/configuracoes/passo-a-passo/'.$passo)->assertOk()->assertSee('Passo '.($n + 1).' de '.count($passos));
        }
        $this->get('/configuracoes/passo-a-passo/blocos')->assertSee('Salvar e continuar')->assertSee('(automática)');

        $this->put('/configuracoes/menu', ['passo' => 'inicial', 'blocos' => ['pagina-'.$contato->id => ['alvo' => 'pagina:'.$contato->id, 'lado' => 'esquerda']]])
            ->assertRedirect(route('assistente', 'inicial'));
        $this->assertSame('esquerda', $contato->fresh()->lateral);
        $this->put('/configuracoes/menu', ['passo' => 'pronto', 'pagina_inicial' => 'pagina:'.$contato->id])->assertRedirect(route('assistente', 'pronto'));
        $this->assertSame($contato->id, $this->site->fresh()->pagina_inicial_id);
        $this->get('/configuracoes/passo-a-passo/pronto')->assertSee('#aba-arquivos', false);
    }
}
