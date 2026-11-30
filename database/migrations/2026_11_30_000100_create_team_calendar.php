<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_teams', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });
        Schema::create('work_team_user', function (Blueprint $table) {
            $table->foreignId('work_team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['work_team_id', 'user_id']);
            $table->index('user_id');
        });
        Schema::create('team_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('purpose');
            $table->string('location')->nullable();
            $table->dateTime('starts_at')->index();
            $table->dateTime('ends_at');
            $table->timestamps();
        });
        Schema::create('team_event_user', function (Blueprint $table) {
            $table->foreignId('team_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['team_event_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        foreach (['team_event_user', 'team_events', 'work_team_user', 'work_teams'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
