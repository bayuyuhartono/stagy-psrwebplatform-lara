<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A plan without a price is a custom plan: it is quoted per event.
     */
    public function up(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('pricing_plans')->whereNull('price')->update(['price' => 0]);

        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('price')->nullable(false)->change();
        });
    }
};
