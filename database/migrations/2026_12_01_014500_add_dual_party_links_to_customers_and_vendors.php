<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (!Schema::hasColumn('customers', 'is_both')) {
                $table->boolean('is_both')->default(false)->after('customer_type');
            }
            if (!Schema::hasColumn('customers', 'linked_vendor_id')) {
                $table->unsignedBigInteger('linked_vendor_id')->nullable()->index()->after('is_both');
                $table->foreign('linked_vendor_id')->references('id')->on('vendors')->nullOnDelete();
            }
        });

        Schema::table('vendors', function (Blueprint $table) {
            if (!Schema::hasColumn('vendors', 'is_both')) {
                $table->boolean('is_both')->default(false)->after('type');
            }
            if (!Schema::hasColumn('vendors', 'linked_customer_id')) {
                $table->unsignedBigInteger('linked_customer_id')->nullable()->index()->after('is_both');
                $table->foreign('linked_customer_id')->references('id')->on('customers')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'linked_vendor_id')) {
                $table->dropForeign(['linked_vendor_id']);
                $table->dropColumn('linked_vendor_id');
            }
            if (Schema::hasColumn('customers', 'is_both')) {
                $table->dropColumn('is_both');
            }
        });

        Schema::table('vendors', function (Blueprint $table) {
            if (Schema::hasColumn('vendors', 'linked_customer_id')) {
                $table->dropForeign(['linked_customer_id']);
                $table->dropColumn('linked_customer_id');
            }
            if (Schema::hasColumn('vendors', 'is_both')) {
                $table->dropColumn('is_both');
            }
        });
    }
};
