<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('username')->unique();
                $table->string('password_hash');
                $table->string('full_name');
                $table->string('email');
                $table->string('nip');
                $table->string('phone');
                $table->string('division');
                $table->string('nda_path')->nullable();
                $table->boolean('is_approved')->default(0);
                $table->boolean('is_rejected')->default(0);
                $table->boolean('is_active')->default(1);
                $table->string('pending_password_hash')->nullable();
                $table->string('pending_phone')->nullable();
                $table->string('pending_nda_path')->nullable();
                $table->dateTime('pending_requested_at')->nullable();
                $table->dateTime('approved_at')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->nullable();
            });
        } else {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
        // We don't drop users because it might be existing data
    }
};
