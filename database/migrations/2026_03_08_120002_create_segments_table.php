<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('segments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('leg_id');
            $table->string('origin', 3);
            $table->string('destination', 3);
            $table->dateTime('departure');
            $table->dateTime('arrival');
            $table->string('cabin_class', 10);
            $table->string('airline', 10);
            $table->string('flight_number', 20);
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index(['leg_id', 'order'], 'segments_leg_id_order_index');
            $table->index('origin', 'segments_origin_index');
            $table->index('departure', 'segments_departure_index');

            $table->foreign('leg_id')
                ->references('id')
                ->on('legs')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('segments');
    }
};
