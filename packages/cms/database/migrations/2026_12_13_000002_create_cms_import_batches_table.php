<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cms_import_batches', static function (Blueprint $table): void {
            $table->id();
            $table->string('mode', 20);
            $table->string('status', 20);
            $table->string('source_path', 500);
            $table->foreignId('user_id')->nullable()->constrained('adminflow_users')->nullOnDelete();
            $table->json('stats')->nullable();
            $table->longText('report')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['mode', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_import_batches');
    }
};
