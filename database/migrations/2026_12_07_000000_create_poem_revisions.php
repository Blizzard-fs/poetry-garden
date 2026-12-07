<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poem_revisions', function (Blueprint $table) {
            $table->foreignId('poem_id')->primary()->constrained()->cascadeOnDelete();
            $table->uuid('version');
            $table->json('changes');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('poem_revisions');
    }
};
