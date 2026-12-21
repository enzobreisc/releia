<p align="center">
  <img src="brand/releia-logo-pack/png/app-icon/app-icon-dark-macos-512.png" alt="releia" width="112">
</p>

<h1 align="center">releia</h1>

<p align="center">
  App pessoal para Mac que cataloga os livros físicos que você lê e transforma a leitura em estatísticas, notas e sugestões.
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

## Demonstração online

**[Abrir a demonstração web](https://enzobreisc.github.io/releia/)**: a mesma interface rodando no navegador, com uma biblioteca de exemplo e sem nada para instalar. Também tem layout de celular para telas estreitas.

- Os fluxos principais funcionam: biblioteca e estantes, adicionar livros, sessões de leitura, anotações, estatísticas, linha do tempo, fila, lista de compras e sugestões. As sugestões de exemplo já vêm prontas.
- Sua biblioteca fica no armazenamento local deste navegador e nunca é enviada a um servidor; "Restaurar dados" traz a biblioteca de exemplo de volta. As buscas de livros ainda vão do navegador para a Open Library e a BrasilAPI.
- Algumas coisas só funcionam no app: a janela da barra de menu, o registro pelo celular via Tailscale, as buscas no Google Books, a consulta de preços e o escaneamento de lombadas.
- Como funciona: a demonstração reaproveita as páginas React de `resources/js`. Os presenters do Laravel foram portados para TypeScript (`demo/src/presenters`) e conferidos contra páginas de referência exportadas do app em PHP, e os fluxos do usuário (adicionar, ler, comprar, desfazer) são reproduzidos a partir de cenários gravados no app. Detalhes em [demo/README.md](demo/README.md) (em inglês).

## Funcionalidades

- **Adicione livros em segundos** por ISBN ou título: metadados e capas vêm da Open Library, do Google Books e da BrasilAPI, e ficam em cache local. Uma capa também pode ser tirada de um link de produto da Amazon.
- **Registre sessões de leitura** na página inicial: arraste a barra ou digite a página em que você está, use +10, +25 ou +50 para avançar e clique em "Terminei" para concluir. Clique em "Iniciar sessão" para cronometrar a leitura. Uma janela na barra de menu, aberta com um atalho global (`⌘⇧L`, por padrão), registra a sessão sem sair do que você está fazendo.
- **Registre pelo celular**: o mesmo registro rápido é instalado na tela de início como web app e fala com o Mac pelo [Tailscale](https://tailscale.com), usando o mesmo banco. Ele registra a página em que você está, com cronômetro opcional, cadastra livros pelo código de barras com um Atalho do iOS, e um widget na tela de bloqueio conta a sessão em andamento ([configuração](docs/mobile-quick-log.md)).
- **Biblioteca** em grade de capas ou numa estante de prateleiras nomeadas: a estante começa com cinco prateleiras vazias, onde você cria, renomeia e remove prateleiras e arrasta cada livro para onde quiser, em qualquer ordem; livros sem prateleira ficam na bandeja "Sem prateleira". As lombadas partem da capa real da edição, com um visual por editora.
- **Escaneamento de lombadas**: a partir de uma foto da prateleira (fotos HEIC do iPhone são convertidas automaticamente com a ferramenta `sips` do macOS), você marca os quatro cantos de uma lombada com uma lupa, e o app corrige a perspectiva e ajusta o resultado ao formato de lombada da estante. "Salvar e escanear o próximo" percorre todos os livros sem foto, e um livro deitado gira a mesma foto em 90 graus.
- **Página do livro** com todas as leituras, suas sessões, notas em Markdown e uma resenha por leitura; releituras são registradas separadamente.
- **Estatísticas**: livros e páginas por mês, ritmo, previsão da meta anual, gêneros e autores mais lidos e um calendário de leitura.
- **Wrapped**: um resumo do ano que pode ser exportado como quatro imagens.
- **Perfil e Ajustes**: o perfil é um retrato do leitor, com totais, livros fixados, as lombadas do ano e o calendário de leitura. Metas, idioma e a chave do Google Books ficam numa página de Ajustes.
- **Fila, lista de compras e sugestões**: planeje a próxima leitura, acompanhe o menor preço de uma edição desejada no Estante Virtual e receba sugestões, cada uma com o motivo, a partir dos livros que você avaliou bem, dos que quer ler e da lista de compras. Para pedir algo específico, como "mais do Dostoiévski, mas curto", peça ao Assistente.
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

## Destaques técnicos

- **Um app Laravel entregue como app nativo.** O [NativePHP](https://nativephp.com) empacota o PHP e o app no Electron, então o mesmo código renderiza a interface em Inertia + React e controla a janela, o ícone da barra de menu e o atalho global ([`app/Native/QuickLog.php`](app/Native/QuickLog.php)).
- **Uma tela, dois invólucros.** A página de registro rápido roda tanto na janela da barra de menu quanto como PWA instalável no celular: um agente `launchd` a serve pela tailnet usando o arquivo SQLite e o storage do app de desktop, e a página troca para controles do tamanho do toque quando não está dentro do app nativo.
- **Busca de metadados atrás de um único contrato.** Cada fonte implementa [`MetadataProvider`](app/Services/BookLookup/MetadataProvider.php). O [`BookLookupService`](app/Services/BookLookupService.php) consulta a Open Library primeiro e usa a BrasilAPI e o Google Books para completar ou como reserva, com cache dos resultados; uma nova fonte é só uma classe. As edições das editoras que já estão na sua biblioteca aparecem e são sugeridas primeiro.
- **Sugestões explicáveis.** O [`RecommendationService`](app/Services/RecommendationService.php) parte dos livros que você avaliou bem e do que você quer ler ou comprar, busca outras obras dos mesmos autores, lê mais páginas da Open Library até juntar vinte novas, mantém no máximo três obras do mesmo autor, traz de volta no máximo uma sugestão ignorada por busca e ordena os candidatos pela pontuação ([`ScoredRanker`](app/Services/Recommendation/ScoredRanker.php)). Cada sugestão traz o motivo, e as buscas têm limite de tempo e cache.
- **Controllers enxutos, serviços ricos.** As regras de negócio ficam nos serviços, e os presenters definem as props que cada página Inertia recebe.
- **Páginas enxutas, componentes pequenos.** Cada página React só compõe componentes que ficam numa pasta com o nome dela; o estado fica em hooks `use-*` e os helpers puros em `lib/`, então nenhuma página vira um arquivo de mil linhas.
- **i18n com o texto original como chave.** Os textos são escritos em português e traduzidos em [`lang/en.json`](lang/en.json); o type check falha se faltar uma chave no React, e um teste falha se faltar uma chave no PHP.
- **Qualidade garantida no CI.** Pint, PHPStan, testes de feature com Pest, lint e formatação com Vite+ e `tsc` rodam a cada push para `main` e em cada pull request. A demonstração web é gerada e publicada no GitHub Pages a cada push para `main`.

## Stack

| Camada    | Escolha                                  |
| --------- | ---------------------------------------- |
| Backend   | Laravel 13, PHP 8.4                      |
| Desktop   | NativePHP Desktop 2 (Electron)           |
| Celular   | PWA servido pelo Tailscale               |
| Banco     | SQLite                                   |
| Front-end | Inertia 3, React 19, TypeScript          |
| Estilo    | Tailwind CSS 4                           |
| Qualidade | Pest, PHPStan, Pint, Vite+ lint/fmt, tsc |

## Instalação

Baixe o `.dmg` mais recente em [Releases](https://github.com/enzobreisc/releia/releases/latest) (Apple Silicon) e arraste o **releia** para Aplicativos.

O app não é notarizado pela Apple, então o macOS bloqueia a primeira abertura. Abra **Ajustes do Sistema → Privacidade e Segurança** e clique em **Abrir Mesmo Assim**. Se o macOS disser que o app está danificado, remova a marca de quarentena:

```bash
xattr -dr com.apple.quarantine /Applications/releia.app
```

Para registrar sessões pelo celular, siga [docs/mobile-quick-log.md](docs/mobile-quick-log.md).

## Chave do Google Books (opcional)

Sem chave, o Google Books divide uma cota diária entre todos e costuma recusar as consultas; a Open Library e a BrasilAPI continuam funcionando. Para usar a sua própria cota, crie uma [chave da Books API](https://developers.google.com/books/docs/v1/using#APIKey) e cole na página de Ajustes. Ela fica criptografada no banco local e nunca faz parte do app publicado. Em desenvolvimento, `GOOGLE_BOOKS_API_KEY` no `.env` também funciona.

## Assistente (opcional)

O Assistente é um chat sobre a sua biblioteca. Ele responde com base nos seus livros, notas, fila, lista de compras e estatísticas de leitura, e pode buscar livros que você não tem, autores e preços. O modelo roda no seu Mac pelo [Ollama](https://ollama.com). Os dados que saem da máquina são os termos de busca enviados à Open Library, o ISBN enviado ao Estante Virtual para consultar preços e, se você configurar a busca na web, os termos da pergunta enviados à sua própria instância do SearXNG, que os repassa aos buscadores que ele usa.

Configuração:

```bash
brew install ollama
brew services start ollama
ollama pull qwen3.5:4b   # cerca de 4 GB em disco, cerca de 6 GB na memória
```

Busca na web (opcional): rode o [SearXNG](https://docs.searxng.org) localmente, habilite o formato `json` em `search.formats` no `settings.yml` dele e aponte o app com `SEARXNG_URL` (padrão `http://localhost:8888`, `SEARXNG_TIMEOUT=8` segundos).

Os padrões são `OLLAMA_URL=http://localhost:11434`, `OLLAMA_CHAT_MODEL=qwen3.5:4b`, `OLLAMA_CHAT_TIMEOUT=60` (segundos por pedido ao modelo), `OLLAMA_CONTEXT_TOKENS=16384` e `OLLAMA_ANSWER_TOKENS=1024`, e podem ser alterados no `.env`. O contexto precisa comportar o prompt do sistema e as definições das ferramentas (cerca de 5.000 tokens): sem isso o Ollama recusa todos os pedidos. O app pede ao modelo que não raciocine em voz alta (`think: false`), então escolha um modelo que respeite isso: raciocínio impresso atrapalha as chamadas de ferramentas.

| Ferramenta          | O que faz                                                                                                       | Lê ou propõe                         |
| ------------------- | --------------------------------------------------------------------------------------------------------------- | ------------------------------------ |
| `search_library`    | Encontra livros que você tem por autor, título, status, nota, páginas ou data de término                        | Lê a sua biblioteca                  |
| `get_queue`         | Lista a fila de leitura na ordem, com o total de páginas                                                        | Lê a sua biblioteca                  |
| `get_shopping_list` | Lista os livros desejados com preço estimado e loja; os já comprados ficam ocultos, a não ser que sejam pedidos | Lê a sua biblioteca                  |
| `reading_stats`     | Totais, contagens por status, nota média, autores mais lidos e livros terminados em um ano                      | Lê a sua biblioteca                  |
| `search_notes`      | Pesquisa as anotações por texto, livro, tag ou tipo                                                             | Lê a sua biblioteca                  |
| `find_books`        | Pesquisa na Open Library livros que você não tem, por autor ou assunto                                          | Lê a Open Library                    |
| `lookup_author`     | Fatos sobre um autor na Open Library e o que você tem dele                                                      | Lê a Open Library e a sua biblioteca |
| `lookup_price`      | Menor preço atual de um livro no Estante Virtual                                                                | Lê o Estante Virtual                 |
| `web_search`        | Pesquisa na web notícias, lançamentos, prêmios e qualquer assunto fora da biblioteca                            | Lê a web pelo SearXNG                |
| `propose_action`    | Propõe colocar um livro na fila ou na lista de compras, ou marcá-lo como quero ler                              | Propõe                               |

O Assistente nunca altera os seus dados sozinho. O `propose_action` mostra um cartão de proposta no chat, e o livro só é adicionado ou marcado depois que você confirma; você também pode descartar a proposta.

Como funciona um turno:

- Cada mensagem roda como tarefa em segundo plano, no worker de fila que o NativePHP inicia. O servidor PHP embutido atende uma requisição por vez, então a página consulta o andamento a cada segundo e mostra cada ferramenta enquanto ela roda.
- Um turno não começa nova rodada depois de 45 segundos, e tem no máximo cinco rodadas de chamadas ao modelo e às ferramentas. Ao passar desse limite, a resposta informa que o tempo acabou.
- Se o Ollama não estiver rodando ou o modelo não tiver sido baixado, a página avisa, e o resto do app continua funcionando.
- As respostas saem no idioma da interface (português do Brasil ou inglês), conforme a configuração salva; o worker da fila aplica essa configuração antes de cada turno.
- As conversas e suas propostas ficam no banco SQLite local. Cada resposta mostra as ferramentas que usou.

Limitações:

- Livros novos vêm de edições da Open Library em português com ISBN brasileiro, para que cada um possa ser consultado e comprado aqui. Por isso, uma busca por autor estrangeiro pode trazer poucos livros.
- Os preços vêm do Estante Virtual, que não tem API e pode bloquear consultas automáticas. Quando isso acontece, o Assistente diz que não conseguiu consultar o preço, sem afirmar que o livro não está à venda.
- A busca na web exige uma instância do SearXNG (veja acima); sem ela, o Assistente diz que não conseguiu pesquisar.
- Um modelo de 4B ainda comete erros. As respostas sobre a biblioteca vêm das ferramentas e mostram quais foram usadas; confira no app quando isso importar.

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
| `npm run check`                           | lint e formatação do front-end                                                                    |
| `npm run types:check`                     | checagem de tipos do TypeScript                                                                   |
| `php artisan native:build mac`            | gera o `.app`, o `.dmg` e o `.zip`                                                                |
| `npm run demo:test`                       | testes da demonstração web contra as páginas de referência (rode antes `bash demo/export/run.sh`) |
| `npm run demo:build`                      | gera a demonstração web em `dist-demo/`                                                           |
| `php artisan releia:suggestions`          | busca sugestões novas                                                                             |
| `php artisan releia:lookup "…"`           | busca metadados de um livro sem salvar                                                            |
| `php artisan releia:fill-shopping-prices` | busca os preços da lista de compras                                                               |

## Estrutura

```
app/
  Enums/                ReadingStatus, BookSource, Locale…
  Http/Controllers/     um controller enxuto por tela
  Http/Presenters/      formatam as props enviadas a cada página Inertia
  Models/               Book, Reading, ReadingSession, Note…
  Native/               janela da barra de menu e atalho global
  Services/             regras de domínio: busca, leituras, estatísticas, sugestões…
    Ai/                 o Assistente: chat, ferramentas e o modelo local
    BookLookup/         fontes de metadados (Open Library, Google Books, BrasilAPI)
    PriceLookup/        preços da lista de compras (Estante Virtual)
    Recommendation/     busca e ordenação das sugestões
  Console/Commands/     releia:suggestions, releia:lookup…
resources/js/
  pages/                uma página Inertia por tela, enxuta
  components/           UI compartilhada, mais uma pasta por página (book/, stats/…)
  hooks/                estado e efeitos extraídos dos componentes
  lib/                  helpers puros: formatação, datas, rotas, i18n
lang/en.json            traduções para inglês
demo/                   demonstração web: dados de exemplo, páginas de referência, casca do navegador
tests/Feature/          testes de comportamento por funcionalidade
```

## Licença

[MIT](LICENSE)
