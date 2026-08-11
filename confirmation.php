<?php
// confirmation.php (RACINE)
require_once 'config/database.php';
// Détection de la langue

$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;
// Récupérer les données de la commande
$nom = $_GET['nom'] ?? 'Client';
$niveau = $_GET['niveau'] ?? 'Non spécifié';
$mode = $_GET['mode'] ?? 'Non spécifié';
$telephone = $_GET['telephone'] ?? 'Non spécifié';
$id = intval($_GET['id'] ?? 0);
$cahier_titre = $_GET['cahier'] ?? 'Cahier de maths';
$paiement = $_GET['paiement'] ?? 'avant_envoi';

// Récupérer le prix du cahier
$sql = "SELECT prix_cahier FROM statistiques LIMIT 1";
$result = $conn->query($sql);
$stats = $result->fetch_assoc();
$prix = $stats['prix_cahier'] ?? 200;

// Marquer la commande comme "en attente"
if ($id > 0) {
    $sql_update = "UPDATE commandes SET status = 'en attente' WHERE id = $id";
    $conn->query($sql_update);
}

// Numéro WhatsApp
$whatsapp_number = '0778737771';

// Message de paiement
$paiement_text = ($paiement == 'avant_envoi') ? '💳 Avant l\'envoi (virement bancaire ou CashPlus)' : '💳 Avant l\'envoi (virement bancaire ou CashPlus)';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✅ Commande confirmée - Prof. Essbai</title>
    <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@400;700&family=Work+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Work Sans', sans-serif;
            background: #FBF8F0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .confirmation-container {
            background: white;
            max-width: 600px;
            width: 100%;
            padding: 50px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(31, 61, 52, 0.15);
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .confirmation-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #E8B94A, #C6503F, #E8B94A);
        }
        
        .check-icon {
            width: 80px;
            height: 80px;
            background: #d4edda;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: #28a745;
            animation: popIn 0.5s ease;
        }
        
        @keyframes popIn {
            0% { transform: scale(0); opacity: 0; }
            70% { transform: scale(1.1); }
            100% { transform: scale(1); opacity: 1; }
        }
        
        h1 {
            font-family: 'Kalam', cursive;
            font-size: 2rem;
            color: #1F3D34;
            margin-bottom: 10px;
        }
        
        .subtitle {
            color: #666;
            font-size: 1rem;
            margin-bottom: 30px;
        }
        
        .order-details {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin: 25px 0;
            text-align: left;
        }
        
        .order-details h3 {
            color: #1F3D34;
            margin-bottom: 15px;
            font-size: 1rem;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .detail-label {
            color: #666;
            font-weight: 500;
        }
        
        .detail-value {
            color: #1F3D34;
            font-weight: 600;
        }
        
        .detail-value.prix {
            color: #E8B94A;
            font-size: 1.2rem;
        }
        
        .detail-value.paiement {
            color: #4CAF50;
            font-weight: 700;
        }
        
        .whatsapp-btn {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: #25D366;
            color: white;
            padding: 14px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
            margin-top: 10px;
        }
        
        .whatsapp-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.3);
        }
        
        .whatsapp-btn svg {
            width: 24px;
            height: 24px;
            fill: white;
        }
        
        .btn-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .btn-secondary {
            display: inline-block;
            background: #1F3D34;
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-secondary:hover {
            background: #152D26;
            transform: translateY(-2px);
        }
        
        .btn-outline {
            display: inline-block;
            background: transparent;
            color: #1F3D34;
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            border: 2px solid #1F3D34;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: #1F3D34;
            color: white;
        }
        
        .note {
            color: #999;
            font-size: 0.85rem;
            margin-top: 25px;
            line-height: 1.6;
        }
        
        .status-badge {
            display: inline-block;
            background: #FFF3CD;
            color: #856404;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .payment-info-box {
            background: #FFF3CD;
            border-radius: 12px;
            padding: 15px;
            margin: 20px 0;
            border-left: 4px solid #FF9800;
            text-align: left;
        }
        
        .payment-info-box strong {
            color: #856404;
        }
        
        @media (max-width: 480px) {
            .confirmation-container {
                padding: 30px 20px;
            }
            .detail-row {
                flex-direction: column;
                gap: 4px;
            }
            .btn-group {
                flex-direction: column;
            }
            .btn-group a {
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="check-icon">✅</div>
        
        <h1>Commande confirmée !</h1>
        <p class="subtitle">Votre commande a bien été enregistrée</p>
        
        <span class="status-badge">⏳ En attente de confirmation</span>
        
        <div class="order-details">
            <h3>📋 Détails de la commande</h3>
            
            <div class="detail-row">
                <span class="detail-label">📖 Cahier</span>
                <span class="detail-value"><?= htmlspecialchars($cahier_titre) ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">👤 Client</span>
                <span class="detail-value"><?= htmlspecialchars($nom) ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">📚 Niveau</span>
                <span class="detail-value"><?= htmlspecialchars($niveau) ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">📦 Mode de réception</span>
                <span class="detail-value"><?= htmlspecialchars($mode) ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">📱 Téléphone</span>
                <span class="detail-value"><?= htmlspecialchars($telephone) ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">💰 Prix</span>
                <span class="detail-value prix"><?= $prix ?> DH</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">💳 Paiement</span>
                <span class="detail-value paiement">Avant l'envoi (virement bancaire ou CashPlus)</span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">📅 Date</span>
                <span class="detail-value"><?= date('d/m/Y à H:i') ?></span>
            </div>
            
            <div class="detail-row">
                <span class="detail-label">🆔 Référence</span>
                <span class="detail-value">#<?= str_pad($id, 5, '0', STR_PAD_LEFT) ?></span>
            </div>
        </div>

        <div class="payment-info-box">
            💳 <strong>Information de paiement :</strong><br>
            Le paiement se fait <strong>avant l'envoi</strong> par virement bancaire ou CashPlus. 
            Vous recevrez les coordonnées bancaires après confirmation de votre commande.
        </div>
        
        <p style="color:#666;margin-bottom:10px;">
            <strong>Prochaine étape :</strong> Confirmez votre commande sur WhatsApp
        </p>
        
        <div class="btn-group">
            <a href="https://wa.me/<?= $whatsapp_number ?>?text=Bonjour%20Prof%20Essbai%2C%20je%20souhaite%20confirmer%20ma%20commande%20%23<?= str_pad($id, 5, '0', STR_PAD_LEFT) ?>%20(<?= urlencode($nom) ?>)%20pour%20le%20cahier%20de%20maths%20(<?= $prix ?>%20DH).%0A%0A💳%20Paiement%20:%20Avant%20l'envoi%20(virement%20bancaire%20ou%20CashPlus)" 
               class="whatsapp-btn" 
               target="_blank">
                <svg viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                Confirmer sur WhatsApp
            </a>
        </div>
        
        <div class="btn-group" style="margin-top:10px;">
            <a href="index.php" class="btn-secondary">🏠 Retour à l'accueil</a>
            <a href="cahier.php" class="btn-outline">📖 Voir les cahiers</a>
        </div>
        
        <p class="note">
            💡 Un message WhatsApp sera envoyé automatiquement au professeur.<br>
            Vous recevrez une confirmation sous 24h avec les coordonnées bancaires.<br>
            <strong>💳 Paiement :</strong> Virement bancaire ou CashPlus avant l'envoi.
        </p>
    </div>
</body>
</html>