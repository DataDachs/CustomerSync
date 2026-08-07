<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateCustomerSyncConfigsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('customer_sync_configs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 255);
            $table->string('integration_type', 50)->default('whmcs');
            $table->boolean('is_active')->default(false);
            $table->text('allowed_domains')->nullable();
            $table->string('secret_key', 255)->nullable();
            $table->boolean('overwrite_existing')->default(true);
            $table->text('field_mapping')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('customer_sync_configs');
    }
}
