<?php

use App\Models\Book;
use App\Models\Setting;
use App\Services\GoalService;
use App\Services\SampleLibrary;
use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('flags an empty library on the home page', function () {
    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('is_library_empty', true));
});

it('stops flagging the library as empty once a book exists', function () {
    Book::factory()->create();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('is_library_empty', false));
});

it('loads the sample library into an empty library', function () {
    $this->post(route('sample-library.store'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('toast.kind', 'success');

    expect(Book::query()->count())->toBe(12)
        ->and(Setting::get(GoalService::YEARLY_SETTING))->toBe(12);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('is_library_empty', false));
});

it('refuses to load the sample library when a book already exists', function () {
    Book::factory()->create(['title' => 'Mine']);

    $this->post(route('sample-library.store'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('toast.kind', 'error');

    expect(Book::query()->pluck('title')->all())->toBe(['Mine']);
});

it('keeps an existing yearly goal when loading the sample library', function () {
    Setting::put(GoalService::YEARLY_SETTING, 30);

    app(SampleLibrary::class)->load();

    expect(Setting::get(GoalService::YEARLY_SETTING))->toBe(30);
});

it('seeds the sample library through the demo seeder', function () {
    $this->seed(DemoSeeder::class);

    expect(Book::query()->count())->toBe(12);
});
