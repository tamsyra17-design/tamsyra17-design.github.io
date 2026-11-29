<?php

namespace App\Filament\Resources\ProductResource\Schemas;

use App\Models\Product;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        // Name, price and rentability of a POS-synced product are owned by the POS.
        $fromPos = fn (?Product $record): bool => filled($record?->pos_code);

        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.sections.basic'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('sku')
                            ->label(__('admin.fields.sku'))
                            ->required()
                            ->maxLength(64)
                            ->unique(ignoreRecord: true),
                        TextInput::make('slug')
                            ->label(__('admin.fields.slug'))
                            ->required()
                            ->maxLength(255)
                            ->alphaDash()
                            ->unique(ignoreRecord: true),
                        Select::make('category_id')
                            ->label(__('admin.fields.category'))
                            ->relationship('category', 'slug')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Fieldset::make(__('admin.fields.name'))
                            ->schema([
                                TextInput::make('name.ar')
                                    ->label(__('admin.fields.arabic'))
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled($fromPos)
                                    ->helperText(fn (?Product $record) => $fromPos($record) ? __('admin.pos.managed') : null),
                                TextInput::make('name.en')
                                    ->label(__('admin.fields.english'))
                                    ->required()
                                    ->maxLength(255)
                                    ->disabled($fromPos),
                            ])
                            ->columnSpanFull(),
                        Fieldset::make(__('admin.fields.short_description'))
                            ->schema([
                                Textarea::make('short_description.ar')
                                    ->label(__('admin.fields.arabic'))
                                    ->rows(2)
                                    ->maxLength(500),
                                Textarea::make('short_description.en')
                                    ->label(__('admin.fields.english'))
                                    ->rows(2)
                                    ->maxLength(500),
                            ])
                            ->columnSpanFull(),
                        Fieldset::make(__('admin.fields.description'))
                            ->schema([
                                Textarea::make('description.ar')
                                    ->label(__('admin.fields.arabic'))
                                    ->rows(5),
                                Textarea::make('description.en')
                                    ->label(__('admin.fields.english'))
                                    ->rows(5),
                            ])
                            ->columnSpanFull(),
                    ]),
                Section::make(__('admin.sections.pricing'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('price_baisa')
                            ->label(__('admin.fields.price_baisa'))
                            ->helperText(fn (?Product $record) => $fromPos($record) ? __('admin.pos.managed') : __('admin.fields.price_help'))
                            ->disabled($fromPos)
                            ->integer()
                            ->minValue(0)
                            ->maxValue(4294967295),
                        TextInput::make('weight_grams')
                            ->label(__('admin.fields.weight_grams'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(4294967295),
                    ]),
                Section::make(__('admin.sections.flags'))
                    ->columns(3)
                    ->schema([
                        Toggle::make('is_active')
                            ->label(__('admin.fields.is_active'))
                            ->default(true),
                        Toggle::make('is_rentable')
                            ->disabled($fromPos)
                            ->label(__('admin.fields.is_rentable'))
                            ->default(false),
                        Toggle::make('is_featured')
                            ->label(__('admin.fields.is_featured'))
                            ->default(false),
                    ]),
                Section::make(__('admin.sections.model_3d'))
                    ->description(__('admin.fields.model_3d_help'))
                    ->columns(2)
                    ->collapsible()
                    ->schema([
                        // .glb is often reported as application/octet-stream by the
                        // browser and by finfo, so accept both; the extension map
                        // keeps the picker filtered to GLB files.
                        FileUpload::make('model_3d_url')
                            ->label(__('admin.fields.model_3d_url'))
                            ->disk('public')
                            ->directory('models')
                            ->acceptedFileTypes(['model/gltf-binary', 'application/octet-stream'])
                            ->mimeTypeMap(['glb' => 'model/gltf-binary'])
                            ->maxSize(1536),
                        FileUpload::make('model_3d_poster')
                            ->label(__('admin.fields.model_3d_poster'))
                            ->disk('public')
                            ->directory('models')
                            ->image()
                            ->maxSize(512),
                    ]),
            ]);
    }
}
