<?php
// export_commandes_excel_natif.php
session_start();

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

// Récupérer toutes les commandes
$sql = "SELECT * FROM commandes ORDER BY date_commande DESC";
$result = $conn->query($sql);

// Vérifier s'il y a des données
if (!$result || $result->num_rows == 0) {
    die('Aucune commande à exporter');
}

// Définir les en-têtes pour le téléchargement (format Excel natif)
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="Commandes_Prof_Essbai_' . date('Y-m-d_H-i-s') . '.xls"');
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
              <x:Name>Commandes</x:Name>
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
        background-color: #1F3D34;
        color: #FFFFFF;
        font-weight: bold;
        font-size: 12px;
        text-align: center;
        border: 1px solid #2D5A4E;
        border-collapse: collapse;
    }
    .header-row th {
        padding: 10px 8px;
        border: 1px solid #2D5A4E;
        border-collapse: collapse;
    }
    .even-row {
        background-color: #F5F3EC;
    }
    .odd-row {
        background-color: #FFFFFF;
    }
    .data-cell {
        padding: 8px 6px;
        border: 1px solid #D0D0D0;
        font-size: 11px;
        border-collapse: collapse;
    }
    .status-en-attente {
        color: #FF9800;
        font-weight: bold;
    }
    .status-confirmee {
        color: #4CAF50;
        font-weight: bold;
    }
    .status-expediee {
        color: #2196F3;
        font-weight: bold;
    }
    .status-terminee {
        color: #4CAF50;
        font-weight: bold;
    }
    .status-annulee {
        color: #F44336;
        font-weight: bold;
    }
    .status-en_attente {
        color: #FF9800;
        font-weight: bold;
    }
    .status-en-cours {
        color: #FF9800;
        font-weight: bold;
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
    .col-nom { mso-width-percent: 20; }
    .col-niveau { mso-width-percent: 12; }
    .col-mode { mso-width-percent: 18; }
    .col-paiement { mso-width-percent: 15; }
    .col-telephone { mso-width-percent: 13; }
    .col-statut { mso-width-percent: 10; }
    .col-date { mso-width-percent: 13; }
</style>';
echo '</head>';
echo '<body>';

// ============== TABLEAU PRINCIPAL ==============
echo '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">';

// ============== TITRE ==============
echo '<tr>';
echo '<td colspan="8" class="header-title" style="border-collapse:collapse;">📊 RAPPORT DES COMMANDES - Prof. Essbai</td>';
echo '</tr>';

// ============== EN-TÊTES ==============
echo '<tr class="header-row">';
echo '<th class="col-id">ID</th>';
echo '<th class="col-nom">Nom Client</th>';
echo '<th class="col-niveau">Niveau</th>';
echo '<th class="col-mode">Mode de livraison</th>';
echo '<th class="col-paiement">💳 Paiement</th>';
echo '<th class="col-telephone">Téléphone</th>';
echo '<th class="col-statut">Statut</th>';
echo '<th class="col-date">Date de commande</th>';
echo '</tr>';

// ============== DONNÉES ==============
$rowNum = 0;
$totalCommandes = 0;

while ($row = $result->fetch_assoc()) {
    $rowNum++;
    $totalCommandes++;
    
    // Alterner les couleurs des lignes
    $rowClass = ($rowNum % 2 == 0) ? 'even-row' : 'odd-row';
    
    // Déterminer la classe de statut (remplacer les espaces par des tirets)
    $statusClean = strtolower(str_replace([' ', '_'], '-', $row['status']));
    $statusClass = 'status-' . $statusClean;
    
    // Formater la date
    $dateFormatee = date('d/m/Y H:i', strtotime($row['date_commande']));
    
    echo '<tr class="' . $rowClass . '">';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;">' . $row['id'] . '</td>';
    echo '<td class="data-cell" style="border-collapse:collapse;">' . htmlspecialchars($row['nom']) . '</td>';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;">' . htmlspecialchars($row['niveau']) . '</td>';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;">' . htmlspecialchars($row['mode']) . '</td>';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;color:#E8B94A;font-weight:bold;">Avant l\'envoi</td>';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;">' . htmlspecialchars($row['telephone']) . '</td>';
    echo '<td class="data-cell ' . $statusClass . '" style="text-align:center;border-collapse:collapse;">' . htmlspecialchars($row['status']) . '</td>';
    echo '<td class="data-cell" style="text-align:center;border-collapse:collapse;">' . $dateFormatee . '</td>';
    echo '</tr>';
}

// ============== PIED DE PAGE ==============
echo '<tr class="footer-row">';
echo '<td colspan="8" class="total-cell" style="border-collapse:collapse;">📈 Total des commandes : ' . $totalCommandes . ' | 💳 Paiement avant l\'envoi | Exporté le ' . date('d/m/Y à H:i:s') . '</td>';
echo '</tr>';

echo '</table>';
echo '</body></html>';

exit;
?>