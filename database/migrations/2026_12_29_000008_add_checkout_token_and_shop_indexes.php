<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Identifies one checkout form, so that a double click shows the same order again.
        Schema::table('orders', fn (Blueprint $table) => $table->uuid('checkout_token')->nullable()->index());

        // The shop sorts by newest and by price, and filters by price.
        Schema::table('products', function (Blueprint $table) {
            $table->index('price');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['price']);
            $table->dropIndex(['created_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['checkout_token']);
            $table->dropColumn('checkout_token');
        });
    }
};
