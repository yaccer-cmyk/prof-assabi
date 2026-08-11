<?php
// export_demandes_excel.php - Export professionnel des demandes d'offres en ligne
session_start();
// Détection de la langue

$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;
// Vérifier si l'admin est connecté
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die('⛔ Non autorisé - Veuillez vous connecter d\'abord');
}

// Inclure la connexion à la base de données
require_once 'config/database.php';

// Récupérer toutes les demandes d'offres avec les détails
$sql = "SELECT d.*, o.titre as offre_titre, o.matiere as offre_matiere, o.duree as offre_duree, o.modalite as offre_modalite, o.prix as offre_prix 
        FROM demandes_offres d 
        LEFT JOIN offres_en_ligne o ON d.offre_id = o.id 
        ORDER BY d.date_demande DESC";
$result = $conn->query($sql);

// Vérifier s'il y a des données
if (!$result || $result->num_rows == 0) {
    die('Aucune demande d\'offre à exporter');
}

// Définir les en-têtes pour le téléchargement (format Excel natif)
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="Demandes_Offres_Prof_Essbai_' . date('Y-m-d_H-i-s') . '.xls"');
header('Cache-Control: max-age=0');

// Activer l'affichage des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Créer le fichier Excel avec HTML (reconnu nativement par Excel)
echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" 
          xmlns:x="urn:schemas-microsoft-com:office:excel" 
          xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head>';
echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
echo '<!--[if gte mso 9]>
      <xml>
        <x:ExcelWorkbook>
          <x:ExcelWorksheets>
            <x:ExcelWorksheet>
              <x:Name>Demandes Offres</x:Name>
              <x:WorksheetOptions>
                <x:DisplayGridlines/>
              </x:WorksheetOptions>
            </x:ExcelWorksheet>
          </x:ExcelWorksheets>
        </x:ExcelWorkbook>
      </xml>
      <![endif]-->';
echo '<style>
    /* Styles professionnels pour Excel */
    body { font-family: "Segoe UI", Arial, sans-serif; }
    .header-title {
        font-size: 20px;
        font-weight: bold;
        color: #1F3D34;
        background-color: #E8B94A;
        padding: 15px;
        text-align: center;
        border: 1px solid #1F3D34;
        border-collapse: collapse;
    }
    .header-row {
        background-color: #1a237e;
        color: #FFFFFF;
        font-weight: bold;
        font-size: 11px;
        text-align: center;
        border: 1px solid #283593;
        border-collapse: collapse;
    }
    .header-row th {
        padding: 10px 6px;
        border: 1px solid #283593;
        border-collapse: collapse;
    }
    .even-row {
        background-color: #F5F3EC;
    }
    .odd-row {
        background-color: #FFFFFF;
    }
    .data-cell {
        padding: 6px 6px;
        border: 1px solid #D0D0D0;
        font-size: 10px;
        border-collapse: collapse;
        word-wrap: break-word;
        max-width: 200px;
    }
    .data-cell-center {
        text-align: center;
        padding: 6px 6px;
        border: 1px solid #D0D0D0;
        font-size: 10px;
        border-collapse: collapse;
    }
    .status-en_attente {
        color: #FF9800;
        font-weight: bold;
        background-color: #FFF3CD;
    }
    .status-confirmé {
        color: #4CAF50;
        font-weight: bold;
        background-color: #D4EDDA;
    }
    .status-annulé {
        color: #F44336;
        font-weight: bold;
        background-color: #F8D7DA;
    }
    .status-terminé {
        color: #0C5460;
        font-weight: bold;
        background-color: #D1ECF1;
    }
    .footer-row {
        background-color: #E8F5E9;
        font-weight: bold;
        font-size: 12px;
        text-align: center;
        padding: 12px;
        border: 1px solid #1F3D34;
        border-collapse: collapse;
    }
    .total-cell {
        padding: 12px;
        border: 1px solid #1F3D34;
        border-collapse: collapse;
    }
    /* Largeurs des colonnes */
    .col-id { mso-width-percent: 4; }
    .col-offre { mso-width-percent: 12; }
    .col-matiere { mso-width-percent: 8; }
    .col-niveau { mso-width-percent: 8; }
    .col-duree { mso-width-percent: 6; }
    .col-modalite { mso-width-percent: 8; }
    .col-prix { mso-width-percent: 5; }
    .col-nom { mso-width-percent: 12; }
    .col-telephone { mso-width-percent: 8; }
    .col-disponibilites { mso-width-percent: 12; }
    .col-message { mso-width-percent: 15; }
    .col-statut { mso-width-percent: 8; }
    .col-date { mso-width-percent: 10; }
    .col-notes { mso-width-percent: 12; }
</style>';
echo '</head>';
echo '<body>';

// ============== TABLEAU PRINCIPAL ==============
echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">';

// ============== TITRE ==============
echo '<tr>';
echo '<td colspan="15" class="header-title" style="border-collapse:collapse;">📋 RAPPORT DES DEMANDES D\'OFFRES EN LIGNE - Prof. Essbai</td>';
echo '</tr>';

// ============== SOUS-TITRE ==============
echo '<tr>';
echo '<td colspan="15" style="background-color:#E3F2FD;padding:8px;text-align:center;border:1px solid #BBDEFB;font-size:11px;color:#1565C0;font-weight:bold;border-collapse:collapse;">
    📊 Demandes de soutien en ligne - Export du ' . date('d/m/Y à H:i:s') . '
</td>';
echo '</tr>';

// ============== EN-TÊTES ==============
echo '<tr class="header-row">';
echo '<th class="col-id">ID</th>';
echo '<th class="col-offre">Offre</th>';
echo '<th class="col-matiere">Matière</th>';
echo '<th class="col-niveau">Niveau</th>';
echo '<th class="col-duree">Durée</th>';
echo '<th class="col-modalite">Modalité</th>';
echo '<th class="col-prix">Prix</th>';
echo '<th class="col-nom">Nom Client</th>';
echo '<th class="col-telephone">Téléphone</th>';
echo '<th class="col-disponibilites">Disponibilités</th>';
echo '<th class="col-message">Message</th>';
echo '<th class="col-statut">Statut</th>';
echo '<th class="col-date">Date Demande</th>';
echo '<th class="col-date">Date Traitement</th>';
echo '<th class="col-notes">Notes Admin</th>';
echo '</tr>';

// ============== DONNÉES ==============
$rowNum = 0;
$totalDemandes = 0;
$totalEnAttente = 0;
$totalConfirmees = 0;
$totalTerminees = 0;
$totalAnnulees = 0;
$totalCA = 0;

while ($row = $result->fetch_assoc()) {
    $rowNum++;
    $totalDemandes++;
    
    // Statistiques
    $statut = $row['statut'] ?? 'en_attente';
    switch($statut) {
        case 'en_attente': $totalEnAttente++; break;
        case 'confirmé': $totalConfirmees++; $totalCA += ($row['offre_prix'] ?? 150); break;
        case 'terminé': $totalTerminees++; $totalCA += ($row['offre_prix'] ?? 150); break;
        case 'annulé': $totalAnnulees++; break;
    }
    
    // Alterner les couleurs des lignes
    $rowClass = ($rowNum % 2 == 0) ? 'even-row' : 'odd-row';
    
    // Déterminer la classe de statut
    $statusClass = 'status-' . $statut;
    
    // Formater les dates
    $dateDemande = date('d/m/Y H:i', strtotime($row['date_demande']));
    $dateTraitement = $row['date_traitement'] ? date('d/m/Y H:i', strtotime($row['date_traitement'])) : '';
    
    // Nettoyer les données
    $offreNom = $row['offre_titre'] ?? $row['offre_titre'] ?? 'Offre inconnue';
    $matiere = $row['offre_matiere'] ?? $row['offre_matiere'] ?? 'Non spécifiée';
    $niveau = $row['niveau'] ?? $row['niveau'] ?? 'Non spécifié';
    $duree = $row['offre_duree'] ?? $row['offre_duree'] ?? '2 heures';
    $modalite = $row['offre_modalite'] ?? $row['offre_modalite'] ?? 'En ligne';
    $prix = $row['offre_prix'] ?? $row['offre_prix'] ?? 150;
    
    // Labels de statut
    $statutLabels = [
        'en_attente' => '🟡 En attente',
        'confirmé' => '🟢 Confirmé',
        'annulé' => '🔴 Annulé',
        'terminé' => '✅ Terminé'
    ];
    $statutLabel = $statutLabels[$statut] ?? $statut;
    
    echo '<tr class="' . $rowClass . '">';
    echo '<td class="data-cell-center" style="border-collapse:collapse;">' . $row['id'] . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($offreNom) . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($matiere) . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($niveau) . '</td>';
    echo '<td class="data-cell-center" style="border-collapse:collapse;">' . htmlspecialchars($duree) . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($modalite) . '</td>';
    echo '<td class="data-cell-center" style="border-collapse:collapse;"><strong>' . $prix . ' DH</strong></td>';
    echo '<td class="data-cell" style="border-collapse:collapse;"><strong>' . htmlspecialchars($row['nom']) . '</strong></td>';
    echo '<td class="data-cell-center" style="border-collapse:collapse;">' . htmlspecialchars($row['telephone']) . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($row['disponibilites'] ?? '') . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars(substr($row['message'] ?? '', 0, 100)) . '</td>';
    echo '<td class="data-cell-center ' . $statusClass . '" style="border-collapse:collapse;font-weight:bold;">' . $statutLabel . '</td>';
    echo '<td class="data-cell-center" style="border-collapse:collapse;">' . $dateDemande . '</td>';
    echo '<td class="data-cell-center" style="border-collapse:collapse;">' . $dateTraitement . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($row['notes_admin'] ?? '') . '</td>';
    echo '</tr>';
}

// ============== PIED DE PAGE - STATISTIQUES ==============
echo '<tr class="footer-row">';
echo '<td colspan="15" class="total-cell" style="border-collapse:collapse;background-color:#E8F5E9;padding:15px;">';
echo '📊 <strong>Résumé des demandes :</strong> ';
echo 'Total: <strong>' . $totalDemandes . '</strong> | ';
echo '🟡 En attente: <strong>' . $totalEnAttente . '</strong> | ';
echo '🟢 Confirmées: <strong>' . $totalConfirmees . '</strong> | ';
echo '✅ Terminées: <strong>' . $totalTerminees . '</strong> | ';
echo '🔴 Annulées: <strong>' . $totalAnnulees . '</strong> | ';
echo '💰 CA total: <strong>' . $totalCA . ' DH</strong>';
echo '</td>';
echo '</tr>';

// ============== PIED DE PAGE - DATE D'EXPORT ==============
echo '<tr>';
echo '<td colspan="15" style="background-color:#E3F2FD;padding:8px;text-align:center;border:1px solid #BBDEFB;font-size:10px;color:#1565C0;border-collapse:collapse;">
    📅 Exporté le ' . date('d/m/Y à H:i:s') . ' | Prof. Essbai - Tous droits réservés
</td>';
echo '</tr>';

echo '</table>';
echo '</body></html>';

exit;
?>