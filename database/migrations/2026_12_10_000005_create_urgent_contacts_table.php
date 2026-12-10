<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('urgent_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('office');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('location')->nullable();
            $table->string('hours')->nullable();
            $table->text('description')->nullable();
            $table->string('pathway_type')->default('urgent')->index(); // urgent | independent_union_complaint
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('urgent_contacts');
    }
};
