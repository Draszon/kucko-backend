<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->unsignedInteger('sibling_discount_price')->nullable()->after('price_unit')->comment('Testvér kedvezmény összege forintban');
        });

        // Meglévő szöveges értékekből (pl. "3 000 Ft/fő kedvezmény") kinyerjük a számot
        DB::table('pricing_plans')->whereNotNull('sibling_discount')->get(['id', 'sibling_discount'])->each(function ($plan) {
            $digits = preg_replace('/\D/', '', $plan->sibling_discount);
            DB::table('pricing_plans')->where('id', $plan->id)->update([
                'sibling_discount_price' => $digits !== '' ? (int) $digits : null,
            ]);
        });

        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->dropColumn('sibling_discount');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->string('sibling_discount')->nullable()->after('price_unit')->comment('Pl. 3 000 Ft/fő kedvezmény');
        });

        DB::table('pricing_plans')->whereNotNull('sibling_discount_price')->get(['id', 'sibling_discount_price'])->each(function ($plan) {
            $formatted = number_format($plan->sibling_discount_price, 0, ',', ' ');
            DB::table('pricing_plans')->where('id', $plan->id)->update([
                'sibling_discount' => "{$formatted} Ft/fő kedvezmény",
            ]);
        });

        Schema::table('pricing_plans', function (Blueprint $table) {
            $table->dropColumn('sibling_discount_price');
        });
    }
};
