<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class VariantsRelationManager extends RelationManager
{
    protected static string $relationship = 'variants';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.relations.variants');
    }

    private function ownerUsesSharedStock(): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Product && $owner->usesSharedStock();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('sku')
                    ->label(__('admin.fields.sku'))
                    ->required()
                    ->maxLength(64)
                    ->unique(ignoreRecord: true),
                Toggle::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->default(true)
                    ->inline(false),
                Fieldset::make(__('admin.fields.name'))
                    ->schema([
                        TextInput::make('name.ar')
                            ->label(__('admin.fields.arabic'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('name.en')
                            ->label(__('admin.fields.english'))
                            ->required()
                            ->maxLength(255),
                    ])
                    ->columnSpanFull(),
                TextInput::make('price_baisa')
                    ->label(__('admin.fields.price_baisa'))
                    ->helperText(__('admin.fields.variant_price_help'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(4294967295),
                // POS products: one shared count for all variants, kept by
                // the POS sync, so there is no per-variant stock to type.
                Callout::make(__('admin.pos.shared_stock'))
                    ->description(fn (): string => __('admin.pos.shared_stock_help', [
                        'count' => (int) $this->getOwnerRecord()->shared_stock,
                    ]))
                    ->info()
                    ->visible(fn (): bool => $this->ownerUsesSharedStock())
                    ->columnSpanFull(),
                TextInput::make('sale_stock')
                    ->label(__('admin.fields.sale_stock'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(4294967295)
                    ->default(0)
                    ->required()
                    ->hidden(fn (): bool => $this->ownerUsesSharedStock()),
                // Shown as the option's small picture on the product page;
                // choosing the option puts it in the big gallery image.
                FileUpload::make('image_path')
                    ->label(__('admin.fields.variant_image'))
                    ->helperText(__('admin.fields.variant_image_help'))
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(4096)
                    ->disk('public')
                    ->visibility('public')
                    ->directory(fn (): string => 'products/'.$this->getOwnerRecord()->getKey().'/variants')
                    ->columnSpanFull(),
                KeyValue::make('attributes')
                    ->label(__('admin.fields.attributes'))
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('sku')
            ->columns([
                ImageColumn::make('image_path')
                    ->label(__('admin.fields.variant_image'))
                    ->disk('public')
                    ->square()
                    ->size(40),
                TextColumn::make('sku')
                    ->label(__('admin.fields.sku'))
                    ->searchable(),
                TextColumn::make('name.ar')
                    ->label(__('admin.fields.name_ar')),
                TextColumn::make('name.en')
                    ->label(__('admin.fields.name_en')),
                TextColumn::make('price_baisa')
                    ->label(__('admin.fields.price'))
                    ->formatStateUsing(fn (?int $state): string => $state === null
                        ? '—'
                        : number_format($state / 1000, 3).' OMR'),
                TextColumn::make('sale_stock')
                    ->label(fn (): string => $this->ownerUsesSharedStock()
                        ? __('admin.pos.shared_stock')
                        : __('admin.fields.sale_stock'))
                    ->state(fn ($record): int => $this->ownerUsesSharedStock()
                        ? (int) $this->getOwnerRecord()->shared_stock
                        : (int) $record->sale_stock)
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('admin.fields.is_active'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
