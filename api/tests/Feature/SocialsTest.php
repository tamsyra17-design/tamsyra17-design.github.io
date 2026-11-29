<?php

use App\Filament\Pages\ManageSocials;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleSeeder::class);
});

function socialsAdmin(string $role = 'super_admin'): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('saves social links and publishes them to the storefront', function () {
    $this->actingAs(socialsAdmin());

    Livewire::test(ManageSocials::class)
        ->fillForm([
            'social.instagram' => 'https://instagram.com/omanitmsyra',
            'social.facebook' => 'https://facebook.com/tamsirat',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('social_instagram'))->toBe('https://instagram.com/omanitmsyra');
    expect(Setting::valueOf('social_facebook'))->toBe('https://facebook.com/tamsirat');

    $this->getJson('/api/v1/settings/public')
        ->assertOk()
        ->assertJsonPath('data.social_instagram', 'https://instagram.com/omanitmsyra')
        ->assertJsonPath('data.social_facebook', 'https://facebook.com/tamsirat');
});

it('rejects a value that is not a URL', function () {
    $this->actingAs(socialsAdmin());

    Livewire::test(ManageSocials::class)
        ->fillForm(['social.instagram' => 'not a url'])
        ->call('save')
        ->assertHasFormErrors(['social.instagram']);
});

it('clears a link when the field is emptied', function () {
    Setting::query()->updateOrCreate(['key' => 'social_x'], ['group' => 'social', 'value' => 'https://x.com/old']);
    $this->actingAs(socialsAdmin());

    Livewire::test(ManageSocials::class)
        ->fillForm(['social.x' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::valueOf('social_x'))->toBeNull();
});

it('keeps the page away from non-super-admins', function () {
    expect(ManageSocials::canAccess())->toBeFalse();

    $this->actingAs(socialsAdmin('catalog_manager'));
    expect(ManageSocials::canAccess())->toBeFalse();

    $this->actingAs(socialsAdmin());
    expect(ManageSocials::canAccess())->toBeTrue();
});
