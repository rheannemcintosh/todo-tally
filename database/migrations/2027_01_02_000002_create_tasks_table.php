<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_list_id')->index()->constrained()->cascadeOnDelete();
            // Not a foreign key, as SQL Server refuses a second way for deleting
            // a user to reach this table. TaskTemplate clears it when deleted.
            $table->foreignId('task_template_id')->nullable()->index();
            // Copied from the template, so they match its columns.
            $table->string('name', 100)->collation('Latin1_General_100_CI_AS_SC');
            $table->string('description', 255)->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
