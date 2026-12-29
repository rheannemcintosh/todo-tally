<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The default collation ignores emoji, so "Plants 🌱" would count as
            // the same name as "Plants". This one counts them, and still ignores case.
            $table->string('name', 100)->collation('Latin1_General_100_CI_AS_SC');
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_templates');
    }
};
