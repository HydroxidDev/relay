<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 5 — add bot tracking column to utilisateurs
 *
 * bot_messages_used: how many messages this user has sent to NOVA the AI bot.
 * When this reaches the limit (10), NOVA stops responding to them.
 *
 * We use a simple integer counter rather than a separate table
 * because KISS — one column is all we need.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            // Tracks how many AI messages this user has used. Default 0.
            $table->unsignedInteger('bot_messages_used')->default(0)->after('avatar');
        });
    }

    public function down(): void
    {
        Schema::table('utilisateurs', function (Blueprint $table) {
            $table->dropColumn('bot_messages_used');
        });
    }
};
