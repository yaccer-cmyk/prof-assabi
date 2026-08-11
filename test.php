<?php
// test_db.php - Vérification de la base de données
require_once 'config/database.php';

echo "<h1>🔍 Vérification de la base de données</h1>";

// Vérifier la table cahier
echo "<h2>Table cahier</h2>";
$result = $conn->query("DESCRIBE cahier");
if ($result) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Erreur: " . $conn->error . "<br>";
}

// Vérifier le contenu de la table cahier
echo "<h2>Contenu de la table cahier</h2>";
$result = $conn->query("SELECT * FROM cahier");
if ($result && $result->num_rows > 0) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Titre</th><th>Niveau</th><th>Prix</th><th>Points</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['titre'] . "</td>";
        echo "<td>" . ($row['niveau'] ?? 'Non défini') . "</td>";
        echo "<td>" . $row['prix'] . "</td>";
        echo "<td>" . substr($row['points'] ?? '', 0, 50) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Aucun cahier trouvé dans la base de données.<br>";
}

// Vérifier la table commandes
echo "<h2>Table commandes</h2>";
$result = $conn->query("DESCRIBE commandes");
if ($result) {
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Champ</th><th>Type</th><th>Null</th><th>Clé</th></tr>";
    while($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $row['Field'] . "</td>";
        echo "<td>" . $row['Type'] . "</td>";
        echo "<td>" . $row['Null'] . "</td>";
        echo "<td>" . $row['Key'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "❌ Erreur: " . $conn->error . "<br>";
}

// Recommandations
echo "<h2>📋 Recommandations</h2>";
echo "<ul>";
echo "<li>Si la colonne 'niveau' n'existe pas dans la table 'cahier', exécutez: <br><code>ALTER TABLE cahier ADD COLUMN niveau VARCHAR(50) DEFAULT '1Bac SM';</code></li>";
echo "<li>Si les colonnes 'cahier_id', 'cahier_titre', 'cahier_prix' n'existent pas dans 'commandes', exécutez: <br><code>ALTER TABLE commandes ADD COLUMN cahier_id INT DEFAULT 0, ADD COLUMN cahier_titre VARCHAR(200) DEFAULT '', ADD COLUMN cahier_prix INT DEFAULT 0, ADD COLUMN message_client TEXT;</code></li>";
echo "</ul>";

echo "<br><a href='admin.php'>Retour à l'admin</a>";

$conn->close();
?>