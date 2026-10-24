<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopping_items', function (Blueprint $table) {
            // Store the looked-up price came from; null when typed by hand.
            $table->string('price_source')->nullable()->after('estimated_price_cents');
            $table->unsignedInteger('target_price_cents')->nullable()->after('price_source');
            // Price that triggered the last alert, so the same drop is not announced every hour.
            $table->unsignedInteger('target_alerted_cents')->nullable()->after('target_price_cents');
            $table->unsignedInteger('paid_price_cents')->nullable()->after('bought_at');
        });
    }

    public function down(): void
    {
        Schema::table('shopping_items', function (Blueprint $table) {
            $table->dropColumn(['price_source', 'target_price_cents', 'target_alerted_cents', 'paid_price_cents']);
        });
    }
};
