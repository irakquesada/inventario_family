<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->unsignedSmallInteger('servings');
            $table->unsignedSmallInteger('minutes');
            $table->mediumText('ingredients');
            $table->mediumText('instructions');
            $table->boolean('shared')->default(false)->index();
            $table->timestamps();
        });
        Schema::create('recipe_collaborators', function (Blueprint $table) {
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['recipe_id', 'user_id']);
        });
        Schema::create('profile_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->mediumText('body');
            $table->timestamps();
        });
        Schema::create('profile_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profile_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->mediumText('body');
            $table->timestamps();
        });
        Schema::create('profile_reactions', function (Blueprint $table) {
            $table->foreignId('profile_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('liked');
            $table->primary(['profile_post_id', 'user_id']);
        });
    }

    public function down(): void
    {
        foreach (['profile_reactions', 'profile_comments', 'profile_posts', 'recipe_collaborators', 'recipes'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
