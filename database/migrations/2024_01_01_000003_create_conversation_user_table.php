<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 3 — conversation_user (pivot table)
 *
 * This table connects users to conversations.
 * It represents the MERISE association "PARTICIPER":
 *   UTILISATEUR (0,n) ---- PARTICIPER ---- (1,n) CONVERSATION
 *
 * One user can be in many conversations.
 * One conversation has many users.
 * This is a many-to-many relationship → requires a pivot table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_user', function (Blueprint $table) {
            // Composite primary key: (conversation_id, user_id)
            $table->unsignedBigInteger('conversation_id');
            $table->unsignedBigInteger('user_id');
            $table->primary(['conversation_id', 'user_id']);

            $table->timestamp('rejoint_le')->useCurrent(); // When did the user join?

            // Foreign keys — cascade delete so we don't get orphaned rows
            $table->foreign('conversation_id')
                  ->references('id')->on('conversations')
                  ->onDelete('cascade');

            $table->foreign('user_id')
                  ->references('id')->on('utilisateurs')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_user');
    }
};
