<?php
// Paramètres de connexion
define('DB_HOST', 'localhost');    
define('DB_NAME', 'TDW');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Fonction pour obtenir une connexion à la base de données
 * @return PDO Instance de connexion PDO
 * @throws PDOException Si la connexion échoue
 */
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        
        // Options PDO pour améliorer la sécurité et les performances
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Active les exceptions en cas d'erreur
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Retourne les résultats en tableau associatif
            PDO::ATTR_EMULATE_PREPARES   => false,                   // Désactive l'émulation des requêtes préparées
        ];
        
        // Création de la connexion PDO
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        
        return $pdo;
        
    } catch (PDOException $e) {
        // En cas d'erreur, afficher un message et arrêter le script
        die("Erreur de connexion à la base de données : " . $e->getMessage());
    }
}

/**
 * Fonction utilitaire pour exécuter une requête SELECT simple
 * @param PDO $pdo Connexion à la base de données
 * @param string $query Requête SQL
 * @param array $params Paramètres de la requête (optionnel)
 * @return array Résultats de la requête
 */
function executeQuery($pdo, $query, $params = []) {
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Erreur lors de l'exécution de la requête : " . $e->getMessage());
    }
}

/**
 * Fonction utilitaire pour exécuter une requête INSERT/UPDATE/DELETE
 * @param PDO $pdo Connexion à la base de données
 * @param string $query Requête SQL
 * @param array $params Paramètres de la requête
 * @return bool True si succès, false sinon
 */
function executeUpdate($pdo, $query, $params = []) {
    try {
        $stmt = $pdo->prepare($query);
        return $stmt->execute($params);
    } catch (PDOException $e) {
        error_log("Erreur SQL : " . $e->getMessage());
        return false;
    }
}
?>