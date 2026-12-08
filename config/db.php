<?php
/**
 * config/db.php
 * ------------------------------------------------------------------
 * Paramètres de connexion à la base de données et fabrique PDO.
 * On centralise la connexion ici afin de n'avoir qu'un seul point
 * à modifier lors du déploiement.
 * ------------------------------------------------------------------
 */

// --- Identifiants de connexion (à adapter selon votre environnement) ---
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'boutique');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Retourne une instance PDO unique (patron singleton simple).
 * - ERRMODE_EXCEPTION : les erreurs SQL lèvent une exception que
 *   l'on intercepte pour ne jamais les afficher à l'utilisateur.
 * - FETCH_ASSOC : résultats sous forme de tableaux associatifs.
 * - Émulation des requêtes désactivée : vraies requêtes préparées.
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // On journalise le détail mais on n'affiche qu'un message générique.
            error_log('Connexion PDO échouée : ' . $e->getMessage());
            http_response_code(500);
            exit('Une erreur est survenue lors de la connexion à la base de données.');
        }
    }

    return $pdo;
}
