<?php
// api/demandes_offres.php - Enregistrement des demandes d'offres en ligne
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

// Récupérer les données
$offre_id = intval($_POST['offre_id'] ?? 0);
$offre_titre = mysqli_real_escape_string($conn, $_POST['offre_titre'] ?? '');
$offre_prix = intval($_POST['offre_prix'] ?? 0);
$offre_duree = mysqli_real_escape_string($conn, $_POST['offre_duree'] ?? '');
$offre_modalite = mysqli_real_escape_string($conn, $_POST['offre_modalite'] ?? '');
$offre_matiere = mysqli_real_escape_string($conn, $_POST['offre_matiere'] ?? '');
$nom = mysqli_real_escape_string($conn, $_POST['nom'] ?? '');
$niveau = mysqli_real_escape_string($conn, $_POST['niveau'] ?? '');
$telephone = mysqli_real_escape_string($conn, $_POST['telephone'] ?? '');
$disponibilites = mysqli_real_escape_string($conn, $_POST['disponibilites'] ?? '');
$message = mysqli_real_escape_string($conn, $_POST['message'] ?? '');

// Validation
if ($offre_id <= 0 || empty($nom) || empty($niveau) || empty($telephone)) {
    echo json_encode(['success' => false, 'error' => 'Tous les champs obligatoires doivent être remplis']);
    exit;
}

// Vérifier que l'offre existe
$check = $conn->query("SELECT id FROM offres_en_ligne WHERE id = $offre_id");
if ($check->num_rows == 0) {
    echo json_encode(['success' => false, 'error' => 'Offre non trouvée']);
    exit;
}

// Insérer la demande
$sql = "INSERT INTO demandes_offres (
    offre_id, offre_titre, offre_prix, offre_duree, offre_modalite, offre_matiere,
    nom, niveau, telephone, disponibilites, message, statut, date_demande
) VALUES (
    $offre_id, '$offre_titre', $offre_prix, '$offre_duree', '$offre_modalite', '$offre_matiere',
    '$nom', '$niveau', '$telephone', '$disponibilites', '$message', 'en_attente', NOW()
)";

$result = $conn->query($sql);

if ($result) {
    echo json_encode([
        'success' => true,
        'id' => $conn->insert_id,
        'message' => 'Demande enregistrée avec succès'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => $conn->error
    ]);
}
?>