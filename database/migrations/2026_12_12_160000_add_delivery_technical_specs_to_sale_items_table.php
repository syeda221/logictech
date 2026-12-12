<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (!Schema::hasColumn('sale_items', 'delivery_technical_specs')) {
                $table->text('delivery_technical_specs')->nullable()->after('technical_specs');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'delivery_technical_specs')) {
                $table->dropColumn('delivery_technical_specs');
            }
        });
    }
};
