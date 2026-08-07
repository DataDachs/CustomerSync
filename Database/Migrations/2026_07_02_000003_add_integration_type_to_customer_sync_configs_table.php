<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIntegrationTypeToCustomerSyncConfigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('customer_sync_configs') && !Schema::hasColumn('customer_sync_configs', 'integration_type')) {
            Schema::table('customer_sync_configs', function (Blueprint $table) {
                $table->string('integration_type', 50)->default('whmcs')->after('name');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('customer_sync_configs') && Schema::hasColumn('customer_sync_configs', 'integration_type')) {
            Schema::table('customer_sync_configs', function (Blueprint $table) {
                $table->dropColumn('integration_type');
            });
        }
    }
}
