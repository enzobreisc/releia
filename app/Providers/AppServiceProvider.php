<?php

namespace App\Providers;

use App\Events\QuickLogShortcutPressed;
use App\Native\ShowQuickLogWindow;
use App\Services\Ai\Chat\ChatModel;
use App\Services\Ai\Chat\ChatModelLimits;
use App\Services\Ai\Chat\ChatPromptSize;
use App\Services\Ai\Chat\ConversationWindow;
use App\Services\Ai\Chat\OllamaChatModel;
use App\Services\Ai\Chat\Tools\CompareBooksTool;
use App\Services\Ai\Chat\Tools\FindBooksTool;
use App\Services\Ai\Chat\Tools\GetQueueTool;
use App\Services\Ai\Chat\Tools\GetShoppingListTool;
use App\Services\Ai\Chat\Tools\LibraryGapsTool;
use App\Services\Ai\Chat\Tools\LookupAuthorTool;
use App\Services\Ai\Chat\Tools\LookupPriceTool;
use App\Services\Ai\Chat\Tools\ProposeActionTool;
use App\Services\Ai\Chat\Tools\ReadingStatsTool;
use App\Services\Ai\Chat\Tools\ReadingTimelineTool;
use App\Services\Ai\Chat\Tools\RecommendBooksTool;
use App\Services\Ai\Chat\Tools\RelatedToTool;
use App\Services\Ai\Chat\Tools\SearchLibraryTool;
use App\Services\Ai\Chat\Tools\SearchNotesTool;
use App\Services\Ai\Chat\Tools\TasteProfileTool;
use App\Services\Ai\Chat\Tools\ToolRegistry;
use App\Services\Ai\Chat\Tools\WebSearchTool;
use App\Services\BookLookup\OpenLibraryAvailability;
use App\Services\HeicConverter;
use App\Services\SipsHeicConverter;
use App\Services\WebSearch\SearxngEngine;
use App\Services\WebSearch\WebSearchEngine;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(OpenLibraryAvailability::class);
        $this->app->bind(HeicConverter::class, SipsHeicConverter::class);
        $this->app->bind(ChatModel::class, fn (): ChatModel => new OllamaChatModel(
            config('services.ollama.url'),
            config('services.ollama.chat_model'),
            config('services.ollama.timeout'),
            app(ChatModelLimits::class),
        ));
        $this->app->bind(ChatModelLimits::class, fn (): ChatModelLimits => ChatModelLimits::fromConfig());
        $this->app->bind(ConversationWindow::class, fn (): ConversationWindow => new ConversationWindow(
            app(ChatModelLimits::class)->historyCharacters(app(ChatPromptSize::class)->characters()),
        ));
        $this->app->bind(WebSearchEngine::class, fn (): WebSearchEngine => new SearxngEngine(
            config()->string('services.searxng.url'),
            config()->integer('services.searxng.timeout'),
        ));
        $this->app->bind(ToolRegistry::class, fn (): ToolRegistry => new ToolRegistry([
            app(SearchLibraryTool::class),
            app(GetQueueTool::class),
            app(GetShoppingListTool::class),
            app(ReadingStatsTool::class),
            app(SearchNotesTool::class),
            app(FindBooksTool::class),
            app(TasteProfileTool::class),
            app(RecommendBooksTool::class),
            app(LookupPriceTool::class),
            app(LookupAuthorTool::class),
            app(ProposeActionTool::class),
            app(CompareBooksTool::class),
            app(ReadingTimelineTool::class),
            app(LibraryGapsTool::class),
            app(RelatedToTool::class),
            app(WebSearchTool::class),
        ]));
    }

    public function boot(): void
    {
        $this->configureDefaults();

        // The shortcut arrives over HTTP (_native/api/events), so the listener must be registered for every request.
        Event::listen(QuickLogShortcutPressed::class, ShowQuickLogWindow::class);
    }

    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
