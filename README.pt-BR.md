<p align="center">
  <img src="brand/releia-logo-pack/png/app-icon/app-icon-dark-macos-512.png" alt="releia" width="112">
</p>

<h1 align="center">releia</h1>

<p align="center">
  App pessoal para Mac que cataloga os livros físicos que você lê e transforma a leitura em estatísticas, notas e sugestões. Tem um assistente local que responde com base na sua própria biblioteca.
</p>

<p align="center">
  <a href="https://github.com/enzobreisc/releia/actions/workflows/tests.yml"><img src="https://github.com/enzobreisc/releia/actions/workflows/tests.yml/badge.svg" alt="tests"></a>
  <img src="https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white" alt="PHP 8.4">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/React-19-61DAFB?logo=react&logoColor=black" alt="React 19">
  <img src="https://img.shields.io/badge/license-MIT-blue" alt="Licença MIT">
</p>

<p align="center">
  <a href="README.md">English</a> · Português · <a href="https://enzobreisc.github.io/releia/">Demonstração online</a>
</p>

![Demonstração do releia: buscar um livro, adicioná-lo à biblioteca, ver a estante e abrir as estatísticas](docs/demo.gif)

## Índice

- [Por que existe](#por-que-existe)
- [Demonstração online](#demonstração-online)
- [Funcionalidades](#funcionalidades)
- [Telas](#telas)
- [Arquitetura](#arquitetura)
- [Assistente](#assistente)
- [Celular](#celular)
- [Engenharia](#engenharia)
- [Instalação](#instalação)
- [Desenvolvimento](#desenvolvimento)
- [Documentação](#documentação)

## Por que existe

Eu leio livros físicos e queria um só lugar para a biblioteca, o registro de leitura, as notas e a próxima compra, sem conta e sem os meus dados no servidor de outra pessoa. O Releia é esse lugar: um app Laravel empacotado como app de Mac, com um banco SQLite local e um modelo de linguagem local.

Também é um projeto de portfólio, então o código segue um padrão escrito ([CLAUDE.md](CLAUDE.md), em inglês) e as decisões por trás dele estão registradas em [docs/adr](docs/adr/README.md) (em inglês).

## Demonstração online

**[Abrir a demonstração web](https://enzobreisc.github.io/releia/)**: a mesma interface rodando no navegador, com uma biblioteca de exemplo e sem nada para instalar. Também tem layout de celular para telas estreitas.

- Os fluxos principais funcionam: biblioteca e estantes, adicionar livros, sessões de leitura, anotações, estatísticas, linha do tempo, fila, lista de compras e sugestões. As sugestões de exemplo já vêm prontas.
- Sua biblioteca fica no armazenamento local deste navegador e nunca é enviada a um servidor; "Restaurar dados" traz a biblioteca de exemplo de volta. As buscas de livros ainda vão do navegador para a Open Library e a BrasilAPI.
- Algumas coisas só funcionam no app: a janela da barra de menu, o registro pelo celular via Tailscale, as buscas no Google Books, a consulta de preços e o escaneamento de lombadas.
- Como funciona: a demonstração reaproveita as páginas React de `resources/js`. Os presenters do Laravel foram portados para TypeScript (`demo/src/presenters`) e conferidos contra páginas de referência exportadas do app em PHP, e os fluxos do usuário (adicionar, ler, comprar, desfazer) são reproduzidos a partir de cenários gravados no app. Detalhes em [demo/README.md](demo/README.md) (em inglês).

## Funcionalidades

- **Adicione livros em segundos** por ISBN ou título: metadados e capas vêm da Open Library, do Google Books e da BrasilAPI, e ficam em cache local. Uma capa também pode ser tirada de um link de produto da Amazon.
- **Ache qualquer coisa pelo teclado**: a paleta de comandos busca livros e autores enquanto você digita, além de pular entre telas ([detalhes](docs/command-palette.md)).
- **Comece com uma biblioteca de exemplo**: com a biblioteca vazia, o app abre com uma boas-vindas curta, três primeiros passos e uma biblioteca de exemplo opcional, carregada só quando não existe nenhum livro.
- **Registre sessões de leitura** na página inicial: arraste a barra ou digite a página em que você está, use +10, +25 ou +50 para avançar e clique em "Terminei" para concluir. Clique em "Iniciar sessão" para cronometrar a leitura. Uma janela na barra de menu, aberta com um atalho global (`⌘⇧L`, por padrão), registra a sessão sem sair do que você está fazendo.
- **Registre pelo celular**: o mesmo registro rápido é instalado na tela de início e fala com o Mac pelo [Tailscale](https://tailscale.com). Veja [Celular](#celular).
- **Biblioteca** em grade de capas ou numa estante de prateleiras nomeadas: a estante começa com cinco prateleiras vazias, onde você cria, renomeia e remove prateleiras e arrasta cada livro para onde quiser, em qualquer ordem; livros sem prateleira ficam na bandeja "Sem prateleira". As lombadas partem da capa real da edição, com um visual por editora.
- **Escaneamento de lombadas**: a partir de uma foto da prateleira (fotos HEIC do iPhone são convertidas automaticamente com a ferramenta `sips` do macOS), você marca os quatro cantos de uma lombada com uma lupa, e o app corrige a perspectiva e ajusta o resultado ao formato de lombada da estante. "Salvar e escanear o próximo" percorre todos os livros sem foto, e um livro deitado gira a mesma foto em 90 graus.
- **Página do livro** com todas as leituras, suas sessões, notas em Markdown e uma resenha por leitura; releituras são registradas separadamente.
- **Estatísticas**: livros e páginas por mês, ritmo, previsão da meta anual, gêneros e autores mais lidos e um calendário de leitura.
- **Wrapped**: um resumo do ano que pode ser exportado como quatro imagens.
- **Perfil e Ajustes**: o perfil é um retrato do leitor, com totais, livros fixados, as lombadas do ano e o calendário de leitura. Metas, idioma e a chave do Google Books ficam numa página de Ajustes.
- **Fila, lista de compras e sugestões**: planeje a próxima leitura, acompanhe o menor preço de uma edição desejada no Estante Virtual e receba sugestões, cada uma com o motivo, a partir dos livros que você avaliou bem, dos que quer ler e da lista de compras.
- **Assistente**: um chat sobre a sua biblioteca, com um modelo local, que também abre sobre um livro específico e continua um turno que ficou sem tempo. Veja [Assistente](#assistente).
- **Autores e linha do tempo**: estatísticas de leitura por autor, com fotos da Open Library ou da Wikipedia, e uma linha do tempo das leituras por ano.
- **Interface bilíngue** em português e inglês, incluindo datas, números e valores.
- **Offline primeiro**: tudo fica num banco SQLite local e as capas são baixadas para o disco, então o app continua funcionando sem conexão.

## Telas

| Biblioteca                                  | Estante                                     |
| ------------------------------------------- | ------------------------------------------- |
| ![Biblioteca](docs/screenshots/library.png) | ![Estante](docs/screenshots/bookcase.png)   |
| ![Livro](docs/screenshots/book.png)         | ![Estatísticas](docs/screenshots/stats.png) |
| ![Wrapped](docs/screenshots/wrapped.png)    | ![Início](docs/screenshots/home.png)        |
| ![Perfil](docs/screenshots/profile.png)     |                                             |

<sub>As telas usam a biblioteca de exemplo da demo web (`demo/export/seed.php`).</sub>

<sub>Telas do celular (390×844) do registro rápido e do fluxo do código de barras, da mesma biblioteca de exemplo.</sub>

| Registro rápido                                                                                | Código de barras: aguardando                                                                                            | Código de barras: já na biblioteca                                                                                                    | Cronômetro                                                                                                              |
| ---------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| <img src="docs/screenshots/mobile/quick-log.png" width="180" alt="Registro rápido no celular"> | <img src="docs/screenshots/mobile/quick-log-add.png" width="180" alt="Página do código de barras aguardando a leitura"> | <img src="docs/screenshots/mobile/quick-log-add-owned.png" width="180" alt="Página do código de barras de um livro já na biblioteca"> | <img src="docs/screenshots/mobile/quick-log-timer.png" width="180" alt="Registro rápido com o cronômetro em andamento"> |

| Paleta de comandos                                                                  | Assistente                                            |
| ----------------------------------------------------------------------------------- | ----------------------------------------------------- |
| ![Paleta de comandos buscando livros](docs/screenshots/desktop/command-palette.png) | ![Assistente](docs/screenshots/desktop/assistant.png) |

## Arquitetura

O [NativePHP](https://nativephp.com) empacota o PHP e o app Laravel num invólucro Electron. O invólucro controla as janelas, o ícone da barra de menu e o atalho global; a interface é Inertia e React servida pelo Laravel; os dados ficam num único arquivo SQLite. O resto é opcional e conversa com o app por HTTP.

```mermaid
flowchart LR
    subgraph mac["Seu Mac"]
        subgraph shell["Invólucro NativePHP (Electron)"]
            window["Janela principal"]
            menubar["Janela da barra de menu e atalho global"]
        end
        app["Laravel 13 + Inertia + React"]
        worker["Worker da fila"]
        db[("SQLite: biblioteca, notas, conversas, fila e cache")]
        ollama["Ollama (modelo local)"]
        searxng["SearXNG (opcional)"]
        server["Servidor PHP do launchd no endereço do Tailscale"]
    end

    phone["iPhone: registro rápido, Atalho, widget"]

    subgraph web["Fontes públicas"]
        openlibrary["Open Library"]
        googlebooks["Google Books"]
        brasilapi["BrasilAPI"]
        estante["Estante Virtual (preços)"]
    end

    window --> app
    menubar --> app
    app --> db
    app -->|"despacha os turnos do assistente"| worker
    worker --> db
    worker -->|"chat e chamadas de ferramentas"| ollama
    worker -->|"web_search"| searxng
    app --> openlibrary
    app --> googlebooks
    app --> brasilapi
    app --> estante
    phone -->|"Tailscale"| server
    server --> db
```

Mais em [docs/architecture.md](docs/architecture.md) (em inglês).

Destaques técnicos:

- **Uma tela, dois invólucros.** A página de registro rápido roda tanto na janela da barra de menu quanto como PWA instalável no celular: um agente `launchd` a serve pela tailnet usando o arquivo SQLite e o storage do app de desktop, e a página troca para controles do tamanho do toque quando não está dentro do app nativo.
- **Busca de metadados atrás de um único contrato.** Cada fonte implementa [`MetadataProvider`](app/Services/BookLookup/MetadataProvider.php). O [`BookLookupService`](app/Services/BookLookupService.php) consulta a Open Library primeiro e usa a BrasilAPI e o Google Books para completar ou como reserva, com cache dos resultados; uma nova fonte é só uma classe. As edições das editoras que já estão na sua biblioteca são listadas e sugeridas primeiro.
- **Sugestões explicáveis.** O [`RecommendationService`](app/Services/RecommendationService.php) parte dos livros que você avaliou bem e do que você quer ler ou comprar, busca outras obras dos mesmos autores, lê mais páginas da Open Library até juntar vinte novas, mantém no máximo três obras do mesmo autor, traz de volta no máximo uma sugestão ignorada por busca e ordena os candidatos pela pontuação ([`ScoredRanker`](app/Services/Recommendation/ScoredRanker.php)). Cada sugestão traz o motivo, e as buscas têm tempo limite e cache.
- **Controllers enxutos, serviços ricos.** As regras de negócio ficam nos serviços, e os presenters definem as props que cada página Inertia recebe. As páginas são pequenas: cada uma compõe componentes de uma pasta com o nome dela, com o estado em hooks `use-*` e os helpers puros em `lib/`.
- **i18n com o texto original como chave.** Os textos são escritos em português e traduzidos em [`lang/en.json`](lang/en.json); o type check falha se faltar uma chave no React, e um teste falha se faltar uma chave no PHP.

## Assistente

O Assistente é um chat sobre a sua biblioteca. Ele responde com base nos seus livros, notas, fila, lista de compras e estatísticas de leitura, e pode buscar livros que você não tem, autores, preços e, se você configurar a busca na web, a web. O modelo roda no seu Mac pelo [Ollama](https://ollama.com).

Ele responde de forma breve a perguntas gerais e usa o `web_search` para fatos recentes, notícias e qualquer coisa de que não tenha certeza. Respostas sobre livros, autores e preços precisam vir de uma ferramenta, nunca da memória do modelo. Os dados que saem da máquina são os termos de busca enviados à Open Library, o ISBN enviado ao Estante Virtual para consultar preços e, se você configurar a busca na web, os termos da pergunta enviados à sua própria instância do SearXNG, que os repassa aos buscadores que ele usa.

Na página de um livro, **Perguntar ao assistente** abre uma conversa sobre aquele livro: ele é citado no prompt, então "este livro" e "ele" são resolvidos, e cada fato continua vindo de uma ferramenta. Quando um turno termina por falta de tempo ou de rodadas, **Continuar** o retoma sem digitar a pergunta de novo ([detalhes](docs/assistant-context.md)).

O Assistente nunca altera os seus dados sozinho. A única ferramenta que escreve, o `propose_action`, cria um cartão de proposta no chat, e nada acontece até você confirmar. Você também pode descartar a proposta.

### Ferramentas

São dezesseis ferramentas registradas no [`AppServiceProvider`](app/Providers/AppServiceProvider.php):

| Ferramenta          | O que faz                                                                                                                                                                             | Fonte                         |
| ------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------- |
| `search_library`    | Encontra livros que você tem por título, autor, status, nota, páginas ou mês e ano de término                                                                                         | Sua biblioteca                |
| `get_queue`         | Lista a fila de leitura na ordem, com o total de páginas, o livro mais curto e o mais longo                                                                                           | Sua biblioteca                |
| `get_shopping_list` | Lista os livros desejados com preço estimado, loja e prioridade; os já comprados ficam ocultos, a não ser que sejam pedidos                                                           | Sua biblioteca                |
| `reading_stats`     | Totais, contagens por status, nota média, autores mais lidos e livros terminados em um ano                                                                                            | Sua biblioteca                |
| `reading_timeline`  | Livros terminados, começados e abandonados em um ano ou mês, com totais                                                                                                               | Sua biblioteca                |
| `search_notes`      | Pesquisa as anotações por texto, livro, tag ou tipo                                                                                                                                   | Sua biblioteca                |
| `taste_profile`     | Seus gêneros e autores preferidos, autores bem avaliados, o que você costuma abandonar e o seu ritmo                                                                                  | Sua biblioteca                |
| `library_gaps`      | Autores com um único livro, gêneros pouco representados e os livros "quero ler" parados há mais tempo                                                                                 | Sua biblioteca                |
| `related_to`        | Livros da sua biblioteca parecidos com um livro dado, por autor, gênero e editora                                                                                                     | Sua biblioteca                |
| `compare_books`     | Compara dois livros da sua biblioteca lado a lado                                                                                                                                     | Sua biblioteca                |
| `find_books`        | Pesquisa na Open Library livros que você não tem, por autor, texto livre e editora                                                                                                    | Open Library                  |
| `recommend_books`   | Escolhe livros novos a partir do seu gosto de leitura e explica cada um                                                                                                               | Sua biblioteca e Open Library |
| `lookup_author`     | Fatos sobre um autor na Open Library e o que você tem dele                                                                                                                            | Open Library e sua biblioteca |
| `lookup_price`      | Menor preço atual de um livro no Estante Virtual                                                                                                                                      | Estante Virtual               |
| `web_search`        | Pesquisa na web notícias, lançamentos, prêmios e qualquer assunto fora da biblioteca                                                                                                  | SearXNG (opcional)            |
| `propose_action`    | Propõe uma de oito mudanças: colocar na fila, adicionar à lista de compras, marcar como quero ler, salvar como sugestão, avaliar, mudar o status, anotar ou definir a meta de leitura | Propõe, você confirma         |

### Como funciona um turno

```mermaid
sequenceDiagram
    actor You as Você
    participant Page as Página do Assistente
    participant App as Laravel
    participant Worker as Worker da fila
    participant Agent as Laço do agente
    participant Model as Ollama
    participant Tools as Ferramentas

    You->>Page: Escreve uma pergunta
    Page->>App: POST da mensagem
    App->>App: Marca o turno como em andamento
    App->>Worker: Despacha RunAssistantTurn
    App-->>Page: Redireciona para a conversa
    loop A cada 400 ms enquanto o turno roda
        Page->>App: GET do turno
        App-->>Page: Ferramentas já usadas e o texto escrito até agora
    end
    Worker->>Agent: Roda o turno
    loop No máximo 5 rodadas, nenhuma começa depois de 45 s
        Agent->>Model: Conversa e definições das ferramentas
        Model-->>Agent: Texto em fluxo ou chamadas de ferramentas
        Agent->>Tools: Executa cada chamada
        Tools-->>Agent: Resultados
    end
    Agent-->>Worker: Resposta, ou um resultado de tempo esgotado ou falha
    Worker->>App: Grava as mensagens e marca o turno como concluído
    Page->>App: Recarrega as mensagens
    opt O modelo chamou propose_action
        Page-->>You: Cartão de proposta
        You->>Page: Confirma ou descarta
        Page->>App: POST da confirmação
        App->>App: Aplica a mudança
    end
```

- Cada mensagem roda como tarefa em segundo plano, no worker de fila que o NativePHP inicia. O servidor PHP embutido atende uma requisição por vez, então a página consulta o andamento a cada 400 ms e mostra cada ferramenta enquanto ela roda, e a resposta enquanto ela é escrita.
- Um turno não começa nova rodada depois de 45 segundos, e tem no máximo cinco rodadas de chamadas ao modelo e às ferramentas. A última rodada não tem ferramentas, então o modelo responde com o que encontrou. Repetir exatamente as chamadas de uma rodada anterior também encerra a busca. Se o tempo acabar, a resposta informa.
- Se o Ollama não estiver rodando ou o modelo não tiver sido baixado, a página avisa, e o resto do app continua funcionando.
- As respostas saem no idioma da interface (português do Brasil ou inglês), conforme a configuração salva; o worker da fila aplica essa configuração antes de cada turno.
- As conversas e suas propostas ficam no banco SQLite local. Cada resposta mostra as ferramentas que usou.

### Configuração

```bash
brew install ollama
brew services start ollama
ollama pull qwen3.5:4b   # cerca de 4 GB em disco, cerca de 6 GB na memória
```

Busca na web (opcional): rode o [SearXNG](https://docs.searxng.org) localmente, habilite o formato `json` em `search.formats` no `settings.yml` dele e aponte o app com `SEARXNG_URL` (padrão `http://localhost:8888`, `SEARXNG_TIMEOUT=8` segundos).

Os padrões são `OLLAMA_URL=http://localhost:11434`, `OLLAMA_CHAT_MODEL=qwen3.5:4b`, `OLLAMA_CHAT_TIMEOUT=60` (segundos por pedido ao modelo), `OLLAMA_CONTEXT_TOKENS=16384` e `OLLAMA_ANSWER_TOKENS=1024`, e podem ser alterados no `.env`. O contexto precisa comportar o prompt do sistema e as definições das ferramentas: sem isso o Ollama recusa todos os pedidos. O app pede ao modelo que não raciocine em voz alta (`think: false`), então escolha um modelo que respeite isso: raciocínio impresso atrapalha as chamadas de ferramentas.

### Limitações

- Livros novos vêm de edições da Open Library em português com ISBN brasileiro, para que cada um possa ser consultado e comprado aqui. Por isso, uma busca por autor estrangeiro pode trazer poucos livros.
- Os preços vêm do Estante Virtual, que não tem API e pode bloquear consultas automáticas. Quando isso acontece, o Assistente diz que não conseguiu consultar o preço, sem afirmar que o livro não está à venda.
- A busca na web exige uma instância do SearXNG; sem ela, o Assistente diz que não conseguiu pesquisar.
- Um modelo de 4B ainda comete erros. As respostas sobre a biblioteca vêm das ferramentas e mostram quais foram usadas; confira no app quando isso importar.

`php artisan releia:evaluate-assistant` roda um conjunto fixo de perguntas contra a biblioteca de exemplo e informa as ferramentas usadas, as respostas e o tempo gasto. Precisa do Ollama rodando.

## Celular

O registro rápido (`/quick-log`) é uma página com dois invólucros: a janela da barra de menu no Mac e um web app instalável no celular. Um agente `launchd` a serve só no endereço do [Tailscale](https://tailscale.com) do Mac, usando o mesmo arquivo SQLite e o mesmo storage do app de desktop, então uma sessão registrada de um lado aparece nos dois. O app não tem login, então nada fora da sua tailnet consegue acessá-lo.

- **Registro rápido**: anota a página em que você está, com cronômetro opcional, e tem controles do tamanho do toque no celular.
- **Atalho do código de barras**: o botão **+ Livro** roda um Atalho do iOS que escaneia o código de barras e abre uma página de confirmação no Mac. Ela busca o ISBN nas mesmas fontes do app de desktop.
- **Comando de configuração**: `php artisan releia:mobile-setup` preenche o agente do `launchd` com o endereço do Tailscale e os caminhos, aceita `--dry-run` e mostra a URL para abrir no celular.
- **Widget da tela de bloqueio**: um widget do [Scriptable](https://scriptable.app) mostra a sessão em andamento com um contador ao vivo, ou o último livro lido, os últimos sete dias e a sequência.

```mermaid
sequenceDiagram
    actor You as Você
    participant Shortcut as Atalho do iOS releia-livro
    participant Mac as Página de confirmação no Mac
    participant Lookup as BookScanService
    participant Sources as Open Library, BrasilAPI, Google Books
    participant DB as SQLite

    You->>Shortcut: Toca em + Livro e escaneia o código de barras
    Shortcut->>Mac: Abre /quick-log/add?isbn=...
    Mac->>Lookup: Resolve o código
    alt Não é um ISBN válido
        Mac-->>You: Aviso, com um campo para digitar o ISBN
    else ISBN válido
        Lookup->>DB: Já está na biblioteca?
        alt Já é seu
            Mac-->>You: Aviso e botão Ler de novo
        else Não é seu
            Lookup->>Sources: Procura a edição
            alt Encontrado
                Mac-->>You: Livro para confirmar
                You->>Mac: Escolhe Quero ler, Lendo ou Já li
                Mac->>DB: Salva o livro
                Mac-->>You: Livros adicionados na rodada e Escanear o próximo
            else Nenhuma fonte conhece o ISBN
                Mac-->>You: Formulário curto com o básico
            end
        end
    end
```

A configuração, a receita do Atalho e o widget estão em [docs/mobile-quick-log.md](docs/mobile-quick-log.md) (em inglês).

## Engenharia

Os padrões estão escritos em [CLAUDE.md](CLAUDE.md) e são verificados por ferramentas:

- `.github/workflows/tests.yml` roda `composer ci:check` a cada push para `main` e em cada pull request: `npm run check` (lint e formatação com Vite+), `npm run types:check` (`tsc`) e `composer test`, que roda o Pint em modo de checagem, o PHPStan (nível 7 com Larastan) e a suíte Pest.
- `.github/workflows/pages.yml` também exporta as páginas de referência, roda os testes da demonstração, gera a demonstração web e a publica no GitHub Pages a cada push para `main`.
- A suíte Pest tem 1.247 testes e 4.810 asserções (`php artisan test`, medido nesta branch). Ela cobre serviços, ferramentas, presenters, controllers, migrations e os arquivos de tradução.
- Textos em inglês faltando quebram o type check (React) e `tests/Feature/LocaleTest.php` (PHP).
- O Dependabot abre atualizações semanais de Composer, npm e GitHub Actions.

As decisões e seus custos estão em [docs/adr](docs/adr/README.md) (em inglês).

## Stack

| Camada     | Escolha                                  |
| ---------- | ---------------------------------------- |
| Backend    | Laravel 13, PHP 8.4                      |
| Desktop    | NativePHP Desktop 2 (Electron)           |
| Celular    | PWA servido pelo Tailscale               |
| Banco      | SQLite                                   |
| Front-end  | Inertia 3, React 19, TypeScript          |
| Estilo     | Tailwind CSS 4                           |
| Assistente | Ollama, SearXNG opcional                 |
| Qualidade  | Pest, PHPStan, Pint, Vite+ lint/fmt, tsc |

## Instalação

Baixe o `.dmg` mais recente em [Releases](https://github.com/enzobreisc/releia/releases/latest) (Apple Silicon) e arraste o **releia** para Aplicativos.

O app não é notarizado pela Apple, então o macOS bloqueia a primeira abertura. Abra **Ajustes do Sistema → Privacidade e Segurança** e clique em **Abrir Mesmo Assim**. Se o macOS disser que o app está danificado, remova a marca de quarentena:

```bash
xattr -dr com.apple.quarantine /Applications/releia.app
```

Para registrar sessões pelo celular, siga [docs/mobile-quick-log.md](docs/mobile-quick-log.md).

### Chave do Google Books (opcional)

Sem chave, o Google Books divide uma cota diária entre todos e costuma recusar as consultas; a Open Library e a BrasilAPI continuam funcionando. Para usar a sua própria cota, crie uma [chave da Books API](https://developers.google.com/books/docs/v1/using#APIKey) e cole na página de Ajustes. Ela fica criptografada no banco local e nunca faz parte do app publicado. Em desenvolvimento, `GOOGLE_BOOKS_API_KEY` no `.env` também funciona.

## Desenvolvimento

Requisitos: PHP 8.4, Composer, Node 22+.

```bash
composer setup        # instala dependências, gera APP_KEY, migra e faz o build
composer native:dev   # abre o app numa janela nativa (precisa de terminal interativo)
composer dev          # ou só o servidor web em http://localhost:8000
```

Para explorar o app com dados, rode a biblioteca de demonstração:

```bash
php artisan db:seed --class=DemoSeeder
```

Em desenvolvimento (`APP_DEBUG=true`) o app nativo usa `database/nativephp.sqlite`, separado do `database/database.sqlite` usado pelo `composer dev`. Ele é criado e migrado na primeira execução; depois de criar migrations novas, rode `php artisan native:migrate`.

| Comando                                   | O que roda                                                                                        |
| ----------------------------------------- | ------------------------------------------------------------------------------------------------- |
| `composer test`                           | Pint, PHPStan e Pest                                                                              |
| `composer ci:check`                       | O que o CI roda: `npm run check`, `npm run types:check` e `composer test`                         |
| `npm run check`                           | lint e formatação do front-end (também formata Markdown)                                          |
| `npm run types:check`                     | checagem de tipos do TypeScript                                                                   |
| `php artisan native:build mac`            | gera o `.app`, o `.dmg` e o `.zip`                                                                |
| `npm run demo:test`                       | testes da demonstração web contra as páginas de referência (rode antes `bash demo/export/run.sh`) |
| `npm run demo:build`                      | gera a demonstração web em `dist-demo/`                                                           |
| `php artisan releia:suggestions`          | busca sugestões novas                                                                             |
| `php artisan releia:lookup "…"`           | busca metadados de um livro sem salvar                                                            |
| `php artisan releia:fill-shopping-prices` | busca os preços da lista de compras                                                               |
| `php artisan releia:evaluate-assistant`   | roda as perguntas fixas do assistente contra a biblioteca de exemplo                              |
| `php artisan releia:mobile-setup`         | grava o agente `launchd` do registro rápido do celular com o seu endereço do Tailscale            |
| `composer arch`                           | roda só os testes de arquitetura                                                                  |

### Estrutura

```
app/
  Enums/                ReadingStatus, BookSource, Locale…
  Http/Controllers/     um controller enxuto por tela
  Http/Presenters/      formatam as props enviadas a cada página Inertia
  Http/Requests/        validação, um Form Request por ação
  Jobs/                 RunAssistantTurn
  Models/               Book, Reading, ReadingSession, Note…
  Native/               janela da barra de menu e atalho global
  Services/             regras de domínio: busca, leituras, estatísticas, sugestões…
    Ai/Chat/            o Assistente: laço do agente, modelo, prompt e ferramentas
    BookLookup/         fontes de metadados (Open Library, Google Books, BrasilAPI)
    PriceLookup/        preços da lista de compras (Estante Virtual)
    Recommendation/     busca e ordenação das sugestões
    WebSearch/          o contrato do buscador na web e a implementação com SearXNG
  Console/Commands/     releia:suggestions, releia:lookup, releia:evaluate-assistant…
resources/js/
  pages/                uma página Inertia por tela, enxuta
  components/           UI compartilhada, mais uma pasta por página (book/, stats/…)
  hooks/                estado e efeitos extraídos dos componentes
  lib/                  helpers puros: formatação, datas, rotas, i18n
lang/en.json            traduções para inglês
demo/                   demonstração web: dados de exemplo, páginas de referência, casca do navegador
docs/                   arquitetura, registros de decisão e configuração do celular
tests/Feature/          testes de comportamento por funcionalidade
```

## Documentação

Os documentos abaixo estão em inglês.

- [Arquitetura](docs/architecture.md): camadas, o contrato de props das páginas, o registro rápido de dois invólucros, o laço do agente e a demonstração.
- [Registros de decisão](docs/adr/README.md): por que o app é construído assim e o que isso custa.
- [Registro rápido no celular](docs/mobile-quick-log.md): configuração do Tailscale, o Atalho do código de barras e o widget.
- [Paleta de comandos](docs/command-palette.md), [Contexto do assistente](docs/assistant-context.md), [Sessões de leitura](docs/reading-sessions.md) e [Testes](docs/testing.md).
- [Demonstração web](demo/README.md): exportação, páginas de referência e testes.
- [Notas de portfólio](docs/PORTFOLIO.md): o que deixaria o projeto mais forte e como apresentá-lo.
- [Contribuição](CONTRIBUTING.md), [Histórico de mudanças](CHANGELOG.md) e [Política de segurança](SECURITY.md).

## Licença

[MIT](LICENSE)
