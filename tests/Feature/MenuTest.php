<?php

namespace Tests\Feature;

use App\Models\Atividades;
use App\Models\Docente;
use App\Models\Endereco;
use App\Models\MenuItem;
use App\Models\Site;
use App\Models\User;
use App\Services\ReplicadoAtividades;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_pagina_pronta_so_abre_se_estiver_no_menu(): void
    {
        $this->get('/fulana/disciplinas-do-semestre')->assertNotFound();

        $this->salvarMenu([
            ['alvo' => 'grupo', 'titulo' => 'Ensino', 'subitem' => 0],
            ['alvo' => 'disciplinas', 'titulo' => '', 'subitem' => 1],
            ['alvo' => 'orientacoes', 'titulo' => 'Meus <i>orientandos</i>', 'subitem' => 1],
            ['alvo' => 'extensao', 'titulo' => null, 'subitem' => 0],
        ])->assertSessionHasNoErrors();

        $this->get('/fulana/disciplinas-do-semestre')->assertOk()
            ->assertSee('Graduação, 2º semestre de 2026')->assertSee('quarta 10h–12h')->assertSee('de 28/09/2026 a 20/12/2026')
            ->assertSeeInOrder(['Ensino', 'Disciplinas', 'Meus &lt;i&gt;orientandos&lt;/i&gt;', 'Cursos de extensão'], false);
        $this->get('/fulana/orientacoes-em-andamento')->assertOk()->assertSee('Aluna &lt;b&gt;Um&lt;/b&gt; (coorientação)', false);
        $this->get('/fulana/cursos-de-extensao-ativos')->assertOk()->assertSee('Nenhum curso de extensão');
        $this->get('/configuracoes')->assertOk()->assertSee('value="Ensino"', false);
        $this->get('/configuracoes/passo-a-passo/menu')->assertOk();
        $this->get('/configuracoes/passo-a-passo/prontas')->assertOk()->assertSee('Orientações em andamento');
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
        $this->get('/fulana')->assertOk()->assertSee('Orientações em andamento');
        $this->get('/fulana/disciplinas-do-semestre')->assertNotFound();
        $this->get('/configuracoes')->assertOk()->assertSee('<option value="orientacoes" selected', false);

        // no menu, o item leva ao endereço do site
        $this->salvarMenu([['alvo' => 'orientacoes']], ['pagina_inicial' => 'orientacoes']);
        $this->get('/fulana')->assertSee('href="'.route('site', 'fulana').'"', false)->assertDontSee('/fulana/orientacoes-em-andamento');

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
        $this->actingAs($this->user)->put('/configuracoes/paginas/'.$antiga->id, ['titulo' => 'Minha lista', 'slug' => $antiga->slug])
            ->assertSessionHasNoErrors();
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
        $this->mock(ReplicadoAtividades::class, function (MockInterface $m) {
            $m->shouldReceive('orientacoes')->twice()->andReturn([], [1234567 => [['tipo' => 'Doutorado', 'nome' => 'N', 'detalhe' => '', 'coorientacao' => false]]]);
            $m->shouldReceive('disciplinas')->once()->andReturn([]);
            $m->shouldReceive('extensao')->once()->andReturn([]);
        });

        $this->artisan('atividades:sync')->assertFailed();
        $this->assertSame('Mestrado', Atividades::sole()->orientacoes[0]['tipo']);
        $this->artisan('atividades:sync')->assertSuccessful();
        $this->assertSame('Doutorado', Atividades::sole()->orientacoes[0]['tipo']);
        $this->assertSame([], Atividades::sole()->disciplinas);
    }
}
