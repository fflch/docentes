# Docentes

Lista os docentes da unidade por departamento, com ativos e aposentados separados, e dá a cada docente um site próprio.

As páginas não consultam o replicado. Três comandos copiam os dados para o banco local uma vez por dia, de madrugada.
O replicado é só de leitura: o sistema faz apenas `SELECT` nele.

## Sincronização

    php artisan docentes:sync
    php artisan lattes:sync
    php artisan atividades:sync

Com Docker:

    docker exec -it docentes php artisan docentes:sync
    docker exec -it docentes php artisan lattes:sync
    docker exec -it docentes php artisan atividades:sync

Rode nessa ordem: os dois últimos buscam os dados dos docentes que já estão no banco local.

| Comando | Horário | O que faz |
| --- | --- | --- |
| `docentes:sync` | 03:00 | Copia docentes ativos e aposentados, departamentos e e-mails @usp.br |
| `lattes:sync` | 04:00 | Copia o Lattes, só dos currículos que mudaram: resumo, formação, prêmios, áreas, linhas e projetos de pesquisa, publicações, eventos, orientações, bancas, mídia e ORCID |
| `atividades:sync` | 05:00 | Copia o que os docentes fazem no momento: orientações, disciplinas e cursos de extensão. Leva de um a dois minutos |

A primeira carga do Lattes leva alguns minutos, porque baixa todos os currículos. Se for interrompida, rode de novo: ela continua de onde parou.
Para baixar todos outra vez: `php artisan lattes:sync --todos`.

Ao mudar o que é extraído (`App\Support\LattesProducao` e `LattesXml`), aumente `LattesXml::VERSAO`: o `lattes:sync` seguinte baixa
todos de novo. Até lá o site mostra a cópia anterior.

Os números do topo da página são contados nas próprias listas e levam a elas. "Participações em eventos", "Apresentações de trabalho" e
"Organização de eventos" são registros separados no Lattes, e a mesma ida a um evento pode estar em mais de um: não devem ser somados.

Os gráficos por ano ("Ao longo dos anos") também saem das listas gravadas, na hora de mostrar a página. O que entra em cada um está em
`App\Support\LattesSeries::GRAFICOS`; aparecem os quatro primeiros que tiverem dados suficientes.

### O que entra em "no momento"

As consultas estão em `App\Services\ReplicadoAtividades`:

- **Orientações**: pós-graduação com orientação aberta (`R39PGMORIDOC`) e aluno com vínculo ativo, inclusive coorientações; pós-doutorado e
  pesquisa colaborativa (`PDPROJETO`) e iniciação científica (`ICTPROJETO`) com projeto ativo e dentro do prazo. Vale o nome social.
- **Disciplinas da graduação**: turmas do semestre (`MINISTRANTE`, `TURMAGR`). O semestre vira em 1º de janeiro e em 1º de julho.
- **Disciplinas da pós**: oferecimentos não cancelados entre a data de início e a de fim (`OFERECIMENTO`, `R32TURMINDOC`).
- **Extensão**: edições aprovadas ou homologadas, entre a data de início e a de fim, em que a pessoa é ministrante, coordenadora ou vice.

Se o replicado não devolver nenhuma orientação, nada é alterado.

### Agendamento

O `docker-compose.yml` tem o serviço `scheduler`, que roda as tarefas nos horários acima. Sem ele, coloque no cron do servidor:

    * * * * * cd /caminho/docentes && php artisan schedule:run >> /dev/null 2>&1

Para conferir: `php artisan schedule:list`. A saída fica em `storage/logs/`: `docentes-sync.log`, `lattes-sync.log` e `atividades-sync.log`.

### Quem aparece

- Ninguém é apagado do banco local. Quem falece (`COMPLPESSOA.dtaflc`) ou deixa a unidade recebe `desativado_em`
  e some da home; o site da pessoa sai do ar e ela não entra mais no sistema. Páginas e versões ficam guardadas.
- Aposentados sem departamento no replicado são desconsiderados.
- Se a pessoa voltar a aparecer no replicado, é reativada na sincronização seguinte.
- Se a consulta vier sem ativos ou sem aposentados, nada é alterado.

Para usar esses dados em outras partes do sistema:

```php
Docente::ativos()->get();
Docente::aposentados()->get();
Docente::visiveis()->get();                         // ativos e aposentados
Docente::whereNotNull('desativado_em')->get();      // "falecido_em" preenchido se faleceu
```

## Instalação

    cp .env.example .env
    docker compose up --build -d
    docker exec -it docentes composer install
    docker exec -it docentes php artisan key:generate
    docker exec -it docentes php artisan migrate
    docker exec -it docentes php artisan docentes:sync
    docker exec -it docentes php artisan lattes:sync
    docker exec -it docentes php artisan atividades:sync

Acesse http://127.0.0.1:8000. Antes de sincronizar, preencha no `.env`:

- `REPLICADO_HOST`, `REPLICADO_PORT`, `REPLICADO_DATABASE`, `REPLICADO_USERNAME`, `REPLICADO_PASSWORD`
- `REPLICADO_CODUNDCLG`: código da unidade (8 = FFLCH)
- `SENHAUNICA_KEY`, `SENHAUNICA_SECRET`, `SENHAUNICA_CALLBACK_ID`: senha única. Em desenvolvimento use o `senhaunica-faker`
  do `docker-compose.yml`, com a linha `127.0.0.1 auth.local` no `/etc/hosts`
- `SENHAUNICA_ADMINS`: números USP dos admins, separados por vírgula

## Quem entra

Só docentes (ativos e aposentados, não desativados) e admins. Os demais recebem "Usuário sem acesso" ao voltar da senha única.
A regra está em `App\Models\User::autorizado()` e vale a cada acesso às configurações, não só no login.

Na home, admins veem o botão "Logar como" em cada docente. É o `loginas` da senhaunica-socialite, pelo número USP; para voltar
à própria conta, use o botão de retorno no menu. `SENHAUNICA_DISABLE_LOGINAS=1` desliga o recurso.

No menu, admins também têm "Páginas criadas" (`/admin/paginas`): os docentes que criaram ao menos uma página, com a data da
última alteração. Usar só o Lattes ou trocar a foto ou o link não conta como página criada.

## Site de cada docente

- O endereço padrão é o que vem antes do `@usp.br`: `fulano@usp.br` fica em `/fulano`. Quem não tem e-mail @usp.br no
  replicado não tem endereço padrão e precisa escolher um link nas configurações.
- O botão verde "Configurar minha página" abre um passo a passo em `/configuracoes/passo-a-passo`, com uma pergunta por tela: ter ou não uma página, foto, cores, link,
  páginas prontas, páginas e menu. O botão fica em todas as telas de quem está logado,
  para refazer o passo a passo inteiro ou rever só um item.
- A engrenagem do menu leva a `/configuracoes`, com tudo em uma tela só. Nos dois, cada pessoa administra só o próprio site:
  - **Ter uma página**: quem não quer pode desativá-la. O site inteiro sai do ar e o nome continua na home, sem link. Nada é apagado, e a
    pessoa pode ativar de novo quando quiser (`sites.sem_pagina`). Imagens e arquivos já enviados continuam abrindo pelo link direto.
  - **Foto**: aparece na lista da home e no topo da página do Lattes. A pessoa envia um arquivo ou tira na hora com a câmera; o navegador recorta e reduz
    antes de enviar. Sem foto, aparecem as iniciais. A câmera só funciona em `https` ou em `localhost`/`127.0.0.1`.
  - **Cores**: oito paletas prontas, com prévia na hora. Valem só para o site da pessoa. Os logos são pintados com a cor principal,
    sem arquivos separados. Para criar outra paleta, acrescente em `App\Support\Paleta::TODAS`.
  - **Link alternativo**: um segundo endereço para o mesmo site, desde que não esteja em uso nem seja reservado pelo sistema.
    Quando existe, é ele que a lista da home usa e mostra; sem ele, vale o do e-mail.
  - **Páginas**: texto com imagens e arquivos (PDF, Word, planilhas etc., até 50 MB), em `/fulano/minha-pagina`.
    Os formatos aceitos estão em `ArquivoController::EXTENSOES`.
  - **Menu**: itens e subitens (dois níveis), em qualquer ordem. Um item pode ter nome diferente do título da página, e há títulos sem
    página, só para agrupar subitens. Uma página com subitens aparece como a primeira da lista que se abre.
  - **Páginas prontas**: Lattes, Orientações em andamento, Disciplinas e Cursos de extensão. O conteúdo é automático. Todas
    já vêm no menu; a pessoa pode mudar a posição de cada uma ou tirá-la. Fora do menu, a página só abre se for a inicial. Ficam em `App\Support\PaginasProntas`.
  - **Blocos laterais**: uma página também pode aparecer à esquerda ou à direita do texto, em todo o site. No celular, vai para baixo do texto.
  - **Página inicial**: qual página abre em `/fulano`: qualquer uma, própria ou pronta, mesmo fora do menu. O padrão é o Lattes; quem não tem
    Lattes no replicado aparece só com nome, função e departamento.
- Dentro do site, o topo do tema mostra o nome do docente, que leva à página inicial dele. O logo leva à
  lista geral. Para isso o cabeçalho e a barra de login da skin `fflch` foram copiados para `resources/views/vendor/laravel-usp-theme`.
- O botão "Acessar minha página" leva ao próprio site. Só aparece para quem já tem endereço.
- Toda página do site mostra ao público o endereço dele, na faixa do login, com um botão para copiar: o link alternativo ou, sem ele, o do e-mail.
- No próprio site, a pessoa vê o botão "Editar esta página" e edita ali mesmo.
- Toda gravação guarda uma versão. Em "Versões" dá para ver e reverter; reverter cria uma versão nova.
  Apagar uma página apaga também as versões dela.

Uma rota nova do sistema sempre vence um endereço de docente igual. Antes de criar uma, confira a tabela `enderecos`.
Nomes guardados para uso futuro ficam em `App\Support\Slug::RESERVADOS`.

O menu fica em `menu_itens`. As colunas `paginas.no_menu`, `sites.mostrar_lattes` e `sites.lattes_ordem` são do menu antigo: não são mais usadas
e ficaram no banco só para permitir voltar à versão anterior.

## Imagem Docker

A cada tag, `.github/workflows/docker.yml` gera a imagem e publica em `ghcr.io/fflch/docentes:<tag>`:

    git tag 1.0.0
    git push origin 1.0.0

O `.env` não entra na imagem. Em produção:

- `APP_URL` deve ser o endereço público com `https`, e `APP_DEBUG=false`.
- O sistema confia nos cabeçalhos `X-Forwarded-*` de qualquer proxy (`trustProxies` em `bootstrap/app.php`). Deixe o container
  acessível só pelo proxy reverso, que deve enviar `X-Forwarded-Proto`.
- Rode um segundo container da mesma imagem com `php artisan schedule:work`, para as sincronizações.
- As fotos, imagens e arquivos enviados pelos docentes ficam em `storage/app/private`. Monte um volume nessa pasta ou use
  `FILESYSTEM_DISK=s3`; sem isso elas se perdem quando o container é trocado.
