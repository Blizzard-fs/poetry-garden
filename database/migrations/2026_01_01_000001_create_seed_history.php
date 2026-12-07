<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seed_history', function (Blueprint $table) {
            $table->string('edition')->primary();
            $table->timestamp('imported_at');
        });
    }
};
