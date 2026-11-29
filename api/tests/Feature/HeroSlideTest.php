<?php

use App\Filament\Resources\HeroSlideResource\Pages\CreateHeroSlide;
use App\Models\HeroSlide;
use App\Models\User;
use Database\Seeders\HeroSlideSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(fn () => Storage::fake('public'));

it('lists active slides in order with image urls and buttons', function () {
    HeroSlide::create(['image_path' => 'hero/b.jpg', 'title' => ['ar' => 'ب', 'en' => 'B'], 'sort_order' => 2]);
    HeroSlide::create([
        'image_path' => 'hero/a.jpg',
        'title' => ['ar' => 'أ', 'en' => 'A'],
        'primary_label' => ['ar' => 'تسوّق', 'en' => 'Shop'],
        'primary_url' => '/shop',
        'sort_order' => 1,
    ]);
    HeroSlide::create(['image_path' => 'hero/off.jpg', 'title' => ['ar' => 'x', 'en' => 'Off'], 'is_active' => false]);

    $this->getJson('/api/v1/hero-slides')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.title.en', 'A')
        ->assertJsonPath('data.0.image', url(Storage::disk('public')->url('hero/a.jpg')))
        ->assertJsonPath('data.0.primary.url', '/shop')
        ->assertJsonPath('data.1.primary', null);
});

it('creates a slide from the admin and rejects unsafe button links', function () {
    $this->seed(RoleSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $this->actingAs($admin);

    $base = [
        'image_path' => UploadedFile::fake()->image('hero.jpg', 1600, 700),
        'title' => ['ar' => 'عنوان', 'en' => 'Title'],
        'primary_label' => ['ar' => 'تسوّق', 'en' => 'Shop'],
    ];

    Livewire::test(CreateHeroSlide::class)
        ->fillForm($base + ['primary_url' => 'javascript:alert(1)'])
        ->call('create')
        ->assertHasFormErrors(['primary_url']);

    Livewire::test(CreateHeroSlide::class)
        ->fillForm($base + ['primary_url' => '/shop'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(HeroSlide::first()->primary_url)->toBe('/shop');
});

it('adds the starter slides once, after existing slides', function () {
    HeroSlide::create(['image_path' => 'hero/mine.jpg', 'title' => ['ar' => 'لي', 'en' => 'Mine'], 'sort_order' => 0]);

    $this->seed(HeroSlideSeeder::class);
    $this->seed(HeroSlideSeeder::class);

    expect(HeroSlide::count())->toBe(4)
        ->and(HeroSlide::query()->shown()->first()->title['en'])->toBe('Mine');
    Storage::disk('public')->assertExists('hero/starter-1.svg');
});
