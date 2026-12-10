<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            $columns = Schema::getColumnListing('categories');

            Schema::table('categories', function (Blueprint $table) use ($columns) {
                if (! in_array('description', $columns, true)) {
                    $table->string('description')->nullable();
                }
                if (! in_array('default_sensitive', $columns, true)) {
                    $table->boolean('default_sensitive')->default(false);
                }
                if (! in_array('sort_order', $columns, true)) {
                    $table->unsignedInteger('sort_order')->default(0);
                }
                if (! in_array('is_active', $columns, true)) {
                    $table->boolean('is_active')->default(true);
                }
            });

            return;
        }

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->string('icon')->default('inbox');
            $table->boolean('default_sensitive')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // The original ticket system still owns its category table and references its rows.
        if (! Schema::hasColumn('categories', 'sla_hours')) {
            Schema::dropIfExists('categories');
        }
    }
};
