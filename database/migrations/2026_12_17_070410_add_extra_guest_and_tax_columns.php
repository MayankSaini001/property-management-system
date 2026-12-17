<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rate_plan_prices', function (Blueprint $table) {
            $table->unsignedTinyInteger('included_adults')->default(2)->after('weekend_price');
            $table->decimal('extra_adult_price', 12, 2)->default(0)->after('included_adults');
            $table->decimal('extra_child_price', 12, 2)->default(0)->after('extra_adult_price');
        });

        Schema::table('reservation_nights', function (Blueprint $table) {
            $table->decimal('extra_amount', 12, 2)->default(0)->after('price');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('extra_amount');
            $table->string('tax_label', 120)->nullable()->after('tax_amount');
        });

        Schema::table('reservations', function (Blueprint $table) {
            $table->decimal('subtotal_amount', 12, 2)->default(0)->after('currency');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('subtotal_amount');
        });

        // Bookings made before taxes have no tax: their subtotal is the total.
        DB::table('reservations')->update(['subtotal_amount' => DB::raw('total_amount')]);
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['subtotal_amount', 'tax_amount']);
        });

        Schema::table('reservation_nights', function (Blueprint $table) {
            $table->dropColumn(['extra_amount', 'tax_amount', 'tax_label']);
        });

        Schema::table('rate_plan_prices', function (Blueprint $table) {
            $table->dropColumn(['included_adults', 'extra_adult_price', 'extra_child_price']);
        });
    }
};