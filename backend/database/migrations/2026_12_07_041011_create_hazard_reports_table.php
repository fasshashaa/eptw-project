<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hazard_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('location');
            $table->string('category'); // Unsafe Condition, Unsafe Act, Near Miss
            $table->string('severity'); // Low, Medium, High, Critical
            $table->text('description');
            $table->string('photo_path')->nullable();
            $table->string('status')->default('open'); // open, in_progress, resolved
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hazard_reports');
    }
};