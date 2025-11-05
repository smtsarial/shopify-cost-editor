<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Osiset\ShopifyApp\Util;

class CreateShopsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        $tableName = Util::getShopsTable();
        
        // If table doesn't exist, create it first
        if (! Schema::hasTable($tableName)) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('password', 100)->nullable();
                $table->string('email')->nullable();
                $table->boolean('shopify_grandfathered')->default(false);
                $table->string('shopify_namespace')->nullable(true)->default(null);
                $table->boolean('shopify_freemium')->default(false);
                $table->integer('plan_id')->unsigned()->nullable();
                $table->rememberToken();
                $table->timestamps();
                $table->softDeletes();
            });
        } else {
            // Table exists, add columns if they don't exist
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'shopify_grandfathered')) {
                    $table->boolean('shopify_grandfathered')->default(false);
                }
                
                if (! Schema::hasColumn($tableName, 'shopify_namespace')) {
                    $table->string('shopify_namespace')->nullable(true)->default(null);
                }
                
                if (! Schema::hasColumn($tableName, 'shopify_freemium')) {
                    $table->boolean('shopify_freemium')->default(false);
                }
                
                if (! Schema::hasColumn($tableName, 'plan_id')) {
                    $table->integer('plan_id')->unsigned()->nullable();
                }

                if (! Schema::hasColumn($tableName, 'deleted_at')) {
                    $table->softDeletes();
                }

                if (! Schema::hasColumn($tableName, 'name')) {
                    $table->string('name')->nullable();
                }

                if (! Schema::hasColumn($tableName, 'email')) {
                    $table->string('email')->nullable();
                }

                if (! Schema::hasColumn($tableName, 'password')) {
                    $table->string('password', 100)->nullable();
                }
            });
        }

        // Add foreign key constraint if table exists and plans table exists
        if (Schema::hasTable($tableName) && Schema::hasTable(Util::getShopifyConfig('table_names.plans', 'plans'))) {
            try {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreign('plan_id')->references('id')->on(Util::getShopifyConfig('table_names.plans', 'plans'));
                });
            } catch (\Exception $e) {
                // Foreign key might already exist, ignore the error
                if (! str_contains($e->getMessage(), 'already exists')) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table(Util::getShopsTable(), function (Blueprint $table) {
            $table->dropForeign(Util::getShopsTable().'_plan_id_foreign');
            $table->dropColumn([
                'name',
                'email',
                'password',
                'shopify_grandfathered',
                'shopify_namespace',
                'shopify_freemium',
                'plan_id',
            ]);

            $table->dropSoftDeletes();
        });
    }
}
