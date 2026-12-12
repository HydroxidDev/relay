<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 4 — messages
 *
 * Every message sent in RELAY is stored here.
 *
 * MERISE associations:
 *   ENVOYER  : UTILISATEUR (1,n) sends MESSAGE (1,1) → user_id goes into messages
 *   CONTENIR : CONVERSATION (1,n) contains MESSAGE (1,1) → conversation_id goes into messages
 *
 * The 'type' column distinguishes text messages from GIF messages:
 *   type = 'text' → contenu is the message text
 *   type = 'gif'  → contenu is a GIPHY image URL
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->text('contenu');                            // Message body or GIF URL
            $table->enum('type', ['text', 'gif'])->default('text'); // Message type
            $table->timestamp('envoye_le');                     // When it was sent

            // FK: who sent this message?
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')
                  ->references('id')->on('utilisateurs')
                  ->onDelete('cascade');

            // FK: which conversation does this belong to?
            $table->unsignedBigInteger('conversation_id');
            $table->foreign('conversation_id')
                  ->references('id')->on('conversations')
                  ->onDelete('cascade');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
