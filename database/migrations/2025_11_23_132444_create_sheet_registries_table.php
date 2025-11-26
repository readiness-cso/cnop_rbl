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
        Schema::create('sheet_registry', function (Blueprint $table) {
            $table->id();
            $table->string('sheet_name')->unique();
            $table->string('table_name');
            $table->string('display_name');
            $table->longText('headers_json');
            $table->longText('columns_json');
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('column_count')->default(0);
            $table->timestamp('last_imported_at')->useCurrent();
            // No timestamps() because existing table doesn't have updated_at
            // But we can add it if we want. For now, match existing.
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sheet_registry');
    }
};
