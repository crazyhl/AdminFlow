<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('adminflow_settings', static function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('icp_number', 64)->nullable();
        });

        DB::table('adminflow_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('adminflow_settings');
    }
};
