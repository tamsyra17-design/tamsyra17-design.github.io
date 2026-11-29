<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Social media profile links shown as icons in the storefront footer. Each is
 * a full profile URL; an empty field hides that icon. Stored as settings in
 * the "social" group, so they are published by GET /api/v1/settings/public.
 */
class ManageSocials extends Page
{
    /**
     * Platform key => placeholder URL. The key is the setting name
     * (social_<platform>) and matches the storefront icon map.
     *
     * @var array<string, string>
     */
    public const PLATFORMS = [
        'facebook' => 'https://facebook.com/your-page',
        'instagram' => 'https://instagram.com/your-handle',
        'x' => 'https://x.com/your-handle',
        'tiktok' => 'https://tiktok.com/@your-handle',
        'youtube' => 'https://youtube.com/@your-channel',
        'snapchat' => 'https://snapchat.com/add/your-handle',
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected static ?string $slug = 'socials';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Roles::SUPER_ADMIN) ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.socials.label');
    }

    public function getTitle(): string
    {
        return __('admin.socials.label');
    }

    public function mount(): void
    {
        $this->form->fill([
            'social' => collect(array_keys(self::PLATFORMS))
                ->mapWithKeys(fn (string $key): array => [$key => Setting::valueOf('social_'.$key)])
                ->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.socials.label'))
                    ->description(__('admin.socials.help'))
                    ->columns(2)
                    ->schema(array_map(
                        fn (string $key): TextInput => TextInput::make("social.{$key}")
                            ->label(__("admin.socials.platforms.{$key}"))
                            ->url()
                            ->maxLength(255)
                            ->placeholder(self::PLATFORMS[$key])
                            ->prefixIcon(Heroicon::OutlinedLink),
                        array_keys(self::PLATFORMS),
                    )),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.socials.save'))->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        foreach (array_keys(self::PLATFORMS) as $key) {
            $url = trim((string) ($state['social'][$key] ?? ''));

            Setting::query()->updateOrCreate(
                ['key' => 'social_'.$key],
                ['group' => 'social', 'value' => $url !== '' ? $url : null],
            );
        }

        Notification::make()->success()->title(__('admin.socials.saved'))->send();
    }
}
