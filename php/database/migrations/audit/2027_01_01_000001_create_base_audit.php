<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_audit', function (Blueprint $table): void {
            $table->id();
            $table->dateTime('happened_at')->index();
            // No foreign keys: an entry stays when the account or the thing it is about is gone.
            $table->string('actor_id', 36)->nullable();
            $table->string('viewing_as', 36)->nullable();
            $table->string('action', 64);
            $table->string('subject_type', 40)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->json('details')->nullable();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_audit');
    }
};
