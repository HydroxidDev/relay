<?php
// ============================================================
//  RELAY — index.php
//  Point d'entrée de l'application.
//  Redirige automatiquement selon l'état de connexion.
// ============================================================

require_once 'config.php';
require_once 'functions.php';

startSession();

if (currentUser()) {
    redirect('chat.php');
} else {
    redirect('login.php');
}
