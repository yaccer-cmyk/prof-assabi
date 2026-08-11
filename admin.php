<?php
// Détection de la langue
session_start();
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;

require_once 'config/database.php';

function getData($sql) {
    global $conn;
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        $data = [];
        while($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        return $data;
    }
    return [];
}

function getOne($sql) {
    global $conn;
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }
    return null;
}

// Vérifier si l'utilisateur est connecté
$isLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Traitement du login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    
    $sql = "SELECT * FROM admins WHERE username = 'admin' AND password = MD5('$password')";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $result->fetch_assoc()['id'];
        header('Location: admin.php');
        exit;
    } else {
        $error = "❌ Mot de passe incorrect !";
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// ====== TRAITEMENT DES REQUÊTES AJAX ======
if ($isLoggedIn && isset($_GET['action'])) {
    header('Content-Type: application/json');
    
    switch($_GET['action']) {
        // ===== DASHBOARD - STATISTIQUES COMPLETES =====
        case 'get_dashboard_stats':
            $stats = getOne("SELECT * FROM statistiques LIMIT 1");
            
            // Statistiques des commandes
            $totalCmd = $conn->query("SELECT COUNT(*) as total FROM commandes")->fetch_assoc()['total'];
            $enAttente = $conn->query("SELECT COUNT(*) as total FROM commandes WHERE status = 'en attente'")->fetch_assoc()['total'];
            $confirmees = $conn->query("SELECT COUNT(*) as total FROM commandes WHERE status = 'confirmé'")->fetch_assoc()['total'];
            
            // Calcul du chiffre d'affaires des commandes confirmées uniquement
            $caCommandes = 0;
            $cmdConfirmees = $conn->query("SELECT * FROM commandes WHERE status = 'confirmé' OR status = 'expédié'");
            if ($cmdConfirmees && $cmdConfirmees->num_rows > 0) {
                while($row = $cmdConfirmees->fetch_assoc()) {
                    $caCommandes += ($row['cahier_prix'] ?? 200);
                }
            }
            
            // Statistiques des demandes d'offres en ligne
            $totalDemandes = $conn->query("SELECT COUNT(*) as total FROM demandes_offres")->fetch_assoc()['total'];
            $demandesEnAttente = $conn->query("SELECT COUNT(*) as total FROM demandes_offres WHERE statut = 'en_attente'")->fetch_assoc()['total'];
            $demandesConfirmees = $conn->query("SELECT COUNT(*) as total FROM demandes_offres WHERE statut = 'confirmé'")->fetch_assoc()['total'];
            $demandesTerminees = $conn->query("SELECT COUNT(*) as total FROM demandes_offres WHERE statut = 'terminé'")->fetch_assoc()['total'];
            
            // Calcul du chiffre d'affaires des offres confirmées uniquement
            $caOffres = 0;
            $offresConfirmees = $conn->query("SELECT * FROM demandes_offres WHERE statut = 'confirmé' OR statut = 'terminé'");
            if ($offresConfirmees && $offresConfirmees->num_rows > 0) {
                while($row = $offresConfirmees->fetch_assoc()) {
                    $caOffres += ($row['offre_prix'] ?? 150);
                }
            }
            
            $dernieres = getData("SELECT * FROM commandes ORDER BY date_commande DESC LIMIT 5");
            $dernieresDemandes = getData("SELECT d.*, o.titre as offre_nom FROM demandes_offres d LEFT JOIN offres_en_ligne o ON d.offre_id = o.id ORDER BY d.date_demande DESC LIMIT 5");
            
            echo json_encode([
                'totalCommandes' => $totalCmd,
                'enAttente' => $enAttente,
                'confirmees' => $confirmees,
                'caCommandes' => $caCommandes,
                'dernieresCommandes' => $dernieres,
                'totalDemandes' => $totalDemandes,
                'demandesEnAttente' => $demandesEnAttente,
                'demandesConfirmees' => $demandesConfirmees,
                'demandesTerminees' => $demandesTerminees,
                'caOffres' => $caOffres,
                'dernieresDemandes' => $dernieresDemandes
            ]);
            break;
            
        // ===== COMMANDES =====
        case 'get_commandes':
            $commandes = getData("SELECT * FROM commandes ORDER BY date_commande DESC");
            echo json_encode($commandes);
            break;
            
        case 'update_status':
            $id = intval($_POST['id']);
            $status = mysqli_real_escape_string($conn, $_POST['status']);
            $sql = "UPDATE commandes SET status = '$status' WHERE id = $id";
            echo json_encode(['success' => $conn->query($sql)]);
            break;
            
        case 'delete_commande':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM commandes WHERE id = $id";
            echo json_encode(['success' => $conn->query($sql)]);
            break;
            
        // ===== MESSAGES =====
        case 'get_messages':
            $messages = getData("SELECT * FROM messages ORDER BY date_message DESC");
            echo json_encode($messages);
            break;
            
        case 'delete_message':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM messages WHERE id = $id";
            echo json_encode(['success' => $conn->query($sql)]);
            break;
            
        // ===== OFFRES EN LIGNE =====
        case 'get_offres':
            $offres = getData("SELECT * FROM offres_en_ligne ORDER BY id DESC");
            echo json_encode($offres);
            break;
            
        case 'get_offre':
            $id = intval($_GET['id'] ?? 0);
            if ($id > 0) {
                $offre = getOne("SELECT * FROM offres_en_ligne WHERE id = $id");
            } else {
                $offre = getOne("SELECT * FROM offres_en_ligne ORDER BY id DESC LIMIT 1");
            }
            echo json_encode($offre);
            break;
            
        case 'add_offre':
            $titre = mysqli_real_escape_string($conn, $_POST['titre']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            $prix = intval($_POST['prix']);
            $niveau = mysqli_real_escape_string($conn, $_POST['niveau'] ?? '1ère Bac SM');
            $matiere = mysqli_real_escape_string($conn, $_POST['matiere'] ?? 'Mathématiques');
            $duree = mysqli_real_escape_string($conn, $_POST['duree'] ?? '2 heures');
            $modalite = mysqli_real_escape_string($conn, $_POST['modalite'] ?? 'En ligne (visio)');
            $points = mysqli_real_escape_string($conn, $_POST['points'] ?? '');
            $image_url = mysqli_real_escape_string($conn, $_POST['image_url'] ?? 'uploads/default-offre.jpg');
            
            $sql = "INSERT INTO offres_en_ligne (titre, description, prix, niveau, matiere, duree, modalite, points, image_url) 
                    VALUES ('$titre', '$description', $prix, '$niveau', '$matiere', '$duree', '$modalite', '$points', '$image_url')";
            
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'id' => $conn->insert_id, 'message' => 'Offre ajoutée avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        case 'update_offre':
            $id = intval($_POST['id']);
            $titre = mysqli_real_escape_string($conn, $_POST['titre']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            $prix = intval($_POST['prix']);
            $niveau = mysqli_real_escape_string($conn, $_POST['niveau'] ?? '1ère Bac SM');
            $matiere = mysqli_real_escape_string($conn, $_POST['matiere'] ?? 'Mathématiques');
            $duree = mysqli_real_escape_string($conn, $_POST['duree'] ?? '2 heures');
            $modalite = mysqli_real_escape_string($conn, $_POST['modalite'] ?? 'En ligne (visio)');
            $points = mysqli_real_escape_string($conn, $_POST['points'] ?? '');
            $image_url = mysqli_real_escape_string($conn, $_POST['image_url'] ?? 'uploads/default-offre.jpg');
            
            $sql = "UPDATE offres_en_ligne SET 
                    titre = '$titre', 
                    description = '$description', 
                    prix = $prix,
                    niveau = '$niveau',
                    matiere = '$matiere',
                    duree = '$duree',
                    modalite = '$modalite',
                    points = '$points',
                    image_url = '$image_url'
                    WHERE id = $id";
            
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Offre modifiée avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        case 'delete_offre':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM offres_en_ligne WHERE id = $id";
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Offre supprimée avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        // ===== DEMANDES OFFRES EN LIGNE =====
        case 'get_demandes':
            $demandes = getData("SELECT d.*, o.titre as offre_nom FROM demandes_offres d LEFT JOIN offres_en_ligne o ON d.offre_id = o.id ORDER BY d.date_demande DESC");
            echo json_encode($demandes);
            break;

        case 'update_demande_status':
            $id = intval($_POST['id']);
            $statut = mysqli_real_escape_string($conn, $_POST['statut']);
            $notes = mysqli_real_escape_string($conn, $_POST['notes'] ?? '');
            $date_traitement = ($statut != 'en_attente') ? "date_traitement = NOW()" : "date_traitement = NULL";
            
            $sql = "UPDATE demandes_offres SET statut = '$statut', notes_admin = '$notes', $date_traitement WHERE id = $id";
            echo json_encode(['success' => $conn->query($sql)]);
            break;

        case 'delete_demande':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM demandes_offres WHERE id = $id";
            echo json_encode(['success' => $conn->query($sql)]);
            break;

        case 'export_demandes_excel':
            $demandes = getData("SELECT d.*, o.titre as offre_nom FROM demandes_offres d LEFT JOIN offres_en_ligne o ON d.offre_id = o.id ORDER BY d.date_demande DESC");
            
            $filename = "demandes_offres_" . date('Y-m-d') . ".csv";
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            
            $output = fopen('php://output', 'w');
            fputcsv($output, [
                'ID', 'Offre', 'Matière', 'Niveau', 'Durée', 'Modalité', 'Prix',
                'Nom', 'Téléphone', 'Disponibilités', 'Message', 'Statut', 'Date demande', 'Date traitement', 'Notes'
            ]);
            
            foreach ($demandes as $d) {
                $statut_fr = [
                    'en_attente' => 'En attente',
                    'confirmé' => 'Confirmé',
                    'annulé' => 'Annulé',
                    'terminé' => 'Terminé'
                ][$d['statut']] ?? $d['statut'];
                
                fputcsv($output, [
                    $d['id'],
                    $d['offre_nom'] ?? $d['offre_titre'],
                    $d['offre_matiere'] ?? '',
                    $d['niveau'],
                    $d['offre_duree'] ?? '',
                    $d['offre_modalite'] ?? '',
                    $d['offre_prix'],
                    $d['nom'],
                    $d['telephone'],
                    $d['disponibilites'] ?? '',
                    $d['message'] ?? '',
                    $statut_fr,
                    $d['date_demande'],
                    $d['date_traitement'] ?? '',
                    $d['notes_admin'] ?? ''
                ]);
            }
            fclose($output);
            exit;
            
        // ===== CAHIERS - GESTION COMPLETE =====
        case 'get_cahiers':
            $cahiers = getData("SELECT * FROM cahier ORDER BY id DESC");
            echo json_encode($cahiers);
            break;
            
        case 'get_cahier':
            $id = intval($_GET['id'] ?? 0);
            if ($id > 0) {
                $cahier = getOne("SELECT * FROM cahier WHERE id = $id");
            } else {
                $cahier = getOne("SELECT * FROM cahier ORDER BY id DESC LIMIT 1");
            }
            echo json_encode($cahier);
            break;
            
        case 'add_cahier':
            $titre = mysqli_real_escape_string($conn, $_POST['titre']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            $prix = intval($_POST['prix']);
            $points = mysqli_real_escape_string($conn, $_POST['points'] ?? '');
            $niveau = mysqli_real_escape_string($conn, $_POST['niveau'] ?? '1Bac SM');
            
            $sql = "INSERT INTO cahier (titre, description, prix, points, niveau) 
                    VALUES ('$titre', '$description', $prix, '$points', '$niveau')";
            
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'id' => $conn->insert_id, 'message' => 'Cahier ajouté avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        case 'update_cahier':
            $id = intval($_POST['id']);
            $titre = mysqli_real_escape_string($conn, $_POST['titre']);
            $description = mysqli_real_escape_string($conn, $_POST['description']);
            $prix = intval($_POST['prix']);
            $points = mysqli_real_escape_string($conn, $_POST['points'] ?? '');
            $niveau = mysqli_real_escape_string($conn, $_POST['niveau'] ?? '1Bac SM');
            
            $sql = "UPDATE cahier SET 
                    titre = '$titre', 
                    description = '$description', 
                    prix = $prix,
                    points = '$points',
                    niveau = '$niveau'
                    WHERE id = $id";
            
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Cahier modifié avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        case 'delete_cahier':
            $id = intval($_POST['id']);
            $sql = "DELETE FROM cahier WHERE id = $id";
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Cahier supprimé avec succès']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;

        // ===== SUPPRESSION MULTIPLE =====
        case 'delete_selected_commandes':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $ids_list = implode(',', array_map('intval', $ids));
                $sql = "DELETE FROM commandes WHERE id IN ($ids_list)";
                $result = $conn->query($sql);
                echo json_encode(['success' => $result, 'count' => count($ids)]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Aucun élément sélectionné']);
            }
            break;

        case 'delete_all_commandes':
            $sql = "DELETE FROM commandes";
            $result = $conn->query($sql);
            if ($result) {
                $count = $conn->affected_rows;
                echo json_encode(['success' => true, 'count' => $count]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;

        case 'delete_selected_messages':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $ids_list = implode(',', array_map('intval', $ids));
                $sql = "DELETE FROM messages WHERE id IN ($ids_list)";
                $result = $conn->query($sql);
                echo json_encode(['success' => $result, 'count' => count($ids)]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Aucun élément sélectionné']);
            }
            break;

        case 'delete_all_messages':
            $sql = "DELETE FROM messages";
            $result = $conn->query($sql);
            if ($result) {
                $count = $conn->affected_rows;
                echo json_encode(['success' => true, 'count' => $count]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;

        case 'delete_selected_offres':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $ids_list = implode(',', array_map('intval', $ids));
                $sql = "DELETE FROM offres_en_ligne WHERE id IN ($ids_list)";
                $result = $conn->query($sql);
                echo json_encode(['success' => $result, 'count' => count($ids)]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Aucun élément sélectionné']);
            }
            break;

        case 'delete_all_offres':
            $sql = "DELETE FROM offres_en_ligne";
            $result = $conn->query($sql);
            if ($result) {
                $count = $conn->affected_rows;
                echo json_encode(['success' => true, 'count' => $count]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;

        case 'delete_selected_demandes':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $ids_list = implode(',', array_map('intval', $ids));
                $sql = "DELETE FROM demandes_offres WHERE id IN ($ids_list)";
                $result = $conn->query($sql);
                echo json_encode(['success' => $result, 'count' => count($ids)]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Aucun élément sélectionné']);
            }
            break;

        case 'delete_all_demandes':
            $sql = "DELETE FROM demandes_offres";
            $result = $conn->query($sql);
            if ($result) {
                $count = $conn->affected_rows;
                echo json_encode(['success' => true, 'count' => $count]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;

        case 'delete_selected_cahiers':
            $ids = isset($_POST['ids']) ? json_decode($_POST['ids'], true) : [];
            if (!empty($ids)) {
                $ids_list = implode(',', array_map('intval', $ids));
                $sql = "DELETE FROM cahier WHERE id IN ($ids_list)";
                $result = $conn->query($sql);
                echo json_encode(['success' => $result, 'count' => count($ids)]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Aucun élément sélectionné']);
            }
            break;

        case 'delete_all_cahiers':
            $sql = "DELETE FROM cahier";
            $result = $conn->query($sql);
            if ($result) {
                $count = $conn->affected_rows;
                echo json_encode(['success' => true, 'count' => $count]);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
            
        // ===== STATISTIQUES =====
        case 'update_stats':
            $instagram = intval($_POST['instagram']);
            $publications = intval($_POST['publications']);
            $youtube = intval($_POST['youtube']);
            
            $sql = "UPDATE statistiques SET 
                    instagram_abonnes = $instagram, 
                    publications = $publications, 
                    youtube_abonnes = $youtube 
                    WHERE id = 1";
            
            $result = $conn->query($sql);
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Statistiques mises à jour']);
            } else {
                echo json_encode(['success' => false, 'error' => $conn->error]);
            }
            break;
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Prof. Essbai</title>
    <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@400;700&family=Work+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== STYLES ADMIN ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Work Sans', sans-serif;
            background: #f5f5f5;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        .sidebar {
            width: 260px;
            background: #1F3D34;
            color: white;
            padding: 30px 20px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            font-family: 'Kalam', cursive;
            font-size: 1.5rem;
            margin-bottom: 30px;
            color: #E8B94A;
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 8px;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 8px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(232, 185, 74, 0.15);
            color: #E8B94A;
        }
        
        .sidebar-menu .icon {
            font-size: 1.2rem;
            width: 24px;
        }
        
        .logout-btn {
            margin-top: 40px;
            border-top: 1px solid rgba(255,255,255,0.1);
            padding-top: 20px;
        }
        
        .logout-btn a {
            color: #C6503F !important;
        }
        
        .main-content {
            margin-left: 260px;
            flex: 1;
            padding: 30px;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .page-header h1 {
            font-family: 'Kalam', cursive;
            font-size: 2rem;
            color: #1F3D34;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 8px;
        }
        
        .stat-card .number {
            font-family: 'JetBrains Mono', monospace;
            font-size: 2rem;
            font-weight: 700;
            color: #1F3D34;
        }
        
        .section-title {
            font-family: 'Kalam', cursive;
            font-size: 1.3rem;
            color: #1F3D34;
            margin: 30px 0 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid rgba(31, 61, 52, 0.1);
        }
        
        .section-title:first-of-type {
            margin-top: 0;
        }
        
        .table-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow-x: auto;
            margin-top: 20px;
        }
        
        .table-container h2 {
            margin-bottom: 20px;
            font-size: 1.2rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        
        th {
            text-align: left;
            padding: 12px;
            background: #f8f8f8;
            font-weight: 600;
            font-size: 0.85rem;
            color: #666;
            white-space: nowrap;
        }
        
        td {
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-en-attente {
            background: #FFF3CD;
            color: #856404;
        }
        
        .status-confirmé {
            background: #D4EDDA;
            color: #155724;
        }
        
        .status-expédié {
            background: #D4EDDA;
            color: #155724;
        }
        
        .status-annulé {
            background: #F8D7DA;
            color: #721C24;
        }
        
        /* Statuts pour les demandes d'offres */
        .status-demandes-en_attente {
            background: #FFF3CD;
            color: #856404;
        }
        
        .status-demandes-confirmé {
            background: #D4EDDA;
            color: #155724;
        }
        
        .status-demandes-annulé {
            background: #F8D7DA;
            color: #721C24;
        }
        
        .status-demandes-terminé {
            background: #D1ECF1;
            color: #0C5460;
        }
        
        .action-btn {
            padding: 4px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.75rem;
            margin: 2px;
            transition: transform 0.2s;
        }
        
        .action-btn:hover {
            transform: scale(1.1);
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-info {
            background: #17a2b8;
            color: white;
        }
        
        .form-section {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-top: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-family: 'Work Sans', sans-serif;
            font-size: 0.95rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #E8B94A;
            outline: none;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn-primary {
            background: #E8B94A;
            color: #1F3D34;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            background: #d4a73a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(232, 185, 74, 0.3);
        }
        
        .btn-secondary {
            background: #1F3D34;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: #152D26;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 6px 14px;
            font-size: 0.8rem;
        }
        
        .login-page {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background: #1F3D34;
        }
        
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 16px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .login-box h1 {
            font-family: 'Kalam', cursive;
            color: #1F3D34;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .login-box input {
            width: 100%;
            padding: 12px;
            margin-bottom: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .login-box input:focus {
            border-color: #E8B94A;
            outline: none;
        }
        
        .login-box button {
            width: 100%;
            padding: 12px;
            background: #E8B94A;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .login-box button:hover {
            background: #d4a73a;
        }
        
        .login-box .error {
            color: #dc3545;
            margin-bottom: 15px;
            text-align: center;
            font-weight: 600;
        }
        
        .login-box .hint {
            margin-top: 15px;
            color: #999;
            font-size: 0.85rem;
            text-align: center;
        }
        
        .no-data {
            text-align: center;
            color: #999;
            padding: 30px;
        }
        
        .btn-export {
            background: #1F3D34;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-export:hover {
            background: #152D26;
            transform: translateY(-2px);
        }
        
        .btn-edit {
            background: #17a2b8;
            color: white;
            padding: 4px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.75rem;
        }
        
        .btn-edit:hover {
            background: #138496;
        }
        
        .btn-view {
            background: #6c757d;
            color: white;
            padding: 4px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.75rem;
        }
        
        .btn-view:hover {
            background: #5a6268;
        }

        /* Styles pour les actions groupées */
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .bulk-actions .select-all {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
        }

        .bulk-actions .select-all input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .bulk-actions .btn-bulk {
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }

        .bulk-actions .btn-bulk-danger {
            background: #dc3545;
            color: white;
        }

        .bulk-actions .btn-bulk-danger:hover {
            background: #c82333;
        }

        .bulk-actions .btn-bulk-danger-all {
            background: #721c24;
            color: white;
        }

        .bulk-actions .btn-bulk-danger-all:hover {
            background: #5a1a1f;
        }

        .bulk-actions .selected-count {
            font-size: 0.85rem;
            color: #666;
            margin-left: 10px;
        }

        .table-checkbox {
            width: 40px;
            text-align: center;
        }

        .table-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 16px;
            max-width: 700px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
        }
        
        .modal-close {
            position: absolute;
            top: 15px;
            right: 20px;
            font-size: 1.5rem;
            cursor: pointer;
            color: #999;
            background: none;
            border: none;
        }
        
        .modal-close:hover {
            color: #333;
        }
        
        .modal h2 {
            font-family: 'Kalam', cursive;
            color: #1F3D34;
            margin-bottom: 20px;
        }
        
        .demande-details {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .demande-details p {
            margin: 6px 0;
            font-size: 0.95rem;
        }
        
        .demande-details p strong {
            color: #1F3D34;
        }
        
        /* Style pour le total CA */
        .ca-total {
            background: linear-gradient(135deg, #1F3D34, #152D26);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .ca-total h3 {
            color: #E8B94A;
            font-family: 'Kalam', cursive;
            font-size: 1.3rem;
        }
        
        .ca-total .amount {
            font-family: 'JetBrains Mono', monospace;
            font-size: 2.5rem;
            font-weight: 700;
            color: #E8B94A;
        }
        
        .ca-total-offres {
            background: linear-gradient(135deg, #1a237e, #283593);
            color: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .ca-total-offres h3 {
            color: #4CAF50;
            font-family: 'Kalam', cursive;
            font-size: 1.3rem;
        }
        
        .ca-total-offres .amount {
            font-family: 'JetBrains Mono', monospace;
            font-size: 2.5rem;
            font-weight: 700;
            color: #4CAF50;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 20px 10px;
            }
            .sidebar-brand,
            .sidebar-menu span {
                display: none;
            }
            .main-content {
                margin-left: 70px;
                padding: 15px;
            }
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            .page-header h1 {
                font-size: 1.3rem;
            }
            .ca-total .amount,
            .ca-total-offres .amount {
                font-size: 1.8rem;
            }
        }
        
        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .sidebar {
                width: 55px;
                padding: 10px 5px;
            }
            .main-content {
                margin-left: 55px;
                padding: 10px;
            }
            .ca-total,
            .ca-total-offres {
                flex-direction: column;
                text-align: center;
            }
            .ca-total .amount,
            .ca-total-offres .amount {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
    <!-- ===== PAGE DE LOGIN ===== -->
    <div class="login-page">
        <div class="login-box">
            <h1>🔐 Admin Prof. Essbai</h1>
            <?php if (isset($error)): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Mot de passe admin" required autofocus>
                <button type="submit" name="login">Se connecter</button>
            </form>
            <div class="hint">Mot de passe par défaut: <strong>admin123</strong></div>
        </div>
    </div>

<?php else: ?>
    <!-- ===== PAGE ADMIN ===== -->
    <div class="admin-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-brand">📐 Prof. Essbai</div>
            <ul class="sidebar-menu">
                <li><a class="active" onclick="showSection('dashboard')">
                    <span class="icon">📊</span> <span>Dashboard</span>
                </a></li>
                <li><a onclick="showSection('commandes')">
                    <span class="icon">📦</span> <span>Commandes</span>
                </a></li>
                <li><a onclick="showSection('offres')">
                    <span class="icon">💻</span> <span>Offres en ligne</span>
                </a></li>
                <li><a onclick="showSection('demandes')">
                    <span class="icon">📋</span> <span>Demandes Offres</span>
                </a></li>
                <li><a onclick="showSection('cahiers')">
                    <span class="icon">📖</span> <span>Gérer les Cahiers</span>
                </a></li>
                <li><a onclick="showSection('statistiques')">
                    <span class="icon">📈</span> <span>Statistiques</span>
                </a></li>
                
                <li class="logout-btn"><a href="?logout=1">
                    <span class="icon">🚪</span> <span>Déconnexion</span>
                </a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- ===== DASHBOARD ===== -->
            <div id="section-dashboard">
                <div class="page-header">
                    <h1>📊 Tableau de bord</h1>
                    <span id="currentDate" style="color:#666;font-weight:500;"></span>
                </div>
                
                <!-- Statistiques des commandes -->
                <h3 class="section-title">📦 Commandes</h3>
                <div class="stats-grid" id="dashboardStats">
                    <div class="stat-card">
                        <h3>Total Commandes</h3>
                        <div class="number" id="totalCommandes">0</div>
                    </div>
                    <div class="stat-card">
                        <h3>Commandes en attente</h3>
                        <div class="number" id="commandesEnAttente">0</div>
                    </div>
                    <div class="stat-card">
                        <h3>Commandes confirmées</h3>
                        <div class="number" id="commandesConfirmees">0</div>
                    </div>
                    <div class="stat-card">
                        <h3>Chiffre d'affaires</h3>
                        <div class="number" id="chiffreAffaires">0 DH</div>
                    </div>
                </div>

                <!-- Dernières commandes -->
                <div class="table-container">
                    <h2>📋 Dernières commandes</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th>Niveau</th>
                                <th>Mode</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="lastCommandes"></tbody>
                    </table>
                </div>

                <!-- Statistiques des demandes d'offres en ligne -->
                <h3 class="section-title">💻 Demandes d'offres en ligne</h3>
                <div class="stats-grid" id="dashboardDemandesStats">
                    <div class="stat-card" style="border-left:4px solid #17a2b8;">
                        <h3>Total Demandes</h3>
                        <div class="number" id="totalDemandes" style="color:#17a2b8;">0</div>
                    </div>
                    <div class="stat-card" style="border-left:4px solid #ffc107;">
                        <h3>En attente</h3>
                        <div class="number" id="demandesEnAttente" style="color:#856404;">0</div>
                    </div>
                    <div class="stat-card" style="border-left:4px solid #28a745;">
                        <h3>Confirmées</h3>
                        <div class="number" id="demandesConfirmees" style="color:#28a745;">0</div>
                    </div>
                    <div class="stat-card" style="border-left:4px solid #17a2b8;">
                        <h3>Terminées</h3>
                        <div class="number" id="demandesTerminees" style="color:#0C5460;">0</div>
                    </div>
                    <div class="stat-card" style="border-left:4px solid #4CAF50;">
                        <h3>CA Offres confirmées</h3>
                        <div class="number" id="caOffres" style="color:#4CAF50;">0 DH</div>
                    </div>
                </div>

                <!-- Dernières demandes d'offres -->
                <div class="table-container">
                    <h2>📋 Dernières demandes d'offres en ligne</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Offre</th>
                                <th>Client</th>
                                <th>Niveau</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody id="lastDemandes"></tbody>
                    </table>
                </div>
            </div>

            <!-- ===== COMMANDES ===== -->
            <div id="section-commandes" style="display:none;">
                <div class="page-header">
                    <h1>📦 Gestion des commandes</h1>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button class="btn-export" onclick="exportCommandes()">📥 Exporter execel</button>
                        <button class="btn-export" onclick="loadCommandes()" style="background:#E8B94A;color:#1F3D34;">🔄 Rafraîchir</button>
                    </div>
                </div>
                
                <div class="bulk-actions">
                    <div class="select-all">
                        <input type="checkbox" id="selectAllCommandes" onchange="toggleAllCheckboxes('commandes')">
                        <label for="selectAllCommandes">Tout sélectionner</label>
                    </div>
                    <button class="btn-bulk btn-bulk-danger" onclick="deleteSelected('commandes')">🗑️ Supprimer sélectionnés</button>
                    <button class="btn-bulk btn-bulk-danger-all" onclick="deleteAll('commandes')">🔥 Supprimer tout</button>
                    <span class="selected-count" id="selectedCountCommandes">0 sélectionné(s)</span>
                </div>
                
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th class="table-checkbox"><input type="checkbox" onchange="toggleAllCheckboxes('commandes')"></th>
                                <th>#</th>
                                <th>Client</th>
                                <th>Niveau</th>
                                <th>Mode</th>
                                <th>Téléphone</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="allCommandes"></tbody>
                    </table>
                </div>
            </div>

            <!-- ===== OFFRES EN LIGNE ===== -->
            <div id="section-offres" style="display:none;">
                <div class="page-header">
                    <h1>💻 Gestion des offres de soutien en ligne</h1>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button class="btn-export" onclick="openAddOffre()" style="background:#28a745;color:white;">➕ Ajouter une offre</button>
                        <button class="btn-export" onclick="loadOffres()" style="background:#E8B94A;color:#1F3D34;">🔄 Rafraîchir</button>
                    </div>
                </div>
                
                <div class="bulk-actions">
                    <div class="select-all">
                        <input type="checkbox" id="selectAllOffres" onchange="toggleAllCheckboxes('offres')">
                        <label for="selectAllOffres">Tout sélectionner</label>
                    </div>
                    <button class="btn-bulk btn-bulk-danger" onclick="deleteSelected('offres')">🗑️ Supprimer sélectionnés</button>
                    <button class="btn-bulk btn-bulk-danger-all" onclick="deleteAll('offres')">🔥 Supprimer tout</button>
                    <span class="selected-count" id="selectedCountOffres">0 sélectionné(s)</span>
                </div>
                
                <div class="table-container">
                    <h2>Toutes les offres de soutien en ligne</h2>
                    <table>
                        <thead>
                            <tr>
                                <th class="table-checkbox"><input type="checkbox" onchange="toggleAllCheckboxes('offres')"></th>
                                <th>#</th>
                                <th>Titre</th>
                                <th>Matière</th>
                                <th>Niveau</th>
                                <th>Durée</th>
                                <th>Modalité</th>
                                <th>Prix</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="allOffres"></tbody>
                    </table>
                </div>
            </div>

            <!-- ===== DEMANDES OFFRES EN LIGNE ===== -->
            <div id="section-demandes" style="display:none;">
                <div class="page-header">
                    <h1>📋 Gestion des demandes d'offres en ligne</h1>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button class="btn-export" onclick="window.location.href='export_excel_offre.php'" style="background:#28a745;color:white;">📊 Exporter Excel</button>
                        <button class="btn-export" onclick="loadDemandes()" style="background:#E8B94A;color:#1F3D34;">🔄 Rafraîchir</button>
                    </div>
                </div>
                
                <div class="bulk-actions">
                    <div class="select-all">
                        <input type="checkbox" id="selectAllDemandes" onchange="toggleAllCheckboxes('demandes')">
                        <label for="selectAllDemandes">Tout sélectionner</label>
                    </div>
                    <button class="btn-bulk btn-bulk-danger" onclick="deleteSelected('demandes')">🗑️ Supprimer sélectionnés</button>
                    <button class="btn-bulk btn-bulk-danger-all" onclick="deleteAll('demandes')">🔥 Supprimer tout</button>
                    <span class="selected-count" id="selectedCountDemandes">0 sélectionné(s)</span>
                </div>
                
                <div class="table-container">
                    <h2>Toutes les demandes de réservation</h2>
                    <table>
                        <thead>
                            <tr>
                                <th class="table-checkbox"><input type="checkbox" onchange="toggleAllCheckboxes('demandes')"></th>
                                <th>#</th>
                                <th>Offre</th>
                                <th>Client</th>
                                <th>Niveau</th>
                                <th>Téléphone</th>
                                <th>Date</th>
                                <th>Montant</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="allDemandes"></tbody>
                    </table>
                </div>
            </div>

            <!-- ===== GERER LES CAHIERS ===== -->
            <div id="section-cahiers" style="display:none;">
                <div class="page-header">
                    <h1>📖 Gestion des cahiers</h1>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button class="btn-export" onclick="openAddCahier()" style="background:#28a745;color:white;">➕ Ajouter un cahier</button>
                        <button class="btn-export" onclick="loadCahiers()" style="background:#E8B94A;color:#1F3D34;">🔄 Rafraîchir</button>
                    </div>
                </div>
                
                <div class="bulk-actions">
                    <div class="select-all">
                        <input type="checkbox" id="selectAllCahiers" onchange="toggleAllCheckboxes('cahiers')">
                        <label for="selectAllCahiers">Tout sélectionner</label>
                    </div>
                    <button class="btn-bulk btn-bulk-danger" onclick="deleteSelected('cahiers')">🗑️ Supprimer sélectionnés</button>
                    <button class="btn-bulk btn-bulk-danger-all" onclick="deleteAll('cahiers')">🔥 Supprimer tout</button>
                    <span class="selected-count" id="selectedCountCahiers">0 sélectionné(s)</span>
                </div>
                
                <div class="table-container">
                    <h2>Tous les cahiers disponibles</h2>
                    <table>
                        <thead>
                            <tr>
                                <th class="table-checkbox"><input type="checkbox" onchange="toggleAllCheckboxes('cahiers')"></th>
                                <th>#</th>
                                <th>Titre</th>
                                <th>Niveau</th>
                                <th>Prix</th>
                                <th>Points forts</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="allCahiers"></tbody>
                    </table>
                </div>
            </div>

            <!-- ===== STATISTIQUES ===== -->
            <div id="section-statistiques" style="display:none;">
                <div class="page-header">
                    <h1>📈 Statistiques</h1>
                </div>
                
                <div class="form-section">
                    <h2 style="margin-bottom:20px;">Mettre à jour les statistiques</h2>
                    <form id="statsForm" onsubmit="updateStats(event)">
                        <div class="form-group">
                            <label>Abonnés Instagram</label>
                            <input type="number" id="statsInstagram" value="42200">
                        </div>
                        <div class="form-group">
                            <label>Publications</label>
                            <input type="number" id="statsPublications" value="483">
                        </div>
                        <div class="form-group">
                            <label>Abonnés YouTube</label>
                            <input type="number" id="statsYoutube" value="15000">
                        </div>
                        <button type="submit" class="btn-primary">💾 Mettre à jour</button>
                    </form>
                </div>
            </div>

          
        </main>
    </div>

    <!-- ===== MODAL AJOUT/MODIFICATION OFFRE EN LIGNE ===== -->
    <div class="modal" id="offreModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeOffreModal()">&times;</button>
            <h2 id="offreModalTitle">💻 Ajouter une offre en ligne</h2>
            <form id="offreForm" onsubmit="saveOffre(event)">
                <input type="hidden" id="offreId" value="0">
                
                <div class="form-group">
                    <label>Titre de l'offre</label>
                    <input type="text" id="offreTitre" placeholder="Ex: Soutien en Maths 1Bac SM" required>
                </div>
                
                <div class="form-group">
                    <label>Matière</label>
                    <select id="offreMatiere">
                        <option value="Mathématiques">Mathématiques</option>
                        <option value="Physique-Chimie">Physique-Chimie</option>
                        <option value="SVT">SVT</option>
                        <option value="Français">Français</option>
                        <option value="Anglais">Anglais</option>
                        <option value="Autre">Autre</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Niveau</label>
                    <select id="offreNiveau">
                        <option value="1ère Bac SM">1ère Bac Sciences Mathématiques</option>
                        <option value="1ère Bac SVT">1ère Bac Sciences Expérimentales</option>
                        <option value="2ème Bac SM">2ème Bac Sciences Mathématiques</option>
                        <option value="2ème Bac SVT">2ème Bac Sciences Expérimentales</option>
                        <option value="Tous niveaux">Tous niveaux</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Durée</label>
                    <select id="offreDuree">
                        <option value="1 heure">1 heure</option>
                        <option value="1.5 heures">1h30</option>
                        <option value="2 heures" selected>2 heures</option>
                        <option value="2.5 heures">2h30</option>
                        <option value="3 heures">3 heures</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Modalité</label>
                    <select id="offreModalite">
                        <option value="En ligne (visio)">En ligne (visio)</option>
                        <option value="En ligne (WhatsApp)">En ligne (WhatsApp)</option>
                        <option value="En ligne (Google Meet)">En ligne (Google Meet)</option>
                        <option value="Mixte">Mixte</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Prix (DH)</label>
                    <input type="number" id="offrePrix" value="150" required>
                </div>
                
                <div class="form-group">
                    <label>URL de l'image (optionnel)</label>
                    <input type="text" id="offreImage" placeholder="uploads/votre-image.jpg" value="uploads/default-offre.jpg">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="offreDescription" placeholder="Description détaillée de l'offre..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Points forts (séparés par des points-virgules)</label>
                    <textarea id="offrePoints" placeholder="Soutien personnalisé;Suivi régulier;Exercices adaptés">Soutien personnalisé;Suivi régulier;Exercices adaptés au niveau</textarea>
                </div>
                
                <button type="submit" class="btn-primary">💾 Enregistrer</button>
                <button type="button" class="btn-secondary" onclick="closeOffreModal()" style="margin-left:10px;">Annuler</button>
            </form>
        </div>
    </div>

    <!-- ===== MODAL DETAIL DEMANDE ===== -->
    <div class="modal" id="demandeModal">
        <div class="modal-content" style="max-width:700px;">
            <button class="modal-close" onclick="closeDemandeModal()">&times;</button>
            <h2 id="demandeModalTitle">📋 Détail de la demande</h2>
            <div id="demandeDetails"></div>
            <form id="demandeForm" onsubmit="updateDemande(event)">
                <input type="hidden" id="demandeId" value="0">
                
                <div class="form-group">
                    <label>Statut</label>
                    <select id="demandeStatut">
                        <option value="en_attente">🟡 En attente</option>
                        <option value="confirmé">🟢 Confirmé</option>
                        <option value="annulé">🔴 Annulé</option>
                        <option value="terminé">✅ Terminé</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Notes (pour vous)</label>
                    <textarea id="demandeNotes" placeholder="Notes internes..."></textarea>
                </div>
                
                <button type="submit" class="btn-primary">💾 Mettre à jour</button>
                <button type="button" class="btn-secondary" onclick="closeDemandeModal()" style="margin-left:10px;">Fermer</button>
            </form>
        </div>
    </div>

    <!-- ===== MODAL AJOUT/MODIFICATION CAHIER ===== -->
    <div class="modal" id="cahierModal">
        <div class="modal-content">
            <button class="modal-close" onclick="closeModal()">&times;</button>
            <h2 id="modalTitle">📖 Ajouter un cahier</h2>
            <form id="cahierForm" onsubmit="saveCahier(event)">
                <input type="hidden" id="cahierId" value="0">
                
                <div class="form-group">
                    <label>Titre du cahier</label>
                    <input type="text" id="cahierTitre" placeholder="Ex: Cahier de Maths 1Bac SM" required>
                </div>
                
                <div class="form-group">
                    <label>Niveau</label>
                    <select id="cahierNiveau">
                        <option value="1Bac SM">1ère Bac Sciences Mathématiques</option>
                        <option value="1Bac SVT">1ère Bac Sciences Expérimentales</option>
                        <option value="2Bac SM">2ème Bac Sciences Mathématiques</option>
                        <option value="2Bac SVT">2ème Bac Sciences Expérimentales</option>
                        <option value="Tous niveaux">Tous niveaux</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea id="cahierDescription" placeholder="Description du cahier..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label>Prix (DH)</label>
                    <input type="number" id="cahierPrix" value="200" required>
                </div>
                
                <div class="form-group">
                    <label>Points forts (séparés par des points-virgules)</label>
                    <textarea id="cahierPoints" placeholder="Cours résumés;Exercices corrigés;Devoirs type Bac">Cours résumés par chapitre;Exercices type Bac corrigés;Devoirs surveillés avec solutions</textarea>
                </div>
                
                <button type="submit" class="btn-primary">💾 Enregistrer</button>
                <button type="button" class="btn-secondary" onclick="closeModal()" style="margin-left:10px;">Annuler</button>
            </form>
        </div>
    </div>

    <script>
        // ===== FONCTIONS ADMIN =====
        
        // Afficher une section
        function showSection(section) {
            document.querySelectorAll('[id^="section-"]').forEach(el => el.style.display = 'none');
            document.getElementById('section-' + section).style.display = 'block';
            
            document.querySelectorAll('.sidebar-menu a').forEach(el => el.classList.remove('active'));
            if (event && event.target) {
                event.target.closest('a').classList.add('active');
            }
            
            // Charger les données
            if (section === 'dashboard') loadDashboard();
            if (section === 'commandes') loadCommandes();
            if (section === 'offres') loadOffres();
            if (section === 'demandes') loadDemandes();
            if (section === 'cahiers') loadCahiers();
            if (section === 'messages') loadMessages();
        }

        // ===== DASHBOARD =====
        function loadDashboard() {
            fetch('admin.php?action=get_dashboard_stats')
                .then(response => response.json())
                .then(data => {
                    // Statistiques des commandes
                    document.getElementById('totalCommandes').textContent = data.totalCommandes || 0;
                    document.getElementById('commandesEnAttente').textContent = data.enAttente || 0;
                    document.getElementById('commandesConfirmees').textContent = data.confirmees || 0;
                    document.getElementById('chiffreAffaires').textContent = (data.caCommandes || 0) + ' DH';
                    
                    // Statistiques des demandes d'offres
                    document.getElementById('totalDemandes').textContent = data.totalDemandes || 0;
                    document.getElementById('demandesEnAttente').textContent = data.demandesEnAttente || 0;
                    document.getElementById('demandesConfirmees').textContent = data.demandesConfirmees || 0;
                    document.getElementById('demandesTerminees').textContent = data.demandesTerminees || 0;
                    document.getElementById('caOffres').textContent = (data.caOffres || 0) + ' DH';
                    
                    // Dernières commandes avec montant
                    const tbodyCmd = document.getElementById('lastCommandes');
                    tbodyCmd.innerHTML = '';
                    if (data.dernieresCommandes && data.dernieresCommandes.length > 0) {
                        data.dernieresCommandes.forEach((cmd, index) => {
                            const date = new Date(cmd.date_commande).toLocaleDateString('fr-FR');
                            const montant = cmd.cahier_prix || 200;
                            tbodyCmd.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td><strong>${cmd.nom}</strong></td>
                                    <td>${cmd.niveau}</td>
                                    <td>${cmd.mode}</td>
                                    <td>${date}</td>
                                    <td><strong>${montant} DH</strong></td>
                                    <td><span class="status-badge status-${cmd.status}">${cmd.status}</span></td>
                                </tr>
                            `;
                        });
                    } else {
                        tbodyCmd.innerHTML = `<tr><td colspan="7" class="no-data">Aucune commande pour le moment</td></tr>`;
                    }
                    
                    // Dernières demandes d'offres avec montant
                    const tbodyDem = document.getElementById('lastDemandes');
                    tbodyDem.innerHTML = '';
                    if (data.dernieresDemandes && data.dernieresDemandes.length > 0) {
                        data.dernieresDemandes.forEach((d, index) => {
                            const date = new Date(d.date_demande).toLocaleDateString('fr-FR');
                            const statutClass = {
                                'en_attente': 'status-demandes-en_attente',
                                'confirmé': 'status-demandes-confirmé',
                                'annulé': 'status-demandes-annulé',
                                'terminé': 'status-demandes-terminé'
                            }[d.statut] || 'status-demandes-en_attente';
                            
                            const statutLabel = {
                                'en_attente': '🟡 En attente',
                                'confirmé': '🟢 Confirmé',
                                'annulé': '🔴 Annulé',
                                'terminé': '✅ Terminé'
                            }[d.statut] || d.statut;
                            
                            const offreNom = d.offre_nom || d.offre_titre || 'Offre inconnue';
                            const montant = d.offre_prix || 150;
                            
                            tbodyDem.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td><strong>${offreNom}</strong></td>
                                    <td>${d.nom}</td>
                                    <td>${d.niveau}</td>
                                    <td>${date}</td>
                                    <td><strong>${montant} DH</strong></td>
                                    <td><span class="status-badge ${statutClass}">${statutLabel}</span></td>
                                </tr>
                            `;
                        });
                    } else {
                        tbodyDem.innerHTML = `<tr><td colspan="7" class="no-data">Aucune demande d'offre pour le moment</td></tr>`;
                    }
                    
                    document.getElementById('currentDate').textContent = new Date().toLocaleDateString('fr-FR', {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                        year: 'numeric'
                    });
                })
                .catch(error => console.error('Erreur:', error));
        }

        // ===== COMMANDES =====
        function loadCommandes() {
            fetch('admin.php?action=get_commandes')
                .then(response => response.json())
                .then(commandes => {
                    const tbody = document.getElementById('allCommandes');
                    tbody.innerHTML = '';
                    let totalCA = 0;
                    
                    if (commandes && commandes.length > 0) {
                        commandes.forEach((cmd, index) => {
                            const date = new Date(cmd.date_commande).toLocaleDateString('fr-FR');
                            const montant = cmd.cahier_prix || 200;
                            
                            if (cmd.status === 'confirmé' || cmd.status === 'expédié') {
                                totalCA += montant;
                            }
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td class="table-checkbox">
                                        <input type="checkbox" class="row-checkbox" value="${cmd.id}" onchange="updateSelectedCount('commandes')">
                                    </td>
                                    <td>${index + 1}</td>
                                    <td><strong>${cmd.nom}</strong></td>
                                    <td>${cmd.niveau}</td>
                                    <td>${cmd.mode}</td>
                                    <td>${cmd.telephone}</td>
                                    <td>${date}</td>
                                    <td><strong>${montant} DH</strong></td>
                                    <td><span class="status-badge status-${cmd.status}">${cmd.status}</span></td>
                                    <td>
                                        <button class="action-btn btn-success" onclick="updateStatus(${cmd.id}, 'confirmé')">✅</button>
                                        <button class="action-btn btn-warning" onclick="updateStatus(${cmd.id}, 'expédié')">📦</button>
                                        <button class="action-btn btn-danger" onclick="updateStatus(${cmd.id}, 'annulé')">❌</button>
                                        <button class="action-btn btn-danger" onclick="deleteCommande(${cmd.id})" style="background:#dc3545;color:white;">🗑️</button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="10" class="no-data">Aucune commande enregistrée</td></tr>`;
                    }
                    
                    document.getElementById('totalCA').textContent = totalCA + ' DH';
                    updateSelectedCount('commandes');
                })
                .catch(error => console.error('Erreur:', error));
        }

        function updateStatus(id, status) {
            if (!confirm(`Changer le statut de la commande #${id} en "${status}" ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            formData.append('status', status);
            
            fetch('admin.php?action=update_status', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadCommandes();
                    loadDashboard();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function deleteCommande(id) {
            if (!confirm(`Supprimer la commande #${id} définitivement ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('admin.php?action=delete_commande', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadCommandes();
                    loadDashboard();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function exportCommandes() {
            window.location.href = 'export_commandes.php';
        }

        // ===== OFFRES EN LIGNE =====
        function loadOffres() {
            fetch('admin.php?action=get_offres')
                .then(response => response.json())
                .then(offres => {
                    const tbody = document.getElementById('allOffres');
                    tbody.innerHTML = '';
                    let totalCAOffres = 0;
                    
                    if (offres && offres.length > 0) {
                        offres.forEach((offre, index) => {
                            totalCAOffres += offre.prix || 0;
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td class="table-checkbox">
                                        <input type="checkbox" class="row-checkbox" value="${offre.id}" onchange="updateSelectedCount('offres')">
                                    </td>
                                    <td>${index + 1}</td>
                                    <td><strong>${offre.titre}</strong></td>
                                    <td>${offre.matiere || 'Mathématiques'}</td>
                                    <td>${offre.niveau || 'Non défini'}</td>
                                    <td>${offre.duree || '2h'}</td>
                                    <td>${offre.modalite || 'En ligne'}</td>
                                    <td><strong>${offre.prix} DH</strong></td>
                                    <td>
                                        <button class="btn-edit" onclick="editOffre(${offre.id})">✏️ Modifier</button>
                                        <button class="action-btn btn-danger" onclick="deleteOffre(${offre.id})">🗑️</button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="9" class="no-data">Aucune offre disponible. Ajoutez-en une !</td></tr>`;
                    }
                    
                    document.getElementById('totalCAOffres').textContent = totalCAOffres + ' DH';
                    updateSelectedCount('offres');
                })
                .catch(error => console.error('Erreur:', error));
        }

        function openAddOffre() {
            document.getElementById('offreModalTitle').textContent = '💻 Ajouter une offre en ligne';
            document.getElementById('offreId').value = 0;
            document.getElementById('offreTitre').value = '';
            document.getElementById('offreMatiere').value = 'Mathématiques';
            document.getElementById('offreNiveau').value = '1ère Bac SM';
            document.getElementById('offreDuree').value = '2 heures';
            document.getElementById('offreModalite').value = 'En ligne (visio)';
            document.getElementById('offreDescription').value = '';
            document.getElementById('offrePrix').value = 150;
            document.getElementById('offreImage').value = 'uploads/default-offre.jpg';
            document.getElementById('offrePoints').value = 'Soutien personnalisé;Suivi régulier;Exercices adaptés au niveau';
            document.getElementById('offreModal').classList.add('active');
        }

        function editOffre(id) {
            fetch(`admin.php?action=get_offre&id=${id}`)
                .then(response => response.json())
                .then(offre => {
                    if (offre) {
                        document.getElementById('offreModalTitle').textContent = '✏️ Modifier l\'offre';
                        document.getElementById('offreId').value = offre.id;
                        document.getElementById('offreTitre').value = offre.titre || '';
                        document.getElementById('offreMatiere').value = offre.matiere || 'Mathématiques';
                        document.getElementById('offreNiveau').value = offre.niveau || '1ère Bac SM';
                        document.getElementById('offreDuree').value = offre.duree || '2 heures';
                        document.getElementById('offreModalite').value = offre.modalite || 'En ligne (visio)';
                        document.getElementById('offreDescription').value = offre.description || '';
                        document.getElementById('offrePrix').value = offre.prix || 150;
                        document.getElementById('offreImage').value = offre.image_url || 'uploads/default-offre.jpg';
                        document.getElementById('offrePoints').value = offre.points || '';
                        document.getElementById('offreModal').classList.add('active');
                    }
                })
                .catch(error => console.error('Erreur:', error));
        }

        function saveOffre(e) {
            e.preventDefault();
            const id = document.getElementById('offreId').value;
            const formData = new FormData();
            formData.append('id', id);
            formData.append('titre', document.getElementById('offreTitre').value);
            formData.append('matiere', document.getElementById('offreMatiere').value);
            formData.append('niveau', document.getElementById('offreNiveau').value);
            formData.append('duree', document.getElementById('offreDuree').value);
            formData.append('modalite', document.getElementById('offreModalite').value);
            formData.append('description', document.getElementById('offreDescription').value);
            formData.append('prix', document.getElementById('offrePrix').value);
            formData.append('image_url', document.getElementById('offreImage').value);
            formData.append('points', document.getElementById('offrePoints').value);

            const action = id > 0 ? 'update_offre' : 'add_offre';
            
            fetch(`admin.php?action=${action}`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(id > 0 ? '✅ Offre modifiée avec succès !' : '✅ Offre ajoutée avec succès !');
                    closeOffreModal();
                    loadOffres();
                } else {
                    alert('❌ Erreur: ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                alert('❌ Erreur: ' + error);
            });
        }

        function deleteOffre(id) {
            if (!confirm(`Supprimer cette offre définitivement ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('admin.php?action=delete_offre', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadOffres();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function closeOffreModal() {
            document.getElementById('offreModal').classList.remove('active');
        }

        // Fermer le modal en cliquant en dehors
        document.getElementById('offreModal').addEventListener('click', function(e) {
            if (e.target === this) closeOffreModal();
        });

        // ===== DEMANDES OFFRES EN LIGNE =====
        function loadDemandes() {
            fetch('admin.php?action=get_demandes')
                .then(response => response.json())
                .then(demandes => {
                    const tbody = document.getElementById('allDemandes');
                    tbody.innerHTML = '';
                    let totalCA = 0;
                    
                    if (demandes && demandes.length > 0) {
                        demandes.forEach((d, index) => {
                            const date = new Date(d.date_demande).toLocaleDateString('fr-FR');
                            const statutClass = {
                                'en_attente': 'status-demandes-en_attente',
                                'confirmé': 'status-demandes-confirmé',
                                'annulé': 'status-demandes-annulé',
                                'terminé': 'status-demandes-terminé'
                            }[d.statut] || 'status-demandes-en_attente';
                            
                            const statutLabel = {
                                'en_attente': '🟡 En attente',
                                'confirmé': '🟢 Confirmé',
                                'annulé': '🔴 Annulé',
                                'terminé': '✅ Terminé'
                            }[d.statut] || d.statut;
                            
                            const offreNom = d.offre_nom || d.offre_titre || 'Offre inconnue';
                            const montant = d.offre_prix || 150;
                            
                            if (d.statut === 'confirmé' || d.statut === 'terminé') {
                                totalCA += montant;
                            }
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td class="table-checkbox">
                                        <input type="checkbox" class="row-checkbox" value="${d.id}" onchange="updateSelectedCount('demandes')">
                                    </td>
                                    <td>${index + 1}</td>
                                    <td><strong>${offreNom}</strong><br><small style="color:#999;">${d.offre_matiere || ''}</small></td>
                                    <td><strong>${d.nom}</strong></td>
                                    <td>${d.niveau}</td>
                                    <td>${d.telephone}</td>
                                    <td>${date}</td>
                                    <td><strong>${montant} DH</strong></td>
                                    <td><span class="status-badge ${statutClass}">${statutLabel}</span></td>
                                    <td>
                                        <button class="btn-view" onclick="viewDemande(${d.id})">👁️ Voir</button>
                                        <button class="action-btn btn-danger" onclick="deleteDemande(${d.id})">🗑️</button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="10" class="no-data">Aucune demande enregistrée</td></tr>`;
                    }
                    
                    document.getElementById('totalCADemandes').textContent = totalCA + ' DH';
                    updateSelectedCount('demandes');
                })
                .catch(error => console.error('Erreur:', error));
        }

        function viewDemande(id) {
            fetch('admin.php?action=get_demandes')
                .then(response => response.json())
                .then(demandes => {
                    const d = demandes.find(item => item.id == id);
                    if (d) {
                        document.getElementById('demandeId').value = d.id;
                        document.getElementById('demandeStatut').value = d.statut || 'en_attente';
                        document.getElementById('demandeNotes').value = d.notes_admin || '';
                        
                        const date = new Date(d.date_demande).toLocaleString('fr-FR');
                        const statutLabel = {
                            'en_attente': '🟡 En attente',
                            'confirmé': '🟢 Confirmé',
                            'annulé': '🔴 Annulé',
                            'terminé': '✅ Terminé'
                        }[d.statut] || d.statut;
                        
                        document.getElementById('demandeDetails').innerHTML = `
                            <div class="demande-details">
                                <p><strong>👤 Nom :</strong> ${d.nom}</p>
                                <p><strong>📚 Niveau :</strong> ${d.niveau}</p>
                                <p><strong>📱 Téléphone :</strong> ${d.telephone}</p>
                                <p><strong>📅 Date :</strong> ${date}</p>
                                <p><strong>⏱ Durée :</strong> ${d.offre_duree || 'Non spécifiée'}</p>
                                <p><strong>📍 Modalité :</strong> ${d.offre_modalite || 'Non spécifiée'}</p>
                                <p><strong>💰 Prix :</strong> ${d.offre_prix} DH</p>
                                <p><strong>📝 Offre :</strong> ${d.offre_titre || d.offre_nom || 'Inconnue'}</p>
                                <p><strong>📋 Matière :</strong> ${d.offre_matiere || 'Non spécifiée'}</p>
                                <p><strong>📅 Disponibilités :</strong> ${d.disponibilites || 'Non spécifiées'}</p>
                                <p><strong>💬 Message :</strong> ${d.message || 'Aucun message'}</p>
                                <p><strong>📊 Statut :</strong> <span class="status-badge ${d.statut === 'en_attente' ? 'status-demandes-en_attente' : d.statut === 'confirmé' ? 'status-demandes-confirmé' : d.statut === 'annulé' ? 'status-demandes-annulé' : 'status-demandes-terminé'}">${statutLabel}</span></p>
                                ${d.date_traitement ? `<p><strong>📅 Traité le :</strong> ${new Date(d.date_traitement).toLocaleString('fr-FR')}</p>` : ''}
                                ${d.notes_admin ? `<p><strong>📝 Notes :</strong> ${d.notes_admin}</p>` : ''}
                            </div>
                        `;
                        
                        document.getElementById('demandeModalTitle').textContent = `📋 Demande #${d.id} - ${d.nom}`;
                        document.getElementById('demandeModal').classList.add('active');
                    }
                })
                .catch(error => console.error('Erreur:', error));
        }

        function updateDemande(e) {
            e.preventDefault();
            const id = document.getElementById('demandeId').value;
            const formData = new FormData();
            formData.append('id', id);
            formData.append('statut', document.getElementById('demandeStatut').value);
            formData.append('notes', document.getElementById('demandeNotes').value);
            
            fetch('admin.php?action=update_demande_status', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Demande mise à jour avec succès !');
                    closeDemandeModal();
                    loadDemandes();
                    loadDashboard();
                } else {
                    alert('❌ Erreur lors de la mise à jour');
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function deleteDemande(id) {
            if (!confirm(`Supprimer cette demande définitivement ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('admin.php?action=delete_demande', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadDemandes();
                    loadDashboard();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function exportDemandesExcel() {
            window.location.href = 'admin.php?action=export_demandes_excel';
        }

        function closeDemandeModal() {
            document.getElementById('demandeModal').classList.remove('active');
        }

        // Fermer le modal en cliquant en dehors
        document.getElementById('demandeModal').addEventListener('click', function(e) {
            if (e.target === this) closeDemandeModal();
        });

        // ===== CAHIERS =====
        function loadCahiers() {
            fetch('admin.php?action=get_cahiers')
                .then(response => response.json())
                .then(cahiers => {
                    const tbody = document.getElementById('allCahiers');
                    tbody.innerHTML = '';
                    if (cahiers && cahiers.length > 0) {
                        cahiers.forEach((cahier, index) => {
                            const points = cahier.points ? cahier.points.split(';').slice(0, 2).join('; ') : '';
                            tbody.innerHTML += `
                                <tr>
                                    <td class="table-checkbox">
                                        <input type="checkbox" class="row-checkbox" value="${cahier.id}" onchange="updateSelectedCount('cahiers')">
                                    </td>
                                    <td>${index + 1}</td>
                                    <td><strong>${cahier.titre}</strong></td>
                                    <td>${cahier.niveau || 'Non défini'}</td>
                                    <td>${cahier.prix} DH</td>
                                    <td style="max-width:200px;font-size:0.85rem;">${points}</td>
                                    <td>
                                        <button class="btn-edit" onclick="editCahier(${cahier.id})">✏️ Modifier</button>
                                        <button class="action-btn btn-danger" onclick="deleteCahier(${cahier.id})">🗑️</button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="7" class="no-data">Aucun cahier disponible. Ajoutez-en un !</td></tr>`;
                    }
                    updateSelectedCount('cahiers');
                })
                .catch(error => console.error('Erreur:', error));
        }

        function openAddCahier() {
            document.getElementById('modalTitle').textContent = '📖 Ajouter un cahier';
            document.getElementById('cahierId').value = 0;
            document.getElementById('cahierTitre').value = '';
            document.getElementById('cahierNiveau').value = '1Bac SM';
            document.getElementById('cahierDescription').value = '';
            document.getElementById('cahierPrix').value = 200;
            document.getElementById('cahierPoints').value = 'Cours résumés par chapitre;Exercices type Bac corrigés;Devoirs surveillés avec solutions';
            document.getElementById('cahierModal').classList.add('active');
        }

        function editCahier(id) {
            fetch(`admin.php?action=get_cahier&id=${id}`)
                .then(response => response.json())
                .then(cahier => {
                    if (cahier) {
                        document.getElementById('modalTitle').textContent = '✏️ Modifier le cahier';
                        document.getElementById('cahierId').value = cahier.id;
                        document.getElementById('cahierTitre').value = cahier.titre || '';
                        document.getElementById('cahierNiveau').value = cahier.niveau || '1Bac SM';
                        document.getElementById('cahierDescription').value = cahier.description || '';
                        document.getElementById('cahierPrix').value = cahier.prix || 200;
                        document.getElementById('cahierPoints').value = cahier.points || '';
                        document.getElementById('cahierModal').classList.add('active');
                    }
                })
                .catch(error => console.error('Erreur:', error));
        }

        function saveCahier(e) {
            e.preventDefault();
            const id = document.getElementById('cahierId').value;
            const formData = new FormData();
            formData.append('id', id);
            formData.append('titre', document.getElementById('cahierTitre').value);
            formData.append('niveau', document.getElementById('cahierNiveau').value);
            formData.append('description', document.getElementById('cahierDescription').value);
            formData.append('prix', document.getElementById('cahierPrix').value);
            formData.append('points', document.getElementById('cahierPoints').value);

            const action = id > 0 ? 'update_cahier' : 'add_cahier';
            
            fetch(`admin.php?action=${action}`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(id > 0 ? '✅ Cahier modifié avec succès !' : '✅ Cahier ajouté avec succès !');
                    closeModal();
                    loadCahiers();
                } else {
                    alert('❌ Erreur lors de l\'enregistrement: ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                alert('❌ Erreur: ' + error);
            });
        }

        function deleteCahier(id) {
            if (!confirm(`Supprimer ce cahier définitivement ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('admin.php?action=delete_cahier', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadCahiers();
                }
            })
            .catch(error => console.error('Erreur:', error));
        }

        function closeModal() {
            document.getElementById('cahierModal').classList.remove('active');
        }

        // Fermer le modal en cliquant en dehors
        document.getElementById('cahierModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        // ===== MESSAGES =====
        function loadMessages() {
            fetch('admin.php?action=get_messages')
                .then(response => response.json())
                .then(messages => {
                    const tbody = document.getElementById('messagesList');
                    tbody.innerHTML = '';
                    if (messages && messages.length > 0) {
                        messages.forEach((msg, index) => {
                            const date = new Date(msg.date_message).toLocaleDateString('fr-FR');
                            tbody.innerHTML += `
                                <tr>
                                    <td class="table-checkbox">
                                        <input type="checkbox" class="row-checkbox" value="${msg.id}" onchange="updateSelectedCount('messages')">
                                    </td>
                                    <td>${index + 1}</td>
                                    <td><strong>${msg.nom}</strong></td>
                                    <td>${msg.email}</td>
                                    <td style="max-width:300px;word-wrap:break-word;">${msg.message}</td>
                                    <td>${date}</td>
                                    <td>
                                        <button class="action-btn btn-danger" onclick="deleteMessage(${msg.id})">🗑️</button>
                                    </td>
                                </tr>
                            `;
                        });
                    } else {
                        tbody.innerHTML = `<tr><td colspan="7" class="no-data">Aucun message</td></tr>`;
                    }
                    updateSelectedCount('messages');
                })
                .catch(error => console.error('Erreur:', error));
        }

        function deleteMessage(id) {
            if (!confirm(`Supprimer ce message ?`)) return;
            
            const formData = new FormData();
            formData.append('id', id);
            
            fetch('admin.php?action=delete_message', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) loadMessages();
            })
            .catch(error => console.error('Erreur:', error));
        }

        // ===== FONCTIONS DE SUPPRESSION GROUPÉE =====

        // Basculer toutes les cases à cocher
        function toggleAllCheckboxes(section) {
            const checkboxes = document.querySelectorAll(`#section-${section} .row-checkbox`);
            const selectAll = document.getElementById(`selectAll${section.charAt(0).toUpperCase() + section.slice(1)}`);
            if (selectAll) {
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
                updateSelectedCount(section);
            }
        }

        // Mettre à jour le compteur de sélection
        function updateSelectedCount(section) {
            const checkboxes = document.querySelectorAll(`#section-${section} .row-checkbox`);
            const selected = document.querySelectorAll(`#section-${section} .row-checkbox:checked`);
            const countSpan = document.getElementById(`selectedCount${section.charAt(0).toUpperCase() + section.slice(1)}`);
            if (countSpan) {
                countSpan.textContent = `${selected.length} sélectionné(s) sur ${checkboxes.length}`;
            }
        }

        // Supprimer les éléments sélectionnés
        function deleteSelected(section) {
            const checkboxes = document.querySelectorAll(`#section-${section} .row-checkbox:checked`);
            if (checkboxes.length === 0) {
                alert('⚠️ Veuillez sélectionner au moins un élément à supprimer.');
                return;
            }
            
            if (!confirm(`⚠️ Êtes-vous sûr de vouloir supprimer ${checkboxes.length} élément(s) sélectionné(s) ? Cette action est irréversible !`)) {
                return;
            }
            
            const ids = Array.from(checkboxes).map(cb => parseInt(cb.value));
            const formData = new FormData();
            formData.append('ids', JSON.stringify(ids));
            
            fetch(`admin.php?action=delete_selected_${section}`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`✅ ${data.count} élément(s) supprimé(s) avec succès !`);
                    loadSection(section);
                } else {
                    alert('❌ Erreur: ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                alert('❌ Erreur: ' + error);
            });
        }

        // Supprimer tous les éléments
        function deleteAll(section) {
            if (!confirm(`⚠️⚠️⚠️ Êtes-vous SÛR de vouloir supprimer TOUS les éléments de cette section ? Cette action est irréversible !`)) {
                return;
            }
            
            if (!confirm(`⚠️⚠️ DERNIER AVERTISSEMENT : Toutes les données de la section "${section}" seront PERDUES définitivement. Continuer ?`)) {
                return;
            }
            
            fetch(`admin.php?action=delete_all_${section}`, {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(`✅ ${data.count} élément(s) supprimé(s) avec succès !`);
                    loadSection(section);
                } else {
                    alert('❌ Erreur: ' + (data.error || 'Erreur inconnue'));
                }
            })
            .catch(error => {
                alert('❌ Erreur: ' + error);
            });
        }

        // Recharger une section spécifique
        function loadSection(section) {
            switch(section) {
                case 'commandes':
                    loadCommandes();
                    break;
                case 'offres':
                    loadOffres();
                    break;
                case 'demandes':
                    loadDemandes();
                    break;
                case 'cahiers':
                    loadCahiers();
                    break;
                case 'messages':
                    loadMessages();
                    break;
                default:
                    console.warn('Section inconnue:', section);
            }
        }

        // ===== STATISTIQUES =====
        function updateStats(e) {
            e.preventDefault();
            const formData = new FormData();
            formData.append('instagram', document.getElementById('statsInstagram').value);
            formData.append('publications', document.getElementById('statsPublications').value);
            formData.append('youtube', document.getElementById('statsYoutube').value);
            
            fetch('admin.php?action=update_stats', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('✅ Statistiques mises à jour avec succès !');
                } else {
                    alert('❌ Erreur lors de la mise à jour');
                }
            })
            .catch(error => {
                alert('❌ Erreur: ' + error);
            });
        }

        // ===== INIT =====
        document.addEventListener('DOMContentLoaded', function() {
            loadDashboard();
        });
    </script>

<?php endif; ?>

</body>
</html>