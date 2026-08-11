<?php
// Détection de la langue
session_start();
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;
// add_cahiers.php - Script pour ajouter plusieurs cahiers
require_once 'config/database.php';

// Données des cahiers à ajouter
$cahiers_data = [
    [
        'titre' => 'Cahier de Maths 1Bac Sciences Mathématiques',
        'description' => 'Cours et exercices et devoirs corrigés - Collection 2025-2024',
        'prix' => 200,
        'niveau' => '1Bac SM',
        'points' => 'Cours résumés par chapitre;Exercices type Bac corrigés;Devoirs surveillés avec solutions;Préparation aux examens'
    ],
    [
        'titre' => 'Cahier de Maths 2Bac Sciences Mathématiques',
        'description' => 'Préparation complète pour l\'examen national - Collection 2025-2024',
        'prix' => 220,
        'niveau' => '2Bac SM',
        'points' => 'Cours approfondis;Exercices des années précédentes;Simulation d\'examen;Corrigés détaillés'
    ],
    [
        'titre' => 'Cahier de Maths 1Bac Sciences Expérimentales',
        'description' => 'Cours et exercices pour les filières SVT et PC',
        'prix' => 180,
        'niveau' => '1Bac SVT',
        'points' => 'Cours adaptés;Exercices progressifs;Devoirs corrigés;Préparation aux contrôles'
    ],
    [
        'titre' => 'Cahier de Maths 2Bac Sciences Expérimentales',
        'description' => 'Préparation au Bac pour les filières SVT et PC',
        'prix' => 200,
        'niveau' => '2Bac SVT',
        'points' => 'Cours complets;Exercices type examen;Corrigés détaillés;Méthodologie'
    ],
    [
        'titre' => 'Cahier de Maths - Spécial Examens',
        'description' => '50 exercices corrigés pour réussir le Bac - Toutes filières',
        'prix' => 150,
        'niveau' => 'Tous niveaux',
        'points' => '50 exercices variés;Corrigés pas à pas;Méthodes de résolution;Conseils d\'examen'
    ]
];

// Ajouter les cahiers
$success = 0;
$errors = 0;

foreach ($cahiers_data as $cahier) {
    $titre = mysqli_real_escape_string($conn, $cahier['titre']);
    $description = mysqli_real_escape_string($conn, $cahier['description']);
    $prix = intval($cahier['prix']);
    $niveau = mysqli_real_escape_string($conn, $cahier['niveau']);
    $points = mysqli_real_escape_string($conn, $cahier['points']);
    
    $sql = "INSERT INTO cahier (titre, description, prix, niveau, points) 
            VALUES ('$titre', '$description', $prix, '$niveau', '$points')";
    
    if ($conn->query($sql)) {
        $success++;
        echo "✅ Ajouté: " . $cahier['titre'] . " (" . $cahier['niveau'] . ")<br>";
    } else {
        $errors++;
        echo "❌ Erreur pour: " . $cahier['titre'] . " - " . $conn->error . "<br>";
    }
}

echo "<br>";
echo "📊 Total: $success cahiers ajoutés, $errors erreurs";
echo "<br><br>";
echo "<a href='cahier.php'>Voir tous les cahiers</a>";

$conn->close();
?>