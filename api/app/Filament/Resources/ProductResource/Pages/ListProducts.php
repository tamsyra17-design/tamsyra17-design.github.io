<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use App\Services\Pos\PosCatalogSync;
use App\Services\Pos\PosClient;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Throwable;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('syncPos')
                ->label(__('admin.pos.sync'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => PosClient::configured())
                ->action(function (PosCatalogSync $sync): void {
                    try {
                        $stats = $sync->run();
                    } catch (Throwable $e) {
                        Notification::make()->danger()->title(__('admin.pos.sync_failed'))->body($e->getMessage())->send();

                        return;
                    }

                    Notification::make()->success()->title(__('admin.pos.synced', $stats))->send();
                }),
            CreateAction::make(),
        ];
    }
}
