<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 6 — add media columns to messages
 *
 * Adds two nullable columns to the messages table:
 *
 *   media_path  — the file path stored on disk, e.g. "uploads/abc123.jpg"
 *                 NULL means this message has no attached file
 *
 *   media_type  — 'image' or 'video', so we know how to render it
 *                 NULL when no file is attached
 *
 * We also expand the 'type' enum to include 'media' alongside 'text' and 'gif'.
 *
 * Why nullable? Not every message has a file. Text and GIF messages
 * leave these columns as NULL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            // Path to uploaded file on disk (relative to storage/app/public)
            $table->string('media_path', 500)->nullable()->after('contenu');

            // Type of media: 'image' or 'video'
            $table->enum('media_type', ['image', 'video'])->nullable()->after('media_path');
        });

        // Expand the 'type' enum to include 'media'
        // MariaDB requires ALTER TABLE to change an ENUM
        \DB::statement("ALTER TABLE messages MODIFY COLUMN type ENUM('text','gif','media') NOT NULL DEFAULT 'text'");
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropColumn(['media_path', 'media_type']);
        });

        \DB::statement("ALTER TABLE messages MODIFY COLUMN type ENUM('text','gif') NOT NULL DEFAULT 'text'");
    }
};
