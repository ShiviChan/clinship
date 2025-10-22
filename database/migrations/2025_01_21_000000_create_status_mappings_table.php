<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateStatusMappingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('status_mappings', function (Blueprint $table) {
            $table->increments('id');
            $table->string('partner_name', 100)->comment('Delivery partner name (e.g., Amazon, Shipway, etc.)');
            $table->string('partner_status', 100)->comment('Status code from partner API (e.g., PICKED_UP, DELIVERED)');
            $table->string('internal_status', 100)->comment('Our internal status mapping (e.g., Picked Up, Delivered)');
            $table->text('description')->nullable()->comment('Detailed description/remarks for this status');
            $table->timestamps();
            
            // Create composite unique index for partner_name + partner_status
            $table->unique(['partner_name', 'partner_status'], 'partner_status_unique');
            
            // Create indexes for faster lookups
            $table->index('partner_name');
            $table->index('internal_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('status_mappings');
    }
}