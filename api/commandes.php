<?php
// api/commandes.php
header('Content-Type: application/json');

// Connexion à la base de données
require_once '../config/database.php';

// Vérifier la méthode
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée. Utilisez POST.']);
    exit;
}

// Récupérer les données et les nettoyer
$nom = isset($_POST['nom']) ? trim(mysqli_real_escape_string($conn, $_POST['nom'])) : '';
$niveau = isset($_POST['niveau']) ? trim(mysqli_real_escape_string($conn, $_POST['niveau'])) : '';
$mode = isset($_POST['mode']) ? trim(mysqli_real_escape_string($conn, $_POST['mode'])) : '';
$telephone = isset($_POST['telephone']) ? trim(mysqli_real_escape_string($conn, $_POST['telephone'])) : '';
$cahier_id = isset($_POST['cahier_id']) ? intval($_POST['cahier_id']) : 0;
$cahier_titre = isset($_POST['cahier_titre']) ? trim(mysqli_real_escape_string($conn, $_POST['cahier_titre'])) : '';
$cahier_prix = isset($_POST['cahier_prix']) ? intval($_POST['cahier_prix']) : 0;
$message_client = isset($_POST['message']) ? trim(mysqli_real_escape_string($conn, $_POST['message'])) : '';

// Validation
if (empty($nom) || empty($niveau) || empty($mode) || empty($telephone)) {
    echo json_encode(['success' => false, 'error' => 'Tous les champs sont requis']);
    exit;
}

// Validation supplémentaire
if (strlen($nom) < 2) {
    echo json_encode(['success' => false, 'error' => 'Le nom doit contenir au moins 2 caractères']);
    exit;
}

if (strlen($telephone) < 10) {
    echo json_encode(['success' => false, 'error' => 'Le numéro de téléphone est invalide']);
    exit;
}

// Insertion avec tous les champs
$sql = "INSERT INTO commandes (nom, niveau, mode, telephone, cahier_id, cahier_titre, cahier_prix, message_client, status) 
        VALUES ('$nom', '$niveau', '$mode', '$telephone', $cahier_id, '$cahier_titre', $cahier_prix, '$message_client', 'en attente')";

if ($conn->query($sql)) {
    $id = $conn->insert_id;
    echo json_encode([
        'success' => true, 
        'message' => 'Commande enregistrée', 
        'id' => $id
    ]);
} else {
    echo json_encode(['success' => false, 'error' => 'Erreur SQL: ' . $conn->error]);
}

$conn->close();
?>