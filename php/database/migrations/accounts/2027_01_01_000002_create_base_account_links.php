<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('base_account_links', function (Blueprint $table): void {
            $table->id();
            $table->string('account_id', 36);
            $table->string('purpose', 16);
            $table->char('token_hash', 64)->unique();
            // The e-mail address and password that the link belongs to; a change of either ends it.
            $table->char('stamp', 64);
            $table->dateTime('expires_at')->index();
            $table->dateTime('created_at');
            $table->unique(['account_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('base_account_links');
    }
};
