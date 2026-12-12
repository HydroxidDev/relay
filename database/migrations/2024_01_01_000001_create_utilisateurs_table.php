<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Migration 1 — utilisateurs
 *
 * This table stores every user of RELAY.
 *
 * UML / MERISE:
 *   UTILISATEUR (id, nom, prenom, email, password, role, avatar)
 *
 * Business rules enforced:
 *   - email must be unique (one account per email)
 *   - role is either 'user' (normal) or 'admin' (elevated)
 *   - password is stored as a bcrypt hash, never plain text
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilisateurs', function (Blueprint $table) {
            $table->id();                                        // PK: auto-increment integer
            $table->string('nom', 100);                         // Last name
            $table->string('prenom', 100);                      // First name
            $table->string('email', 255)->unique();             // Email — must be unique
            $table->string('password', 255);                    // Bcrypt hash
            $table->enum('role', ['user', 'admin'])
                  ->default('user');                            // Access level
            $table->string('avatar', 255)->nullable();          // Optional profile picture URL
            $table->rememberToken();                            // Required by Laravel's auth system
            $table->timestamps();                               // created_at + updated_at
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateurs');
    }
};
