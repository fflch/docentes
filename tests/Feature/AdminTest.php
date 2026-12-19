<?php

namespace Tests\Feature;

use App\Mail\AvisoModeracao;
use App\Models\Docente;
use App\Models\Endereco;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Telas do admin: páginas criadas (em português e em outros idiomas), desativar e apagar sites, uso de disco */
class AdminTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $docente;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        Mail::fake();
        Docente::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'situacao' => Docente::ATIVO, 'email' => 'fulana@usp.br']);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'idiomas' => ['en']]);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $this->site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa']);
        $this->site->paginas('en')->create(['titulo' => 'Research', 'slug' => 'research']);
        $this->docente = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->docente->criarPermissoesPadrao();

        config(['senhaunica.admins' => ['9999999']]);
        $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@usp.br', 'password' => 'x', 'codpes' => 9999999]);
        $this->admin->criarPermissoesPadrao();
        $this->admin->givePermissionTo(Permission::where('guard_name', User::$hierarquiaNs)->where('name', 'admin')->first());
    }

    public function test_telas_do_admin_so_para_o_admin(): void
    {
        $this->actingAs($this->docente)->get('/admin/paginas')->assertForbidden();
        $this->get('/admin/disco')->assertForbidden();
    }

    public function test_paginas_em_portugues_e_em_outros_idiomas(): void
    {
        $this->actingAs($this->admin)->get('/admin/paginas')->assertOk()->assertSee('Pesquisa')->assertDontSee('Research');
        $this->get('/admin/paginas/idiomas')->assertOk()->assertSee('Research')->assertSee('/fulana/en/research', false)->assertDontSee('>Pesquisa<', false);
    }

    public function test_desativar_tira_todos_os_idiomas_do_ar_e_avisa(): void
    {
        $this->actingAs($this->admin)->post(route('admin.sites.desativar', $this->site), ['motivo' => 'curto'])->assertSessionHasErrors('motivo');
        $this->post(route('admin.sites.desativar', $this->site), ['motivo' => 'Conteúdo sem relação com a universidade.'])
            ->assertRedirect(route('admin.moderacao'));
        Mail::assertSent(AvisoModeracao::class, fn ($m) => $m->hasTo('fulana@usp.br') && $m->tipo === 'desativacao');

        auth()->logout();
        $this->get('/fulana')->assertNotFound();
        $this->get('/fulana/en')->assertNotFound();
        $this->get('/fulana/en/research')->assertNotFound();

        // o docente ainda entra, vê o motivo e pode corrigir
        $this->actingAs($this->docente)->get('/configuracoes')->assertOk()->assertSee('Conteúdo sem relação com a universidade.')
            ->assertDontSee('Acessar minha página');

        $this->actingAs($this->admin)->get('/admin/moderacao')->assertOk()->assertSee('Fulana de Tal');
        $this->post(route('admin.sites.reativar', $this->site))->assertRedirect();
        $this->assertNull($this->site->fresh()->desativado_em);
        $this->get('/fulana/en')->assertOk();
    }

    public function test_imagem_de_site_desativado_so_abre_para_o_dono_e_o_admin(): void
    {
        $this->actingAs($this->docente)->post('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->image('a.png')]);
        $imagem = $this->site->imagens()->firstOrFail();
        $this->assertGreaterThan(0, $imagem->tamanho);
        $this->site->update(['desativado_em' => now()]);

        $this->get(route('imagens.show', $imagem))->assertOk();
        $this->actingAs($this->admin)->get(route('imagens.show', $imagem))->assertOk();
        auth()->logout();
        $this->get(route('imagens.show', $imagem))->assertNotFound();
    }

    public function test_apagar_pede_o_numero_usp_e_leva_tudo_de_todos_os_idiomas(): void
    {
        $this->actingAs($this->docente)->post('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->image('a.png')]);
        $caminho = $this->site->imagens()->value('caminho');

        $this->actingAs($this->admin)->get(route('admin.sites.apagar', $this->site))->assertOk()
            ->assertSee('1 página em português')->assertSee('1 página em inglês');
        $this->delete(route('admin.sites.destroy', $this->site), ['confirmacao' => '1'])->assertSessionHasErrors('confirmacao');
        $this->delete(route('admin.sites.destroy', $this->site), ['confirmacao' => '1234567'])->assertRedirect(route('admin.paginas'));

        $this->assertNull(Site::find($this->site->id));
        $this->assertDatabaseCount('paginas', 0);
        Storage::assertMissing($caminho);
    }

    public function test_uso_de_disco(): void
    {
        $this->actingAs($this->docente)->post('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->create('a.png', 300, 'image/png')]);
        $this->actingAs($this->admin)->get('/admin/disco')->assertOk()->assertSee('Fulana de Tal')->assertSee('300 KB');
    }

    public function test_admin_sem_cadastro_de_docente_nao_tem_pagina(): void
    {
        // nem botões de página no alto, nem os de admin: as telas do admin ficam no menu "Administração"
        $this->actingAs($this->admin)->get('/admin/paginas')->assertOk()
            ->assertDontSee('Configurar minha página')->assertDontSee('Acessar minha página')->assertDontSee('btn btn-outline-primary font-weight-bold', false);
        $this->get('/configuracoes')->assertForbidden();
        $this->assertNull(Site::where('codpes', 9999999)->first());
    }
}
