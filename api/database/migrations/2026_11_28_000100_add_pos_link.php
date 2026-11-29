<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Link to the POS (dev-ishtiak): products synced from POS items, POS rental
 * reservations that block dates here, and web orders/rentals pushed to the POS.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('pos_code', 30)->nullable()->unique()->after('sku');
            $table->timestamp('pos_synced_at')->nullable();
        });

        Schema::create('pos_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->index(['product_id', 'starts_on', 'ends_on']);
        });

        foreach (['orders', 'rentals'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('pos_reference', 30)->nullable();
                $table->timestamp('pos_pushed_at')->nullable();
                $table->text('pos_error')->nullable();
            });

            // Orders placed before the link existed are never sent to the POS.
            DB::table($name)->update(['pos_pushed_at' => now(), 'pos_error' => 'Placed before the POS link.']);
        }
    }

    public function down(): void
    {
        foreach (['orders', 'rentals'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn(['pos_reference', 'pos_pushed_at', 'pos_error']);
            });
        }

        Schema::dropIfExists('pos_reservations');

        Schema::table('products', function (Blueprint $table): void {
            $table->dropUnique(['pos_code']);
            $table->dropColumn(['pos_code', 'pos_synced_at']);
        });
    }
};
