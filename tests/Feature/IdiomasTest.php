<?php

namespace Tests\Feature;

use App\Models\Docente;
use App\Models\Endereco;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Idiomas em que a pessoa quer o site, além do português (sites.idiomas) */
class IdiomasTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        Docente::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'situacao' => Docente::ATIVO]);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    public function test_o_botao_leva_a_escolha_dos_idiomas(): void
    {
        $this->actingAs($this->user)->get('/configuracoes')->assertOk()
            ->assertSee('Seu site está só em português')
            ->assertSee('Configurar minha página em outros idiomas')
            ->assertSee(route('configuracoes.idiomas'), false);
        $this->get('/configuracoes/idiomas')->assertOk()->assertSee('English')->assertSee('Español')->assertSee('Français');
    }

    public function test_botao_no_alto_de_todas_as_telas(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas')->assertOk()
            ->assertSeeInOrder(['Acessar minha página', 'Configurar em outros idiomas', 'Configurar minha página']);

        $this->site->update(['sem_pagina' => true]);
        $this->get('/configuracoes')->assertOk()->assertDontSee('Configurar em outros idiomas');
    }

    public function test_liga_um_idioma_por_vez_e_segue_para_ele(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/idiomas/fr/ativar')->assertRedirect(route('idiomas.assistente', 'fr'));
        $this->post('/configuracoes/idiomas/en/ativar')->assertRedirect(route('idiomas.assistente', 'en'));
        $this->assertSame(['en', 'fr'], $this->site->fresh()->idiomas); // na ordem da lista

        $this->get('/configuracoes/idiomas')->assertOk()->assertSee('Seus idiomas')->assertSee('Continuar configurando')
            ->assertSee(route('idiomas.desativar', 'en'), false)->assertDontSee(route('idiomas.ativar', 'en'), false)
            ->assertSee(route('idiomas.ativar', 'de'), false);
    }

    public function test_desativar_tira_do_ar_e_guarda_as_paginas(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas('en')->create(['titulo' => 'Research', 'slug' => 'research']);

        $this->actingAs($this->user)->post('/configuracoes/idiomas/en/desativar')->assertRedirect(route('configuracoes.idiomas'));
        $this->assertNull($this->site->fresh()->idiomas);
        $this->assertSame(1, $this->site->paginas('en')->count());
        $this->get('/configuracoes/idiomas')->assertSee('1 página guardada');
        $this->get('/fulana/en/research')->assertNotFound();
    }

    public function test_avisa_que_as_paginas_automaticas_sao_so_em_portugues(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas')->assertOk()
            ->assertSee('As páginas automáticas existem só em português');
    }

    public function test_passo_a_passo_de_um_idioma_desligado_volta_para_a_escolha(): void
    {
        $this->actingAs($this->user)->get('/configuracoes/idiomas/en')->assertRedirect(route('configuracoes.idiomas'));
    }

    public function test_paginas_de_cada_idioma_sao_separadas_e_tem_endereco_proprio(): void
    {
        $this->site->update(['idiomas' => ['en']]);
        $this->site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa', 'conteudo' => '<p>Texto em português</p>']);

        // o mesmo endereço pode existir nos dois idiomas
        $this->actingAs($this->user)->post('/configuracoes/paginas', [
            'titulo' => 'Research', 'slug' => 'pesquisa', 'conteudo' => '<p>English text</p>', 'no_menu' => 1, 'idioma' => 'en', 'passo' => 'paginas',
        ])->assertRedirect(route('idiomas.assistente', ['en', 'paginas']));
        $research = $this->site->paginas('en')->firstOrFail();
        $this->assertSame('en', $research->idioma);
        $this->assertSame(1, $this->site->paginas()->count());

        $this->get('/fulana/pesquisa')->assertOk()->assertSee('Texto em português')->assertDontSee('English text');
        $this->get('/fulana/en/pesquisa')->assertOk()->assertSee('English text')->assertDontSee('Texto em português');

        // o menu em inglês só tem as páginas em inglês, sem as automáticas
        $this->get('/fulana/en')->assertOk()->assertSee('/fulana/en/pesquisa', false)->assertDontSee('/fulana/lattes', false);

        // bandeiras para trocar de idioma, cada uma para a página inicial do idioma
        $this->get('/fulana/en/pesquisa')->assertSee('class="idiomas-site"', false)
            ->assertSee('href="'.route('site', 'fulana').'"', false)
            ->assertSee('lang = "en"', false);
    }

    public function test_sem_outros_idiomas_nao_ha_bandeiras_nem_versao(): void
    {
        $this->get('/fulana')->assertOk()->assertDontSee('class="idiomas-site"', false);
        $this->get('/fulana/en')->assertNotFound();
        $this->get('/fulana/en/qualquer')->assertNotFound();
    }

    public function test_menu_blocos_e_inicial_de_um_idioma_nao_mexem_no_portugues(): void
    {
        $this->site->update(['idiomas' => ['es']]);
        $pt = $this->site->paginas()->create(['titulo' => 'Contato', 'slug' => 'contato']);
        $this->site->alternarNoMenu('pagina', $pt->id, true);
        $antes = $this->site->menuItens()->count();
        $es = $this->site->paginas('es')->create(['titulo' => 'Contacto', 'slug' => 'contacto', 'conteudo' => '<p>Escríbame</p>']);

        $this->actingAs($this->user)->put('/configuracoes/menu', [
            'idioma' => 'es', 'passo' => 'menu', 'com_menu' => 1,
            // páginas de outro idioma e automáticas são ignoradas
            'itens' => [['alvo' => 'pagina:'.$es->id], ['alvo' => 'pagina:'.$pt->id], ['alvo' => 'lattes']],
        ])->assertRedirect(route('idiomas.assistente', ['es', 'menu']));
        $this->assertSame([$es->id], $this->site->menuItens('es')->pluck('pagina_id')->all());
        $this->assertSame($antes, $this->site->menuItens()->count());

        $this->put('/configuracoes/menu', ['idioma' => 'es', 'blocos' => [['alvo' => 'pagina:'.$es->id, 'lado' => 'direita'], ['alvo' => 'lattes', 'lado' => 'esquerda']]]);
        $this->assertSame('direita', $es->fresh()->lateral);
        $this->assertNull($this->site->fresh()->blocos_prontos);

        $this->put('/configuracoes/menu', ['idioma' => 'es', 'pagina_inicial' => 'pagina:'.$es->id]);
        $this->assertSame(['es' => $es->id], $this->site->fresh()->paginas_iniciais);
        $this->assertNull($this->site->fresh()->pagina_inicial_id);
        $this->get('/fulana/es')->assertOk()->assertSee('Escríbame');
    }

    public function test_idioma_desligado_nao_grava_o_menu(): void
    {
        $this->actingAs($this->user)->put('/configuracoes/menu', ['idioma' => 'fr', 'com_menu' => 1, 'itens' => []])->assertSessionHasErrors('idioma');
        $this->assertGreaterThan(0, $this->site->menuItens()->count()); // o menu em português continua
        $this->post('/configuracoes/paginas', ['titulo' => 'Recherche', 'idioma' => 'fr'])->assertSessionHasErrors('idioma');
    }

    public function test_pagina_em_portugues_nao_pode_usar_codigo_de_idioma(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/paginas', ['titulo' => 'En', 'slug' => 'en'])->assertSessionHasErrors('slug');
    }

    public function test_recusa_idioma_fora_da_lista(): void
    {
        $this->actingAs($this->user)->post('/configuracoes/idiomas/xx/ativar')->assertNotFound();
        $this->assertNull($this->site->fresh()->idiomas);
    }

    public function test_so_quem_entrou_configura(): void
    {
        $this->get('/configuracoes/idiomas')->assertRedirect();
        $this->post('/configuracoes/idiomas/en/ativar')->assertRedirect();
        $this->assertNull($this->site->fresh()->idiomas);
    }
}
