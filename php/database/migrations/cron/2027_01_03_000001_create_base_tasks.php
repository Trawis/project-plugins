<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_tasks', function (Blueprint $table): void {
            $table->string('name', 40)->primary();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->dateTime('succeeded_at')->nullable();
            $table->string('failure', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_tasks');
    }
};
