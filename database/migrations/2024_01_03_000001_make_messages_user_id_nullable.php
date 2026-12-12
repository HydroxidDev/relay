<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Make messages.user_id nullable so bot messages (NULL = bot reply) work
// without needing a fake user row in the utilisateurs table.
//
// Works safely on both a fresh database and an existing one:
// - Fresh DB: the column was just created NOT NULL, we change it to NULL
// - Existing DB: the FK may or may not exist, we check before dropping it
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Fix any old bot messages that used user_id=0 (previous approach)
        DB::statement('UPDATE messages SET user_id = NULL WHERE user_id = 0');

        // Drop the FK only if it actually exists (safe on fresh + existing DBs)
        $fkExists = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'messages'
              AND COLUMN_NAME = 'user_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
            LIMIT 1
        ");

        if (!empty($fkExists)) {
            $fkName = $fkExists[0]->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE messages DROP FOREIGN KEY `{$fkName}`");
        }

        // Make user_id nullable
        DB::statement('ALTER TABLE messages MODIFY COLUMN user_id BIGINT UNSIGNED NULL');

        // Re-add the FK (now allowing NULL values)
        DB::statement('
            ALTER TABLE messages
            ADD CONSTRAINT messages_user_id_foreign
            FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
        ');

        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('UPDATE messages SET user_id = 1 WHERE user_id IS NULL'); // fallback
        $fkExists = DB::select("
            SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages'
            AND COLUMN_NAME = 'user_id' AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1
        ");
        if (!empty($fkExists)) {
            DB::statement("ALTER TABLE messages DROP FOREIGN KEY `{$fkExists[0]->CONSTRAINT_NAME}`");
        }
        DB::statement('ALTER TABLE messages MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_user_id_foreign FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
