<?php

use App\Enums\Locale;
use App\Services\Ai\Chat\ChatRole;
use App\Services\Ai\Chat\ChatSystemPrompt;
use Illuminate\Support\Carbon;

test('the system prompt is a system message', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->role)->toBe(ChatRole::System);
});

test('the system prompt states today as a day, month and year', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)->toContain('Hoje é 14/12/2026.');
});

test('the system prompt makes the current year the year of months given without one', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)->toContain('o ano é o atual (2026).');
});

test('the system prompt treats any question naming a book or author as in scope and answers it with a tool', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Toda pergunta que cite um livro ou um autor está no escopo e deve ser respondida com uma ferramenta.');
});

test('the system prompt never refuses before calling a tool', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Nunca recuse antes de chamar uma ferramenta.');
});

test('the system prompt refuses only subjects unrelated to books, with a fixed sentence', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Só para assuntos sem relação com livros, autores, preços ou leitura, responda exatamente: "Só posso ajudar com livros e leitura."');
});

test('the system prompt allows saying the answer is unconfirmed only after a tool returned nothing useful', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Diga que não conseguiu confirmar somente depois que uma ferramenta chamada não retornou nada útil.')
        ->not->toContain('se nenhuma ferramenta confirmar');
});

test('the system prompt asks the model to search the library first for any book title, pages, year, author or price question', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Para todo título de livro que o usuário citar e para toda pergunta sobre páginas, ano de publicação, autor ou preço de um livro, chame search_library primeiro')
        ->toContain('use find_books, lookup_price ou lookup_author só para o que o usuário pedir em seguida.');
});

test('the system prompt fills filters only with what the user said and never turns a topic into an author', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Preencha filtros somente com o que o usuário disse')
        ->toContain('"filosofia" é gênero, nunca autor')
        ->toContain('um título de livro nunca é nome de autor');
});

test('the system prompt asks for Brazilian Portuguese with past tense for finished books and present tense for books in progress', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('trate o usuário por "você", com o verbo na terceira pessoa')
        ->toContain('Use o passado para livros terminados ou abandonados ("você abandonou", "você leu") e o presente para livros em andamento ("você está lendo").')
        ->toContain('Nunca diga "você abandona" para um livro abandonado.');
});

test('the system prompt sends list, shopping and want-to-read changes to propose_action and never asks the model to check duplicates', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('- Para colocar um livro na fila, adicioná-lo à lista de compras ou marcá-lo como quero ler, chame propose_action; ela só cria uma proposta que o usuário confirma pela tela. Nunca tente checar duplicatas por conta própria.');
});

test('the system prompt sends a new book found with find_books to save_suggestion', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Para guardar na lista de sugestões um livro novo que você achou com find_books, chame propose_action com kind save_suggestion e o título exato.');
});

test('the system prompt tells the model to include the say field, after any books, and never to repeat the note', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Quando um resultado trouxer o campo say, inclua essa frase na resposta (no idioma da resposta), sem acrescentar nada que afirme que algo foi gravado. Se o resultado também trouxer livros, liste-os antes da frase. O campo note é só uma instrução para você: nunca o repita ao usuário.');
});

test('the system prompt names the tools that answer about books the user lacks, prices and authors', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('use find_books')
        ->toContain('lookup_price')
        ->toContain('lookup_author');
});

test('the system prompt asks for Brazilian Portuguese answers in the Portuguese locale', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'), Locale::PtBr)->content)
        ->toContain('Responda sempre em português do Brasil, de forma curta e direta.')
        ->not->toContain('Always answer in English');
});

test('the system prompt asks for English answers in the English locale', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'), Locale::En)->content)
        ->toContain('Always answer in English, short and direct.')
        ->not->toContain('português do Brasil');
});

test('the system prompt follows the application locale when no locale is given', function () {
    app()->setLocale('en');

    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('Always answer in English, short and direct.');
});

test('the system prompt keeps its rules in Portuguese whatever the answer language', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'), Locale::En)->content)
        ->toContain('responda exatamente: "Só posso ajudar com livros e leitura."')
        ->toContain('Use o passado para livros terminados ou abandonados');
});

test('the system prompt tells the model to say reading statuses in words, never as technical values', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('read = lido, reading = lendo, abandoned = abandonado, want_to_read = quero ler.')
        ->toContain('Nunca mostre o valor técnico ao usuário.');
});

test('the system prompt sends taste questions to taste_profile', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('chame taste_profile.');
});

test('the system prompt sends open recommendation requests to recommend_books and keeps the order it receives', function () {
    expect(ChatSystemPrompt::for(Carbon::parse('2026-12-14'))->content)
        ->toContain('chame recommend_books e liste os livros na ordem recebida, cada um com sua razão.');
});
