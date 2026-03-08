<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('flight_id');
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index(['flight_id', 'order'], 'legs_flight_id_order_index');
            $table->foreign('flight_id')
                ->references('id')
                ->on('flights')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legs');
    }
};
