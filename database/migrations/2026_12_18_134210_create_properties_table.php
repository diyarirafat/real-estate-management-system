<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->restrictOnDelete();
            $table->string('title', 255);
            $table->enum('type', ['house', 'apartment', 'land']);
            $table->enum('purpose', ['sale', 'rent']);
            $table->string('address', 255);
            $table->decimal('area', 10, 2);
            $table->decimal('price', 15, 2);
            $table->enum('status', ['available', 'sold', 'rented']);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
