<?php
// api/statistiques.php
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $sql = "SELECT * FROM statistiques LIMIT 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $stats = $result->fetch_assoc();
        echo json_encode([
            'instagram_abonnes' => $stats['instagram_abonnes'],
            'publications' => $stats['publications'],
            'youtube_abonnes' => $stats['youtube_abonnes'],
            'prix_cahier' => $stats['prix_cahier']
        ]);
    } else {
        // Valeurs par défaut
        echo json_encode([
            'instagram_abonnes' => 42200,
            'publications' => 483,
            'youtube_abonnes' => 15000,
            'prix_cahier' => 200
        ]);
    }
} catch (Exception $e) {
    echo json_encode(['error' => 'Erreur: ' . $e->getMessage()]);
} finally {
    if (isset($conn)) $conn->close();
}
?>