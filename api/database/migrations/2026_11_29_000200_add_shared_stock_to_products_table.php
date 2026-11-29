<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One stock count shared by every variant of a product.
 *
 * Products synced from the POS have a single stock number there (the POS has
 * no variants), so on the website all their variants sell from that one pool.
 * Null means the product uses per-variant stock (variants.sale_stock).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('shared_stock')->nullable()->after('price_baisa');
        });

        // Existing POS products: start the pool from what their Standard
        // variant holds now; the next POS sync replaces it with the live count.
        DB::table('products')
            ->whereNotNull('pos_code')
            ->update([
                'shared_stock' => DB::raw('(SELECT COALESCE(MAX(v.sale_stock), 0) FROM product_variants v WHERE v.product_id = products.id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('shared_stock');
        });
    }
};
