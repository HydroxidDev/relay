<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 2 — conversations
 *
 * A conversation is a chat thread.
 * It can be:
 *   - 'private' : between exactly two users
 *   - 'group'   : between three or more users, has a title
 *
 * MERISE: CONVERSATION (id, titre, type)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->string('titre', 150)->nullable(); // Group name — NULL for private chats
            $table->enum('type', ['private', 'group'])->default('private');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
