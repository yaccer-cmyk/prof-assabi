<?php
// cahier.php - Page affichant tous les cahiers disponibles avec formulaire de commande
require_once 'config/database.php';
// Détection de la langue

$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;

// Récupérer tous les cahiers de la base de données
$sql = "SELECT * FROM cahier ORDER BY id DESC";
$result = $conn->query($sql);

$cahiers = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $cahiers[] = $row;
    }
}

// Si aucun cahier n'existe, créer un cahier par défaut
if (empty($cahiers)) {
    $sql_insert = "INSERT INTO cahier (titre, description, prix, niveau, points) VALUES 
                   ('Cahier de Maths 1Bac Sciences Mathématiques', 
                   'Cours et exercices et devoirs corrigés - Collection 2025-2024',
                   200,
                   '1Bac SM',
                   'Cours résumés par chapitre;Exercices type Bac corrigés;Devoirs surveillés avec solutions;Préparation aux examens')";
    $conn->query($sql_insert);
    
    $result = $conn->query("SELECT * FROM cahier LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $cahiers[] = $result->fetch_assoc();
    }
}

// Récupérer les statistiques pour afficher les prix
$sql_stats = "SELECT * FROM statistiques LIMIT 1";
$result_stats = $conn->query($sql_stats);
$stats = $result_stats->fetch_assoc();
if (!$stats) {
    $stats = ['prix_cahier' => 200];
}

// Numéro WhatsApp du professeur
$whatsapp_number = '0778737771';

// Récupérer le cahier sélectionné pour la commande (depuis GET)
$selected_cahier_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$selected_cahier = null;
if ($selected_cahier_id > 0) {
    foreach ($cahiers as $c) {
        if ($c['id'] == $selected_cahier_id) {
            $selected_cahier = $c;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 Cahiers disponibles - Prof. Essbai</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@400;700&family=Work+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --chalk-green: #1F3D34;
            --chalk-green-dark: #152D26;
            --chalk-white: #F5F3EC;
            --paper: #FBF8F0;
            --grid-line: rgba(31, 61, 52, 0.10);
            --grid-line-dark: rgba(245, 243, 236, 0.14);
            --chalk-yellow: #E8B94A;
            --chalk-red: #C6503F;
            --ink: #1F3D34;
            --muted: rgba(31, 61, 52, 0.62);
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        
        body {
            font-family: 'Work Sans', sans-serif;
            color: var(--ink);
            background: var(--paper);
            -webkit-font-smoothing: antialiased;
        }
        
        .wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }
        
        /* Navigation */
        nav {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(31, 61, 52, 0.94);
            backdrop-filter: blur(6px);
            border-bottom: 1px solid rgba(245, 243, 236, 0.12);
        }
        
        nav .wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            height: 64px;
        }
        
        .brand {
            color: var(--chalk-white);
            font-family: 'Kalam', cursive;
            font-weight: 700;
            font-size: 1.35rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .brand .dot {
            color: var(--chalk-yellow);
        }
        
        .navlinks {
            display: flex;
            gap: 28px;
        }
        
        .navlinks a {
            color: rgba(245, 243, 236, 0.78);
            font-size: 0.92rem;
            font-weight: 500;
            transition: color .15s;
            text-decoration: none;
        }
        
        .navlinks a:hover {
            color: var(--chalk-yellow);
        }
        
        .nav-cta {
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark)!important;
            padding: 9px 18px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.88rem;
            text-decoration: none;
        }
        
        @media(max-width:720px) {
            .navlinks {
                display: none;
            }
        }
        
        /* Page Header */
        .page-header {
            padding: 60px 0 40px;
            background: linear-gradient(135deg, var(--chalk-green), var(--chalk-green-dark));
            color: var(--chalk-white);
        }
        
        .page-header h1 {
            font-family: 'Kalam', cursive;
            font-size: 2.8rem;
            margin-bottom: 10px;
        }
        
        .page-header p {
            color: rgba(245, 243, 236, 0.7);
            font-size: 1.1rem;
        }
        
        .breadcrumb {
            display: flex;
            gap: 8px;
            font-size: 0.85rem;
            color: rgba(245, 243, 236, 0.5);
            margin-top: 12px;
        }
        
        .breadcrumb a {
            color: var(--chalk-yellow);
            text-decoration: none;
        }
        
        /* Layout principal */
        .cahier-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 40px 0 60px;
        }
        
        @media (max-width: 900px) {
            .cahier-layout {
                grid-template-columns: 1fr;
            }
        }
        
        /* ===== SECTION CAHIERS ===== */
        .cahier-grid {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .cahier-grid-title {
            font-family: 'Kalam', cursive;
            font-size: 1.5rem;
            color: var(--chalk-green);
            margin-bottom: 10px;
        }
        
        .cahier-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            cursor: pointer;
            border: 2px solid transparent;
        }
        
        .cahier-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(31, 61, 52, 0.12);
        }
        
        .cahier-card.selected {
            border-color: var(--chalk-yellow);
            box-shadow: 0 8px 30px rgba(232, 185, 74, 0.25);
        }
        
        .cahier-card .cover {
            background: linear-gradient(135deg, var(--chalk-green), var(--chalk-green-dark));
            padding: 20px;
            color: var(--chalk-white);
            min-width: 120px;
            max-width: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        
        .cahier-card .cover .badge {
            display: inline-block;
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark);
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 0.55rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 8px;
        }
        
        .cahier-card .cover .icon-formula {
            font-family: 'Kalam', cursive;
            font-size: 1.8rem;
            color: rgba(232, 185, 74, 0.3);
        }
        
        .cahier-card .body {
            padding: 16px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .cahier-card .body h3 {
            font-family: 'Kalam', cursive;
            font-size: 1.1rem;
            color: var(--chalk-green);
            margin-bottom: 4px;
        }
        
        .cahier-card .body .price {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--chalk-yellow);
        }
        
        .cahier-card .body .price sup {
            font-size: 0.7rem;
            color: var(--muted);
            font-weight: 400;
        }
        
        .cahier-card .body .desc {
            color: var(--muted);
            font-size: 0.85rem;
            margin: 4px 0;
        }
        
        .cahier-card .body .niveau {
            font-size: 0.75rem;
            color: var(--chalk-green);
            background: rgba(31, 61, 52, 0.06);
            padding: 2px 10px;
            border-radius: 20px;
            display: inline-block;
            align-self: flex-start;
            margin-top: 4px;
        }
        
        /* ===== FORMULAIRE DE COMMANDE ===== */
        .order-section {
            background: white;
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 80px;
            align-self: start;
        }
        
        .order-section h2 {
            font-family: 'Kalam', cursive;
            font-size: 1.6rem;
            color: var(--chalk-green);
            margin-bottom: 6px;
        }
        
        .order-section .subtitle {
            color: var(--muted);
            font-size: 0.9rem;
            margin-bottom: 20px;
        }
        
        .order-section .selected-cahier-info {
            background: rgba(232, 185, 74, 0.1);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid var(--chalk-yellow);
        }
        
        .order-section .selected-cahier-info .label {
            font-size: 0.75rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        
        .order-section .selected-cahier-info .title {
            font-family: 'Kalam', cursive;
            font-size: 1.2rem;
            color: var(--chalk-green);
        }
        
        .order-section .selected-cahier-info .price-info {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--chalk-yellow);
        }
        
        .order-form label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--chalk-green);
            display: block;
            margin-bottom: 5px;
            margin-top: 16px;
        }
        
        .order-form label:first-of-type {
            margin-top: 0;
        }
        
        .order-form input,
        .order-form select,
        .order-form textarea {
            width: 100%;
            padding: 10px 14px;
            border-radius: 8px;
            border: 1.5px solid rgba(31, 61, 52, 0.18);
            font-family: 'Work Sans', sans-serif;
            font-size: 0.95rem;
            background: #fff;
            color: var(--ink);
            transition: border-color 0.3s;
        }
        
        .order-form input:focus,
        .order-form select:focus,
        .order-form textarea:focus {
            outline: none;
            border-color: var(--chalk-yellow);
        }
        
        .order-form textarea {
            min-height: 60px;
            resize: vertical;
        }
        
        .order-form .submit-btn {
            margin-top: 20px;
            width: 100%;
            justify-content: center;
            background: #25D366;
            color: white;
            border: none;
            cursor: pointer;
            padding: 14px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .order-form .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(37, 211, 102, 0.3);
        }
        
        .order-form .submit-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }
        
        .order-note {
            font-size: 0.75rem;
            color: var(--muted);
            margin-top: 12px;
            line-height: 1.5;
            text-align: center;
        }
        
        .order-note strong {
            color: var(--chalk-green);
        }
        
        .payment-info {
            background: #FFF3CD;
            border-radius: 8px;
            padding: 12px;
            margin: 15px 0;
            border-left: 4px solid #FF9800;
            font-size: 0.85rem;
            color: #856404;
        }
        
        .payment-info strong {
            color: #E8B94A;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2rem;
            }
            .cahier-card .cover {
                min-width: 80px;
                max-width: 80px;
                padding: 12px;
            }
            .cahier-card .cover .badge {
                font-size: 0.45rem;
            }
            .cahier-card .body h3 {
                font-size: 0.95rem;
            }
            .order-section {
                position: static;
            }
            .cahier-layout {
                padding: 20px 0 40px;
            }
        }
        
        @media (max-width: 480px) {
            .page-header {
                padding: 40px 0 30px;
            }
            .page-header h1 {
                font-size: 1.6rem;
            }
            .cahier-card {
                flex-direction: column;
            }
            .cahier-card .cover {
                min-width: 100%;
                max-width: 100%;
                min-height: 80px;
                flex-direction: row;
                padding: 12px 16px;
                gap: 12px;
            }
            .cahier-card .cover .badge {
                margin-bottom: 0;
            }
        }
    </style>
</head>
<body>

<!-- Navigation -->
<nav>
    <div class="wrap">
        <div class="brand">Prof. Essbai<span class="dot">.</span></div>
        <div class="navlinks">
            <a href="index.php">Accueil</a>
            <a href="index.php#about">À propos</a>
            <a href="index.php#channels">Chaînes</a>
            <a href="cahier.php" style="color:var(--chalk-yellow);">Cahiers</a>
            <a href="index.php#contact">Contact</a>
        </div>
        <a class="nav-cta" href="https://wa.me/<?= $whatsapp_number ?>" target="_blank">WhatsApp</a>
    </div>
</nav>

<!-- Page Header -->
<section class="page-header">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="index.php">Accueil</a>
            <span>›</span>
            <span style="color:rgba(245,243,236,0.7);">Cahiers disponibles</span>
        </div>
        <h1>📚 Nos cahiers</h1>
        <p>Sélectionnez un cahier et remplissez le formulaire pour commander</p>
    </div>
</section>

<!-- Layout principal -->
<section class="wrap">
    <div class="cahier-layout">
        <!-- Colonne gauche : Liste des cahiers -->
        <div>
            <h2 class="cahier-grid-title">📖 Choisissez votre cahier</h2>
            <div class="cahier-grid">
                <?php if (!empty($cahiers)): ?>
                    <?php foreach ($cahiers as $cahier): 
                        $isSelected = ($selected_cahier && $selected_cahier['id'] == $cahier['id']);
                        $badgeText = $cahier['niveau'] ?? 'Cahier';
                    ?>
                    <div class="cahier-card <?= $isSelected ? 'selected' : '' ?>" 
                         onclick="selectCahier(<?= $cahier['id'] ?>, '<?= addslashes($cahier['titre']) ?>', <?= $cahier['prix'] ?? 200 ?>)">
                        <div class="cover">
                            <span class="badge"><?= htmlspecialchars($badgeText) ?></span>
                            <div class="icon-formula">∫</div>
                        </div>
                        <div class="body">
                            <h3><?= htmlspecialchars($cahier['titre']) ?></h3>
                            <p class="desc"><?= htmlspecialchars(substr($cahier['description'] ?? 'Cahier complet pour réussir en mathématiques', 0, 60)) ?>...</p>
                            <div style="display:flex;align-items:center;gap:12px;margin-top:4px;flex-wrap:wrap;">
                                <span class="price"><?= $cahier['prix'] ?? 200 ?><sup> DH</sup></span>
                                <span class="niveau"><?= htmlspecialchars($badgeText) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center;padding:40px;background:white;border-radius:16px;">
                        <p style="color:var(--muted);">Aucun cahier disponible pour le moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Colonne droite : Formulaire de commande -->
        <div>
            <div class="order-section" id="orderSection">
                <h2>📝 Commander</h2>
                <p class="subtitle">Remplissez le formulaire pour passer votre commande</p>

                <!-- Cahier sélectionné -->
                <div class="selected-cahier-info" id="selectedCahierInfo">
                    <?php if ($selected_cahier): ?>
                        <div class="label">Cahier sélectionné</div>
                        <div class="title"><?= htmlspecialchars($selected_cahier['titre']) ?></div>
                        <div class="price-info"><?= $selected_cahier['prix'] ?? 200 ?> DH</div>
                    <?php else: ?>
                        <div style="color:var(--muted);font-size:0.9rem;">
                            👆 Cliquez sur un cahier à gauche pour le sélectionner
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Informations de paiement -->
                <div class="payment-info">
                    💳 <strong>Paiement avant l'envoi</strong> — Virement bancaire ou CashPlus. 
                    Après validation de votre commande, vous recevrez les coordonnées bancaires.
                </div>

                <!-- Formulaire -->
                <form class="order-form" id="orderForm" onsubmit="sendOrder(event)">
                    <input type="hidden" id="cahierId" value="<?= $selected_cahier ? $selected_cahier['id'] : 0 ?>">
                    <input type="hidden" id="cahierTitreHidden" value="<?= $selected_cahier ? htmlspecialchars($selected_cahier['titre']) : '' ?>">
                    <input type="hidden" id="cahierPrixHidden" value="<?= $selected_cahier ? $selected_cahier['prix'] : 200 ?>">

                    <label for="nom">👤 Nom complet *</label>
                    <input id="nom" type="text" placeholder="Votre nom et prénom" required>

                    <label for="niveau">📚 Niveau *</label>
                    <select id="niveau" required>
                        <option value="">Sélectionnez votre niveau</option>
                        <option value="1ère Bac SM">1ère Bac Sciences Mathématiques</option>
                        <option value="1ère Bac SVT">1ère Bac Sciences Expérimentales</option>
                        <option value="2ème Bac SM">2ème Bac Sciences Mathématiques</option>
                        <option value="2ème Bac SVT">2ème Bac Sciences Expérimentales</option>
                        <option value="Autre">Autre</option>
                    </select>

                    <label for="mode">📦 Mode de réception *</label>
                    <select id="mode" required>
                        <option value="">Sélectionnez un mode</option>
                        <option value="Livraison — paiement avant l'envoi">Livraison — paiement avant l'envoi</option>
                        <option value="Retrait sur place à Oujda">Retrait sur place à Oujda</option>
                    </select>

                    <label for="tel">📱 Téléphone *</label>
                    <input id="tel" type="tel" placeholder="06 XX XX XX XX" required>

                    <label for="message">💬 Message (optionnel)</label>
                    <textarea id="message" placeholder="Informations complémentaires..."></textarea>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        💬 Envoyer la commande sur WhatsApp
                    </button>
                    <p class="order-note">
                        Votre commande sera envoyée directement au professeur via WhatsApp.<br>
                        <strong>Numéro : <?= $whatsapp_number ?></strong> · 💳 Paiement avant l'envoi (virement bancaire ou CashPlus).
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="wrap">
        <div class="foot-brand">Prof. Essbai</div>
        <div class="foot-links">
            <a href="https://www.instagram.com/prof_essbai" target="_blank">Instagram</a>
            <a href="https://www.tiktok.com/@prof_essbai" target="_blank">TikTok</a>
            <a href="https://www.youtube.com/channel/UClNIYRcCgMVeszFfENNi10w" target="_blank">YouTube</a>
            <a href="admin.php">Admin</a>
        </div>
    </div>
</footer>

<script>
    // ===== SÉLECTION D'UN CAHIER =====
    function selectCahier(id, titre, prix) {
        // Mettre à jour les champs cachés
        document.getElementById('cahierId').value = id;
        document.getElementById('cahierTitreHidden').value = titre;
        document.getElementById('cahierPrixHidden').value = prix;

        // Mettre à jour l'affichage
        const infoDiv = document.getElementById('selectedCahierInfo');
        infoDiv.innerHTML = `
            <div class="label">Cahier sélectionné</div>
            <div class="title">${titre}</div>
            <div class="price-info">${prix} DH</div>
        `;

        // Mettre à jour les cartes
        const cards = document.querySelectorAll('.cahier-card');
        cards.forEach(card => {
            card.classList.remove('selected');
            const cardTitle = card.querySelector('.body h3')?.textContent;
            if (cardTitle === titre) {
                card.classList.add('selected');
            }
        });

        // Scroll vers le formulaire sur mobile
        if (window.innerWidth <= 768) {
            document.getElementById('orderSection').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    // Sélection automatique si un cahier est déjà sélectionné
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($selected_cahier): ?>
        // Déjà sélectionné via l'URL
        <?php else: ?>
        // Sélectionner le premier cahier par défaut
        <?php if (!empty($cahiers)): ?>
        const firstCard = document.querySelector('.cahier-card');
        if (firstCard) {
            const titre = firstCard.querySelector('.body h3')?.textContent || '';
            const prixText = firstCard.querySelector('.price')?.textContent || '200';
            const prix = parseInt(prixText) || 200;
            const id = <?= $cahiers[0]['id'] ?? 0 ?>;
            selectCahier(id, titre, prix);
        }
        <?php endif; ?>
        <?php endif; ?>
    });

    // ===== ENVOI DE LA COMMANDE =====
    function sendOrder(event) {
        event.preventDefault();

        const nom = document.getElementById('nom').value.trim();
        const niveau = document.getElementById('niveau').value;
        const mode = document.getElementById('mode');
        const modeText = mode.options[mode.selectedIndex]?.text || mode.value;
        const tel = document.getElementById('tel').value.trim();
        const message = document.getElementById('message').value.trim();
        const cahierId = document.getElementById('cahierId').value;
        const cahierTitre = document.getElementById('cahierTitreHidden').value;
        const cahierPrix = document.getElementById('cahierPrixHidden').value;

        // Validation
        if (!nom || nom.length < 2) {
            alert('⚠️ Veuillez entrer votre nom complet.');
            document.getElementById('nom').focus();
            return;
        }

        if (!niveau) {
            alert('⚠️ Veuillez sélectionner votre niveau.');
            document.getElementById('niveau').focus();
            return;
        }

        if (!mode.value) {
            alert('⚠️ Veuillez sélectionner un mode de réception.');
            document.getElementById('mode').focus();
            return;
        }

        if (!tel || tel.length < 10) {
            alert('⚠️ Veuillez entrer un numéro de téléphone valide.');
            document.getElementById('tel').focus();
            return;
        }

        if (!cahierId || cahierId == 0) {
            alert('⚠️ Veuillez sélectionner un cahier à commander.');
            return;
        }

        // Désactiver le bouton
        const btn = document.getElementById('submitBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '⏳ Envoi en cours...';
        btn.disabled = true;

        // Envoyer à l'API PHP
        const formData = new FormData();
        formData.append('nom', nom);
        formData.append('niveau', niveau);
        formData.append('mode', modeText);
        formData.append('telephone', tel);
        formData.append('cahier_id', cahierId);
        formData.append('cahier_titre', cahierTitre);
        formData.append('cahier_prix', cahierPrix);
        formData.append('message', message);

        fetch('api/commandes.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Erreur HTTP: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            console.log('Réponse:', data);
            
            if (data.success) {
                // Construire le message WhatsApp avec mention du paiement avant l'envoi
                let whatsappMessage = `Bonjour Prof Essbai, je souhaite commander le cahier : ${encodeURIComponent(cahierTitre)} (${cahierPrix} DH).%0A%0A`;
                whatsappMessage += `💳 Paiement : Avant l'envoi (virement bancaire ou CashPlus)%0A%0A`;
                whatsappMessage += `👤 Nom: ${encodeURIComponent(nom)}%0A`;
                whatsappMessage += `📚 Niveau: ${encodeURIComponent(niveau)}%0A`;
                whatsappMessage += `📦 Mode: ${encodeURIComponent(modeText)}%0A`;
                whatsappMessage += `📱 Téléphone: ${encodeURIComponent(tel)}%0A`;
                if (message) {
                    whatsappMessage += `💬 Message: ${encodeURIComponent(message)}%0A`;
                }
                whatsappMessage += `%0A📝 Commande #${data.id}`;

                // Ouvrir WhatsApp
                const whatsappUrl = `https://wa.me/<?= $whatsapp_number ?>?text=${whatsappMessage}`;
                window.open(whatsappUrl, '_blank');

                // Rediriger vers la page de confirmation
                const params = new URLSearchParams({
                    nom: nom,
                    niveau: niveau,
                    mode: modeText,
                    telephone: tel,
                    id: data.id,
                    cahier: cahierTitre,
                    paiement: 'avant_envoi'
                });
                window.location.href = `confirmation.php?${params.toString()}`;
            } else {
                alert('❌ Erreur: ' + (data.error || 'Erreur inconnue. Veuillez réessayer.'));
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        })
        .catch(error => {
            console.error('Erreur fetch:', error);
            alert('❌ Une erreur est survenue. Veuillez réessayer.\n\nDétail: ' + error.message);
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
</script>

</body>
</html>