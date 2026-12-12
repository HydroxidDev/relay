<?php
// ============================================================
//  RELAY — db.php
//  Ce fichier crée la connexion à la base de données MySQL.
//
//  Comment ça fonctionne :
//    1. On inclut config.php pour avoir les constantes DB_HOST, etc.
//    2. On crée un objet PDO (PHP Data Objects) — c'est l'objet
//       qui représente la connexion à MySQL.
//    3. Tous les autres fichiers PHP incluent db.php pour obtenir
//       la variable $pdo qu'ils utilisent pour leurs requêtes SQL.
//
//  Pourquoi PDO au lieu de mysqli ?
//    - PDO supporte les requêtes préparées (protection contre SQL injection)
//    - Le style PDO est très proche de ce que vous avez vu en cours
//    - On peut facilement changer de base de données si besoin
// ============================================================

require_once __DIR__ . '/config.php';

try {
    // Chaîne de connexion DSN (Data Source Name)
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lance une exception si erreur SQL
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Les résultats sont des tableaux associatifs
        PDO::ATTR_EMULATE_PREPARES   => false,                   // Vraies requêtes préparées (plus sûr)
    ]);

} catch (PDOException $e) {
    // En production on n'affiche pas le message exact (risque de sécurité)
    // En développement, on peut décommenter la ligne suivante pour déboguer :
    // die('Erreur de connexion : ' . $e->getMessage());
    die('Impossible de se connecter à la base de données. Vérifiez config.php et que MySQL est démarré dans XAMPP.');
}
