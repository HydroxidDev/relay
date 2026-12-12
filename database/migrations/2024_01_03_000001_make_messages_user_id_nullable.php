<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Make user_id nullable so bot messages (user_id = NULL) work without a fake user row.
return new class extends Migration
{
    public function up(): void
    {
        // Step 1: disable FK checks so we can modify the column freely
        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // Step 2: set any leftover user_id=0 rows to NULL (old bot messages from before the fix)
        DB::statement('UPDATE messages SET user_id = NULL WHERE user_id = 0');

        // Step 3: drop the existing FK constraint
        // Laravel names it messages_user_id_foreign
        DB::statement('ALTER TABLE messages DROP FOREIGN KEY messages_user_id_foreign');

        // Step 4: change the column to allow NULL
        DB::statement('ALTER TABLE messages MODIFY COLUMN user_id BIGINT UNSIGNED NULL');

        // Step 5: re-add the FK (now nullable — a NULL value means "bot message")
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_user_id_foreign
                        FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE');

        // Step 6: re-enable FK checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }

    public function down(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DB::statement('ALTER TABLE messages DROP FOREIGN KEY messages_user_id_foreign');
        DB::statement('ALTER TABLE messages MODIFY COLUMN user_id BIGINT UNSIGNED NOT NULL');
        DB::statement('ALTER TABLE messages ADD CONSTRAINT messages_user_id_foreign
                        FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE');
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
};
