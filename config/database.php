<?php
// config/database.php
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'prof_assabi';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$conn->set_charset("utf8");

// Création des tables si elles n'existent pas
$sql_tables = "
CREATE TABLE IF NOT EXISTS commandes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    niveau VARCHAR(50) NOT NULL,
    mode VARCHAR(50) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    status VARCHAR(20) DEFAULT 'en attente',
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS statistiques (
    id INT PRIMARY KEY AUTO_INCREMENT,
    instagram_abonnes INT DEFAULT 42200,
    publications INT DEFAULT 483,
    youtube_abonnes INT DEFAULT 15000,
    prix_cahier INT DEFAULT 200
);

CREATE TABLE IF NOT EXISTS cahier (
    id INT PRIMARY KEY AUTO_INCREMENT,
    titre VARCHAR(200) DEFAULT 'Cahier de Maths 1Bac / 2Bac',
    description TEXT,
    prix INT DEFAULT 200,
    points TEXT
);

CREATE TABLE IF NOT EXISTS messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    date_message DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS admins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL
);
";

if ($conn->multi_query($sql_tables)) {
    do {
        // Vider les résultats
        while ($conn->more_results() && $conn->next_result()) {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        }
    } while ($conn->more_results() && $conn->next_result());
}

// Ajouter l'admin par défaut s'il n'existe pas
$check_admin = "SELECT id FROM admins WHERE username = 'admin'";
$result = $conn->query($check_admin);
if ($result && $result->num_rows == 0) {
    $conn->query("INSERT INTO admins (username, password) VALUES ('admin', MD5('admin123'))");
}

// Ajouter les statistiques par défaut si elles n'existent pas
$check_stats = "SELECT id FROM statistiques LIMIT 1";
$result = $conn->query($check_stats);
if ($result && $result->num_rows == 0) {
    $conn->query("INSERT INTO statistiques (instagram_abonnes, publications, youtube_abonnes, prix_cahier) VALUES (42200, 483, 15000, 200)");
}
?>