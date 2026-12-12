<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 7 — friend_requests
 *
 * Stores friend requests between users.
 *
 * How it works:
 *   - User A clicks "Add Friend" on User B → a row is inserted:
 *       sender_id = A, receiver_id = B, status = 'pending'
 *
 *   - User B sees the pending request and clicks Accept or Decline:
 *       Accept  → status becomes 'accepted'
 *       Decline → status becomes 'declined'  (or the row is deleted)
 *
 * The UNIQUE constraint on (sender_id, receiver_id) prevents
 * sending the same request twice.
 *
 * MERISE: this is a new association DEMANDER between two UTILISATEUR entities.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friend_requests', function (Blueprint $table) {
            $table->id();

            // The user who SENT the request
            $table->unsignedBigInteger('sender_id');
            $table->foreign('sender_id')
                  ->references('id')->on('utilisateurs')
                  ->onDelete('cascade');

            // The user who RECEIVED the request
            $table->unsignedBigInteger('receiver_id');
            $table->foreign('receiver_id')
                  ->references('id')->on('utilisateurs')
                  ->onDelete('cascade');

            // Current state of the request
            $table->enum('status', ['pending', 'accepted', 'declined'])->default('pending');

            // Prevent duplicate requests between the same two users
            $table->unique(['sender_id', 'receiver_id']);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('friend_requests');
    }
};
