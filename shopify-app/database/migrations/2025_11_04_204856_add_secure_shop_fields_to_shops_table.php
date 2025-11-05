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
        Schema::table('shops', function (Blueprint $table) {
            // Add secure shop domain column (separate from name for clarity)
            if (!Schema::hasColumn('shops', 'shop_domain')) {
                $table->string('shop_domain')->nullable()->after('name')->index();
            }
            
            // Add encrypted access token column
            // Using text type to handle encrypted values which can be longer
            if (!Schema::hasColumn('shops', 'access_token')) {
                $table->text('access_token')->nullable()->after('password');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            if (Schema::hasColumn('shops', 'shop_domain')) {
                $table->dropIndex(['shop_domain']);
                $table->dropColumn('shop_domain');
            }
            
            if (Schema::hasColumn('shops', 'access_token')) {
                $table->dropColumn('access_token');
            }
        });
    }
};
