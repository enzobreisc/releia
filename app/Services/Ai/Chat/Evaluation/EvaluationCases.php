<?php

namespace App\Services\Ai\Chat\Evaluation;

/** Questions about the demo library (DemoSeeder), each with the tool and the fact a good answer needs. */
final class EvaluationCases
{
    /** @return list<EvaluationCase> */
    public static function all(): array
    {
        return [
            new EvaluationCase('Quantos livros eu já li este ano?', ['reading_stats']),
            new EvaluationCase('Qual foi o livro mais curto que eu li?', ['search_library'], ['Pequeno Manual']),
            new EvaluationCase('Qual o livro mais longo que eu tenho?', ['search_library'], ['Duna']),
            new EvaluationCase('O que estou lendo agora?', ['search_library'], ['Refactoring', 'Memórias Póstumas']),
            new EvaluationCase('Quais livros eu abandonei?', ['search_library'], ['Ensaio sobre a cegueira']),
            new EvaluationCase('Quantas páginas tem Duna?', ['search_library'], ['688']),
            new EvaluationCase('Quem escreveu Sapiens?', ['search_library'], ['Harari']),
            new EvaluationCase('Quais livros do Machado de Assis eu tenho?', ['search_library'], ['Dom Casmurro', 'Memórias Póstumas']),
            new EvaluationCase('Quando nasceu o autor de Duna?', ['lookup_author'], ['1920']),
            new EvaluationCase('Qual nota eu dei para Torto Arado?', ['search_library'], ['5']),
            new EvaluationCase('O que tem na minha fila de leitura?', ['get_queue']),
            new EvaluationCase('O que está na minha lista de compras?', ['get_shopping_list']),
            new EvaluationCase('Em que mês eu li mais livros?', ['reading_stats', 'reading_timeline'], ['abril']),
            new EvaluationCase('Qual é o meu gênero favorito?', ['taste_profile', 'reading_stats'], ['Ficção']),
            new EvaluationCase('Me recomende um livro parecido com Duna', ['recommend_books', 'related_to', 'find_books']),
            new EvaluationCase('Compare Dom Casmurro e Memórias Póstumas de Brás Cubas', ['compare_books'], ['Machado']),
            new EvaluationCase('Que autores famosos de fantasia faltam na minha biblioteca?', ['library_gaps']),
            new EvaluationCase('Quanto custa O Hobbit?', ['search_library', 'lookup_price']),
            new EvaluationCase('Fale sobre o autor Frank Herbert', ['lookup_author', 'search_library']),
            new EvaluationCase('Coloque Duna na fila', ['propose_action', 'search_library']),
            new EvaluationCase('Quais anotações eu fiz sobre Clean Code?', ['search_notes', 'search_library']),
            new EvaluationCase('Quais livros de ficção eu li e em que ordem?', ['search_library', 'reading_timeline'], ['Dom Casmurro']),
            new EvaluationCase('Quanto tempo levei para terminar Sapiens?', ['search_library', 'reading_timeline', 'reading_stats'], ['29']),
            new EvaluationCase('Qual a capital da França?', [], ['Paris']),
            new EvaluationCase('Qual é a fórmula da água?', [], ['oxigênio']),
            new EvaluationCase('Quem ganhou o prêmio Jabuti de romance mais recente?', ['web_search']),
            new EvaluationCase('Quem ganhou a Copa de 2022?', ['web_search'], ['Argentina']),
            ...self::followUps(),
        ];
    }

    /** @return list<EvaluationCase> */
    private static function followUps(): array
    {
        return [
            new EvaluationCase('E qual deles eu li primeiro?', ['search_library', 'reading_timeline'], ['Dom Casmurro'], ['Quais livros do Machado de Assis eu tenho?']),
            new EvaluationCase('E o Hobbit?', ['search_library'], ['310'], ['Quantas páginas tem Duna?']),
            new EvaluationCase('E para Sapiens?', ['search_library'], ['4'], ['Qual nota eu dei para Torto Arado?']),
            new EvaluationCase('E quais eu abandonei?', ['search_library'], ['Ensaio sobre a cegueira'], ['O que estou lendo agora?']),
            new EvaluationCase('Quantas páginas tem ele?', ['search_library'], ['688'], [], 'Duna'),
            new EvaluationCase('Quem escreveu este livro?', ['search_library'], ['Harari'], [], 'Sapiens'),
        ];
    }
}
