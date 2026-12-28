<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('cms_import_batches', static function (Blueprint $table): void {
            $table->string('source_type', 16)->default('path')->after('source_path');
            $table->string('source_name', 255)->nullable()->after('source_type');
            $table
                ->foreignId('source_batch_id')
                ->nullable()
                ->after('source_name')
                ->unique()
                ->constrained('cms_import_batches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cms_import_batches', static function (Blueprint $table): void {
            $table->dropForeign(['source_batch_id']);
            $table->dropUnique(['source_batch_id']);
            $table->dropColumn(['source_type', 'source_name', 'source_batch_id']);
        });
    }
};
