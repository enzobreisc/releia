<?php

use App\Services\Ai\Chat\Tools\ChatTool;
use App\Services\BookLookup\MetadataProvider;

/**
 * @return list<class-string>
 */
function classesNamed(string $directory, string $suffix): array
{
    $files = glob(dirname(__DIR__, 2)."/app/Services/{$directory}/*{$suffix}.php") ?: [];

    return array_map(
        fn (string $file) => 'App\\Services\\'.str_replace('/', '\\', $directory).'\\'.basename($file, '.php'),
        $files,
    );
}

arch('the application never leaves debugging calls behind')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'var_export', 'print_r'])
    ->not->toBeUsed();

arch('only configuration files read environment variables')
    ->expect('App')
    ->not->toUse('env');

arch('Eloquent models extend the Eloquent base model')
    ->expect('App\Models')
    ->classes()
    ->toExtend('Illuminate\Database\Eloquent\Model');

arch('everything in the enums namespace is an enum')
    ->expect('App\Enums')
    ->toBeEnums();

arch('form requests extend the framework form request')
    ->expect('App\Http\Requests')
    ->classes()
    ->toExtend('Illuminate\Foundation\Http\FormRequest')
    ->ignoring('App\Http\Requests\ValidatesGoals');

arch('controllers extend the base controller')
    ->expect('App\Http\Controllers')
    ->classes()
    ->toExtend('App\Http\Controllers\Controller')
    ->ignoring('App\Http\Controllers\Controller');

arch('controllers do not touch the database facade')
    ->expect('App\Http\Controllers')
    ->not->toUse('Illuminate\Support\Facades\DB');

arch('services do not depend on controllers')
    ->expect('App\Services')
    ->not->toUse('App\Http\Controllers');

arch('presenters do not depend on controllers')
    ->expect('App\Http\Presenters')
    ->not->toUse('App\Http\Controllers');

arch('models do not depend on the http layer')
    ->expect('App\Models')
    ->not->toUse('App\Http');

arch('the AI services do not depend on the http layer')
    ->expect('App\Services\Ai')
    ->not->toUse('App\Http');

arch('the metadata provider contract is an interface')
    ->expect('App\Services\BookLookup\MetadataProvider')
    ->toBeInterface();

it('has every metadata provider implementing the metadata provider contract', function () {
    expect(classesNamed('BookLookup', 'Provider'))->each->toImplement(MetadataProvider::class);
});

arch('the web search contract is an interface')
    ->expect('App\Services\WebSearch\WebSearchEngine')
    ->toBeInterface();

arch('web search engines implement the contract')
    ->expect('App\Services\WebSearch\SearxngEngine')
    ->toImplement('App\Services\WebSearch\WebSearchEngine');

arch('the author photo contract is an interface')
    ->expect('App\Services\AuthorPhoto\AuthorPhotoSource')
    ->toBeInterface();

arch('the chat tool contract is an interface')
    ->expect('App\Services\Ai\Chat\Tools\ChatTool')
    ->toBeInterface();

it('has every chat tool implementing the chat tool contract', function () {
    expect(classesNamed('Ai/Chat/Tools', 'Tool'))->each->toImplement(ChatTool::class);
});

it('finds the classes the naming rules apply to', function () {
    expect(classesNamed('BookLookup', 'Provider'))->not->toBeEmpty()
        ->and(classesNamed('Ai/Chat/Tools', 'Tool'))->not->toBeEmpty();
});
