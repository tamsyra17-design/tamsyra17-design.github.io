<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Rules\SafeSvg;
use App\Support\BrandFonts;
use App\Support\Roles;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

/**
 * Store logo (storefront header/footer, favicon, admin brand) and the font
 * used for each part of the storefront.
 */
class ManageBranding extends Page
{
    public const SETTING_KEY = 'store_logo';

    /** Optional logo for light backgrounds (admin light mode). */
    public const ALT_SETTING_KEY = 'store_logo_alt';

    /** Lines of the scrolling bar above the storefront header: list of {ar, en}. */
    public const ANNOUNCEMENTS_KEY = 'announcements';

    public const DEFAULT_ANNOUNCEMENTS = [
        ['ar' => 'منتجات عمانية أصيلة منذ 1986', 'en' => 'Authentic Omani products since 1986'],
        ['ar' => 'تواصل معنا عبر واتساب على مدار الساعة', 'en' => 'Chat with us on WhatsApp around the clock'],
        ['ar' => 'جودة مضمونة أو استرداد المبلغ', 'en' => 'Guaranteed quality or your money back'],
        ['ar' => 'توصيل لجميع مناطق السلطنة', 'en' => 'Delivery to every region of the Sultanate'],
        ['ar' => 'بيع وتأجير القطع للمناسبات', 'en' => 'Buy or rent pieces for your occasions'],
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $slug = 'branding';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole(Roles::SUPER_ADMIN) ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.branding.label');
    }

    public function getTitle(): string
    {
        return __('admin.branding.label');
    }

    public function mount(): void
    {
        $fonts = Setting::valueOf(BrandFonts::SETTING_KEY);

        $this->form->fill([
            'logo' => Setting::valueOf(self::SETTING_KEY),
            'logo_alt' => Setting::valueOf(self::ALT_SETTING_KEY),
            'announcements' => Setting::valueOf(self::ANNOUNCEMENTS_KEY) ?? self::DEFAULT_ANNOUNCEMENTS,
            'fonts' => collect(BrandFonts::SLOTS)
                ->mapWithKeys(fn (string $slot): array => [$slot => [
                    'family' => $fonts[$slot]['family'] ?? null,
                    'file' => $fonts[$slot]['file'] ?? null,
                ]])
                ->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('admin.branding.logo_section'))
                    ->columns(2)
                    ->schema([
                        $this->logoUpload('logo')
                            ->label(__('admin.branding.logo'))
                            ->helperText(__('admin.branding.logo_help')),
                        $this->logoUpload('logo_alt')
                            ->label(__('admin.branding.logo_alt'))
                            ->helperText(__('admin.branding.logo_alt_help')),
                    ]),
                Section::make(__('admin.branding.announcements_section'))
                    ->description(__('admin.branding.announcements_help'))
                    ->schema([
                        Repeater::make('announcements')
                            ->hiddenLabel()
                            ->schema([
                                TextInput::make('ar')->label(__('admin.branding.text_ar'))->required()->maxLength(120),
                                TextInput::make('en')->label(__('admin.branding.text_en'))->required()->maxLength(120),
                            ])
                            ->columns(2)
                            ->reorderable()
                            ->defaultItems(0)
                            ->addActionLabel(__('admin.branding.add_announcement')),
                    ]),
                Section::make(__('admin.branding.fonts_section'))
                    ->description(__('admin.branding.fonts_help'))
                    ->schema(array_map(fn (string $slot) => $this->fontFields($slot), BrandFonts::SLOTS)),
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
                        Action::make('save')->label(__('admin.branding.save'))->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();

        $this->store(self::SETTING_KEY, $state['logo'] ?? null);
        $this->store(self::ALT_SETTING_KEY, $state['logo_alt'] ?? null);
        // An empty list is kept (not null) so the bar can be switched off; a form
        // without the field (e.g. opened before it existed) leaves the lines alone.
        if (array_key_exists('announcements', $state)) {
            Setting::query()->updateOrCreate(
                ['key' => self::ANNOUNCEMENTS_KEY],
                ['group' => 'general', 'value' => array_values(array_map(
                    fn (array $line): array => ['ar' => $line['ar'], 'en' => $line['en']],
                    $state['announcements'] ?? [],
                ))],
            );
        }

        $fonts = [];
        foreach (BrandFonts::SLOTS as $slot) {
            $family = $state['fonts'][$slot]['family'] ?? null;
            $file = $state['fonts'][$slot]['file'] ?? null;

            if ($family === BrandFonts::CUSTOM && $file) {
                $fonts[$slot] = ['family' => BrandFonts::CUSTOM, 'file' => $file];
            } elseif ($family && $family !== BrandFonts::CUSTOM) {
                $fonts[$slot] = ['family' => $family];
            }
        }
        $this->store(BrandFonts::SETTING_KEY, $fonts ?: null);

        Notification::make()->success()->title(__('admin.branding.saved'))->send();
    }

    /** Public URL of an uploaded logo setting, or null when none is set. */
    public static function logoUrl(string $key): ?string
    {
        $path = Setting::valueOf($key);

        return is_string($path) && $path !== '' ? Storage::disk('public')->url($path) : null;
    }

    private function store(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['group' => 'general', 'value' => $value ?: null]);
    }

    private function logoUpload(string $name): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp'])
            ->maxSize(1024)
            ->disk('public')
            ->visibility('public')
            ->directory('branding')
            ->rule(new SafeSvg);
    }

    private function fontFields(string $slot): Grid
    {
        return Grid::make(2)->schema([
            Select::make("fonts.{$slot}.family")
                ->label(__("admin.branding.slots.{$slot}"))
                ->options(BrandFonts::options())
                ->placeholder(__('admin.branding.default_font'))
                ->live(),
            FileUpload::make("fonts.{$slot}.file")
                ->label(__('admin.branding.font_file'))
                ->helperText(__('admin.branding.font_file_help'))
                ->disk('public')
                ->visibility('public')
                ->directory('fonts')
                ->maxSize(4096)
                ->rules(['extensions:'.implode(',', BrandFonts::FILE_EXTENSIONS)])
                ->visible(fn (Get $get): bool => $get("fonts.{$slot}.family") === BrandFonts::CUSTOM)
                ->required(fn (Get $get): bool => $get("fonts.{$slot}.family") === BrandFonts::CUSTOM),
        ]);
    }
}
