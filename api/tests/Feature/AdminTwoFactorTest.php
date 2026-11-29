<?php

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

/** Reboots the app with two-factor sign-in required, as in production. */
function requireAdminTwoFactor(): void
{
    putenv('ADMIN_MFA_REQUIRED=true');
    $_ENV['ADMIN_MFA_REQUIRED'] = $_SERVER['ADMIN_MFA_REQUIRED'] = 'true';
    test()->refreshApplication();
    // The fresh app has a new, empty in-memory database.
    test()->artisan('migrate');
    test()->seed(RoleSeeder::class);
}

afterEach(function () {
    putenv('ADMIN_MFA_REQUIRED=false');
    $_ENV['ADMIN_MFA_REQUIRED'] = $_SERVER['ADMIN_MFA_REQUIRED'] = 'false';
});

it('requires two-factor sign-in on the admin panel in production', function () {
    requireAdminTwoFactor();

    expect(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired())->toBeTrue();
});

it('sends an admin without an authenticator to the setup screen', function () {
    requireAdminTwoFactor();
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $this->actingAs($admin)->get('/admin')
        ->assertRedirect(Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('shows the setup screen with a scannable QR code', function () {
    requireAdminTwoFactor();
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');

    $url = Filament::getPanel('admin')->getSetUpRequiredMultiFactorAuthenticationUrl();
    $this->actingAs($admin)->get($url)->assertOk();

    $provider = Filament::getPanel('admin')->getMultiFactorAuthenticationProviders()['app'];
    Filament::auth()->login($admin);

    expect($provider->generateQrCodeDataUri($provider->generateSecret()))->toStartWith('data:image/');
});

it('lets an admin with an authenticator into the panel', function () {
    requireAdminTwoFactor();
    $admin = User::factory()->create();
    $admin->assignRole('super_admin');
    $admin->saveAppAuthenticationSecret((new Google2FA)->generateSecretKey());

    $this->actingAs($admin)->get('/admin')->assertOk();
});

it('stores the authenticator secret and recovery codes encrypted', function () {
    $admin = User::factory()->create();
    $secret = (new Google2FA)->generateSecretKey();
    $admin->saveAppAuthenticationSecret($secret);
    $admin->saveAppAuthenticationRecoveryCodes(['code-one', 'code-two']);

    $raw = DB::table('users')->where('id', $admin->id)->first();

    expect($raw->app_authentication_secret)->not->toContain($secret);
    expect($raw->app_authentication_recovery_codes)->not->toContain('code-one');
    expect($admin->fresh()->getAppAuthenticationSecret())->toBe($secret);
    expect($admin->fresh()->toArray())->not->toHaveKeys(['app_authentication_secret', 'app_authentication_recovery_codes']);
});
