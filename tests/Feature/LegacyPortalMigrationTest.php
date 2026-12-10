<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyPortalMigrationTest extends TestCase
{
    public function test_portal_upgrade_preserves_existing_ticket_data_on_rollback_and_retry(): void
    {
        $this->createLegacySchema();

        DB::table('categories')->insert([
            'id' => 42,
            'name' => 'Electrical',
            'slug' => 'electrical',
            'icon' => 'zap',
            'sla_hours' => 2,
        ]);
        DB::table('users')->insert([
            'id' => 21,
            'name' => 'Legacy technician',
            'email' => 'legacy-technician@example.test',
            'password' => 'existing-password-hash',
            'role' => 'technician',
            'is_banned' => true,
        ]);
        DB::table('tickets')->insert(['id' => 77, 'user_id' => 21, 'category_id' => 42]);

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseHas('categories', [
            'id' => 42,
            'slug' => 'electrical',
            'icon' => 'zap',
            'sla_hours' => 2,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => 21,
            'role' => 'technician',
            'password' => 'existing-password-hash',
            'is_banned' => true,
            'is_active' => false,
            'can_view_sensitive' => false,
        ]);
        $this->assertTrue(Schema::hasIndex('users', ['invite_token_hash']));

        DB::table('categories')->where('id', 42)->update(['description' => 'Legacy category in the portal']);
        DB::table('users')->insert([
            'name' => 'Invited reviewer',
            'email' => 'invited-reviewer@example.test',
            'password' => null,
            'role' => 'union_reviewer',
            'title' => 'Portal reviewer',
        ]);

        $this->artisan('migrate:rollback', ['--force' => true])->assertSuccessful();
        $this->assertDatabaseHas('tickets', ['id' => 77, 'user_id' => 21, 'category_id' => 42]);

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertDatabaseHas('categories', ['id' => 42, 'description' => 'Legacy category in the portal']);
        $this->assertDatabaseHas('users', [
            'email' => 'invited-reviewer@example.test',
            'password' => null,
            'title' => 'Portal reviewer',
        ]);
    }

    private function createLegacySchema(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('user');
            $table->boolean('is_banned')->default(false);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->integer('sla_hours')->default(24);
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('category_id')->constrained('categories');
        });

        $this->artisan('migrate:install')->assertSuccessful();
        DB::table('migrations')->insert([
            ['migration' => '0001_01_01_000000_create_users_table', 'batch' => 1],
            ['migration' => '2026_02_16_064232_create_categories_table', 'batch' => 1],
        ]);
    }
}
