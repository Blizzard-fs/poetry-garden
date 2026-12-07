<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        foreach (['bundles', 'chapters', 'poems'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->string('source_key')->nullable()->unique();
                $table->string('title');
                $table->string('slug')->unique();
                $table->unsignedInteger('position')->default(1);
                $table->timestamp('published_at')->nullable()->index();
                if ($name === 'bundles') {
                    $table->text('foreword')->nullable();
                    $table->text('afterword')->nullable();
                    $table->string('cover_path')->nullable();
                }
                if ($name === 'chapters') {
                    $table->foreignId('bundle_id')->constrained()->restrictOnDelete();
                }
                if ($name === 'poems') {
                    $table->foreignId('chapter_id')->constrained()->restrictOnDelete();
                    $table->string('verse')->nullable();
                    $table->longText('body');
                    $table->string('image_path')->nullable();
                }
                $table->timestamps();
            });
        }

        Schema::create('site_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }
};
