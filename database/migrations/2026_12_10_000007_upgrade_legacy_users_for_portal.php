<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = array_column(Schema::getColumns('users'), null, 'name');

        Schema::table('users', function (Blueprint $table) use ($columns) {
            if (! $columns['password']['nullable']) {
                $table->string('password')->nullable()->change();
            }
            if (! isset($columns['title'])) {
                $table->string('title')->nullable();
            }
            if (! isset($columns['can_view_sensitive'])) {
                $table->boolean('can_view_sensitive')->default(false);
            }
            if (! isset($columns['is_active'])) {
                $table->boolean('is_active')->default(true);
            }
            if (! isset($columns['invite_token_hash'])) {
                $table->string('invite_token_hash')->nullable();
            }
            if (! isset($columns['invite_expires_at'])) {
                $table->timestamp('invite_expires_at')->nullable();
            }
            if (! isset($columns['activated_at'])) {
                $table->timestamp('activated_at')->nullable();
            }
        });

        if (! Schema::hasIndex('users', ['invite_token_hash'])) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('invite_token_hash');
            });
        }

        if (isset($columns['is_banned'])) {
            DB::table('users')
                ->where('is_banned', true)
                ->whereIn('role', ['user', 'technician', 'admin'])
                ->update(['is_active' => false]);
        }
    }

    public function down(): void
    {
        // Retain portal staff fields and nullable passwords so existing invitations survive rollback.
    }
};
