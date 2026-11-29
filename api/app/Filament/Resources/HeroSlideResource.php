<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HeroSlideResource\Pages\CreateHeroSlide;
use App\Filament\Resources\HeroSlideResource\Pages\EditHeroSlide;
use App\Filament\Resources\HeroSlideResource\Pages\ListHeroSlides;
use App\Models\HeroSlide;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class HeroSlideResource extends Resource
{
    protected static ?string $model = HeroSlide::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 1;

    /** Internal path ("/shop") or an http(s) address; never javascript: or similar. */
    private const URL_RULE = 'regex:/^(\/(?!\/)[^\s]*|https?:\/\/[^\s]+)$/';

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.hero_slides.label');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.hero_slides.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.hero_slides.label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.hero.background'))
                    ->schema([
                        FileUpload::make('image_path')
                            ->label(__('admin.hero.image'))
                            ->helperText(__('admin.hero.image_help'))
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
                            ->maxSize(4096)
                            ->disk('public')
                            ->visibility('public')
                            ->directory('hero')
                            ->required(),
                    ]),
                Section::make(__('admin.hero.text'))
                    ->schema([
                        self::pair('badge', __('admin.hero.badge'), false),
                        self::pair('title', __('admin.hero.title'), true),
                        self::pair('subtitle', __('admin.hero.subtitle'), false),
                    ]),
                Section::make(__('admin.hero.buttons'))
                    ->description(__('admin.hero.buttons_help'))
                    ->columns(2)
                    ->schema([
                        self::pair('primary_label', __('admin.hero.primary_label'), false),
                        TextInput::make('primary_url')
                            ->label(__('admin.hero.primary_url'))
                            ->placeholder('/shop')
                            ->maxLength(255)
                            ->rule(self::URL_RULE),
                        self::pair('secondary_label', __('admin.hero.secondary_label'), false),
                        TextInput::make('secondary_url')
                            ->label(__('admin.hero.secondary_url'))
                            ->placeholder('/rental')
                            ->maxLength(255)
                            ->rule(self::URL_RULE),
                    ]),
                Section::make()
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                        TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->integer()->minValue(0)->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image_path')->label(__('admin.hero.image'))->disk('public')->height(56),
                TextColumn::make('title.ar')->label(__('admin.hero.title'))->description(fn (HeroSlide $record) => $record->title['en'] ?? null),
                ToggleColumn::make('is_active')->label(__('admin.fields.is_active')),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHeroSlides::route('/'),
            'create' => CreateHeroSlide::route('/create'),
            'edit' => EditHeroSlide::route('/{record}/edit'),
        ];
    }

    private static function pair(string $name, string $label, bool $required): Fieldset
    {
        return Fieldset::make($label)
            ->columnSpanFull()
            ->schema([
                TextInput::make("{$name}.ar")->label(__('admin.fields.arabic'))->maxLength(160)->required($required),
                TextInput::make("{$name}.en")->label(__('admin.fields.english'))->maxLength(160)->required($required),
            ]);
    }
}
