<?php

use App\Filament\Pages\ManageBranding;
use App\Models\Setting;
use App\Models\User;
use App\Support\BrandFonts;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RoleSeeder::class);
});

function brandingAdmin(string $role = 'super_admin'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('lets the super admin upload the store logo', function () {
    $this->actingAs(brandingAdmin());

    Livewire::test(ManageBranding::class)
        ->fillForm(['logo' => UploadedFile::fake()->image('logo.png', 200, 200)])
        ->call('save')
        ->assertHasNoFormErrors();

    $path = Setting::valueOf(ManageBranding::SETTING_KEY);
    expect($path)->toStartWith('branding/');
    Storage::disk('public')->assertExists($path);

    $this->getJson('/api/v1/settings/public')
        ->assertOk()
        ->assertJsonPath('data.store_logo', url(Storage::disk('public')->url($path)));
});

it('refuses an svg logo that can run script', function () {
    $this->actingAs(brandingAdmin());
    $svg = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="1" height="1"/></svg>',
    );

    Livewire::test(ManageBranding::class)
        ->fillForm(['logo' => $svg])
        ->call('save')
        ->assertHasFormErrors(['logo']);

    expect(Setting::valueOf(ManageBranding::SETTING_KEY))->toBeNull();
});

it('saves a preset font and an uploaded font per storefront area', function () {
    $this->actingAs(brandingAdmin());
    $font = UploadedFile::fake()->createWithContent('brand.woff2', 'wOF2fake');

    Livewire::test(ManageBranding::class)
        ->fillForm([
            'fonts.heading.family' => 'Cairo',
            'fonts.price.family' => BrandFonts::CUSTOM,
            'fonts.price.file' => $font,
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = Setting::valueOf(BrandFonts::SETTING_KEY);
    expect($stored['heading'])->toBe(['family' => 'Cairo'])
        ->and($stored['price']['family'])->toBe(BrandFonts::CUSTOM)
        ->and($stored)->not->toHaveKey('body');

    $this->getJson('/api/v1/settings/public')
        ->assertOk()
        ->assertJsonPath('data.store_fonts.heading.family', 'Cairo')
        ->assertJsonPath('data.store_fonts.heading.stylesheet', 'https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap')
        ->assertJsonPath('data.store_fonts.price.family', 'Brand Price')
        ->assertJsonPath('data.store_fonts.price.file', $stored['price']['file'])
        ->assertJsonPath('data.store_fonts.price.format', 'woff2');
});

it('drops fonts that are not presets or allowed font files', function () {
    expect(BrandFonts::forStorefront([
        'body' => ['family' => 'Comic"; } body { color: red'],
        'nav' => ['family' => BrandFonts::CUSTOM, 'file' => 'fonts/evil.svg'],
        'button' => ['family' => 'Tajawal'],
    ]))->toHaveKeys(['button'])->not->toHaveKeys(['body', 'nav']);
});

it('uses the uploaded logos in the admin panel', function () {
    Setting::create(['key' => ManageBranding::SETTING_KEY, 'value' => 'branding/light.png', 'group' => 'general']);
    Setting::create(['key' => ManageBranding::ALT_SETTING_KEY, 'value' => 'branding/dark.png', 'group' => 'general']);
    $this->actingAs(brandingAdmin());

    $this->get('/admin')
        ->assertOk()
        ->assertSee(Storage::disk('public')->url('branding/dark.png'), false)
        ->assertSee(Storage::disk('public')->url('branding/light.png'), false);
});

it('saves the announcement bar lines and allows an empty bar', function () {
    $this->actingAs(brandingAdmin());

    $page = Livewire::test(ManageBranding::class);
    expect(array_values($page->get('data.announcements')))->toBe(ManageBranding::DEFAULT_ANNOUNCEMENTS);

    $page->fillForm(['announcements' => [['ar' => 'عرض خاص', 'en' => 'Special offer']]])
        ->call('save')
        ->assertHasNoFormErrors();

    $this->getJson('/api/v1/settings/public')
        ->assertJsonPath('data.announcements', [['ar' => 'عرض خاص', 'en' => 'Special offer']]);

    Livewire::test(ManageBranding::class)
        ->fillForm(['announcements' => []])
        ->call('save');

    expect(Setting::valueOf(ManageBranding::ANNOUNCEMENTS_KEY))->toBe([]);
});

it('keeps the logo page from other staff', function () {
    $this->actingAs(brandingAdmin('catalog_manager'));

    $this->get('/admin/branding')->assertForbidden();
});
