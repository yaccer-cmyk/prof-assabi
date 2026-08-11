<?php
// heures.php - Page affichant toutes les offres d'heures supplémentaires
require_once 'config/database.php';
// Détection de la langue

$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;
// Récupérer toutes les offres
$sql = "SELECT * FROM heures_supp ORDER BY id DESC";
$result = $conn->query($sql);

$heures = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $heures[] = $row;
    }
}

// Si aucune offre n'existe, créer une offre par défaut
if (empty($heures)) {
    $sql_insert = "INSERT INTO heures_supp (titre, description, prix, niveau, matiere, duree, modalite, points) VALUES 
                   ('Soutien en Mathématiques - 1Bac SM', 
                   'Séances de soutien personnalisées en mathématiques, avec exercices et devoirs corrigés. Préparez vos contrôles et examens dans les meilleures conditions.',
                   150,
                   '1Bac SM',
                   'Mathématiques',
                   '2 heures',
                   'En ligne',
                   'Soutien personnalisé;Suivi régulier;Exercices adaptés au niveau;Préparation aux contrôles;Correction des devoirs')";
    $conn->query($sql_insert);
    
    $result = $conn->query("SELECT * FROM heures_supp LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $heures[] = $result->fetch_assoc();
    }
}

$whatsapp_number = '0778737771';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>⏰ Heures supplémentaires - Prof. Essbai</title>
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
        
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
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
        
        .brand .dot { color: var(--chalk-yellow); }
        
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
        
        .navlinks a:hover { color: var(--chalk-yellow); }
        .navlinks a.active { color: var(--chalk-yellow); }
        
        .nav-cta {
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark)!important;
            padding: 9px 18px;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.88rem;
            text-decoration: none;
        }
        
        @media(max-width:720px) { .navlinks { display: none; } }
        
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
        
        .heures-layout {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            padding: 40px 0 60px;
        }
        
        @media (max-width: 900px) {
            .heures-layout { grid-template-columns: 1fr; }
        }
        
        .heures-grid {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        
        .heures-grid-title {
            font-family: 'Kalam', cursive;
            font-size: 1.5rem;
            color: var(--chalk-green);
            margin-bottom: 10px;
        }
        
        .heure-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            cursor: pointer;
            border: 2px solid transparent;
            display: flex;
        }
        
        .heure-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 30px rgba(31, 61, 52, 0.12);
        }
        
        .heure-card.selected {
            border-color: var(--chalk-yellow);
            box-shadow: 0 8px 30px rgba(232, 185, 74, 0.25);
        }
        
        .heure-card .cover {
            background: linear-gradient(135deg, #2c3e50, #1a252f);
            padding: 20px;
            color: var(--chalk-white);
            min-width: 100px;
            max-width: 100px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
        }
        
        .heure-card .cover .badge {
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
        
        .heure-card .cover .icon-time {
            font-size: 1.8rem;
            color: rgba(232, 185, 74, 0.3);
        }
        
        .heure-card .body {
            padding: 16px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .heure-card .body h3 {
            font-family: 'Kalam', cursive;
            font-size: 1.1rem;
            color: var(--chalk-green);
            margin-bottom: 4px;
        }
        
        .heure-card .body .price {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.2rem;
            font-weight: 700;
            color: #e74c3c;
        }
        
        .heure-card .body .price sup {
            font-size: 0.7rem;
            color: var(--muted);
            font-weight: 400;
        }
        
        .heure-card .body .desc {
            color: var(--muted);
            font-size: 0.85rem;
            margin: 4px 0;
        }
        
        .heure-card .body .meta {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 4px;
        }
        
        .heure-card .body .meta span {
            font-size: 0.7rem;
            background: rgba(31, 61, 52, 0.06);
            padding: 2px 10px;
            border-radius: 20px;
            color: var(--muted);
        }
        
        /* Formulaire */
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
        
        .order-section .selected-info {
            background: rgba(232, 185, 74, 0.1);
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 20px;
            border-left: 4px solid var(--chalk-yellow);
        }
        
        .order-section .selected-info .label {
            font-size: 0.75rem;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        
        .order-section .selected-info .title {
            font-family: 'Kalam', cursive;
            font-size: 1.2rem;
            color: var(--chalk-green);
        }
        
        .order-section .selected-info .price-info {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.3rem;
            font-weight: 700;
            color: #e74c3c;
        }
        
        .order-section .selected-info .details {
            font-size: 0.85rem;
            color: var(--muted);
            margin-top: 4px;
        }
        
        .order-form label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--chalk-green);
            display: block;
            margin-bottom: 5px;
            margin-top: 16px;
        }
        
        .order-form label:first-of-type { margin-top: 0; }
        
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
        
        .order-note strong { color: var(--chalk-green); }
        
        @media (max-width: 768px) {
            .page-header h1 { font-size: 2rem; }
            .heure-card .cover {
                min-width: 80px;
                max-width: 80px;
                padding: 12px;
            }
            .order-section { position: static; }
        }
        
        @media (max-width: 480px) {
            .page-header { padding: 40px 0 30px; }
            .page-header h1 { font-size: 1.6rem; }
            .heure-card {
                flex-direction: column;
            }
            .heure-card .cover {
                min-width: 100%;
                max-width: 100%;
                min-height: 60px;
                flex-direction: row;
                padding: 10px 16px;
                gap: 12px;
            }
            .heure-card .cover .badge { margin-bottom: 0; }
        }
        
        footer {
            background: var(--chalk-green-dark);
            color: rgba(245, 243, 236, 0.6);
            padding: 40px 0;
        }
        
        footer .wrap {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        
        footer .foot-brand {
            color: var(--chalk-white);
            font-family: 'Kalam', cursive;
            font-size: 1.1rem;
        }
        
        footer .foot-links {
            display: flex;
            gap: 20px;
            font-size: 0.85rem;
        }
        
        footer .foot-links a {
            color: rgba(245, 243, 236, 0.6);
            text-decoration: none;
        }
        
        footer .foot-links a:hover { color: var(--chalk-yellow); }
    </style>
</head>
<body>

<nav>
    <div class="wrap">
        <div class="brand">Prof. Essbai<span class="dot">.</span></div>
        <div class="navlinks">
            <a href="index.php">Accueil</a>
            <a href="index.php#about">À propos</a>
            <a href="index.php#channels">Chaînes</a>
            <a href="cahier.php">Cahiers</a>
            <a href="heures.php" class="active">Heures supp.</a>
            <a href="index.php#contact">Contact</a>
        </div>
        <a class="nav-cta" href="https://wa.me/<?= $whatsapp_number ?>" target="_blank">WhatsApp</a>
    </div>
</nav>

<section class="page-header">
    <div class="wrap">
        <div class="breadcrumb">
            <a href="index.php">Accueil</a>
            <span>›</span>
            <span style="color:rgba(245,243,236,0.7);">Heures supplémentaires</span>
        </div>
        <h1>⏰ Heures supplémentaires</h1>
        <p>Sélectionnez une offre et remplissez le formulaire pour réserver</p>
    </div>
</section>

<section class="wrap">
    <div class="heures-layout">
        <div>
            <h2 class="heures-grid-title">📋 Choisissez votre offre</h2>
            <div class="heures-grid">
                <?php if (!empty($heures)): ?>
                    <?php foreach ($heures as $heure): ?>
                    <div class="heure-card" onclick="selectHeure(<?= $heure['id'] ?>, '<?= addslashes($heure['titre']) ?>', <?= $heure['prix'] ?? 100 ?>, '<?= addslashes($heure['duree'] ?? '2h') ?>', '<?= addslashes($heure['modalite'] ?? 'En ligne') ?>', '<?= addslashes($heure['matiere'] ?? 'Maths') ?>')">
                        <div class="cover">
                            <span class="badge"><?= htmlspecialchars($heure['matiere'] ?? 'Maths') ?></span>
                            <div class="icon-time">⏰</div>
                        </div>
                        <div class="body">
                            <h3><?= htmlspecialchars($heure['titre']) ?></h3>
                            <p class="desc"><?= htmlspecialchars(substr($heure['description'] ?? '', 0, 60)) ?>...</p>
                            <div class="meta">
                                <span>📚 <?= htmlspecialchars($heure['niveau'] ?? '1Bac SM') ?></span>
                                <span>⏱ <?= htmlspecialchars($heure['duree'] ?? '2h') ?></span>
                                <span>📍 <?= htmlspecialchars($heure['modalite'] ?? 'En ligne') ?></span>
                            </div>
                            <div style="margin-top:6px;">
                                <span class="price"><?= $heure['prix'] ?? 100 ?><sup> DH</sup></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center;padding:40px;background:white;border-radius:16px;">
                        <p style="color:var(--muted);">Aucune offre disponible pour le moment.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <div class="order-section" id="orderSection">
                <h2>📝 Réserver</h2>
                <p class="subtitle">Remplissez le formulaire pour réserver une séance</p>

                <div class="selected-info" id="selectedInfo">
                    <div style="color:var(--muted);font-size:0.9rem;">
                        👆 Cliquez sur une offre à gauche pour la sélectionner
                    </div>
                </div>

                <form class="order-form" id="orderForm" onsubmit="sendOrder(event)">
                    <input type="hidden" id="heureId" value="0">
                    <input type="hidden" id="heureTitreHidden" value="">
                    <input type="hidden" id="heurePrixHidden" value="100">
                    <input type="hidden" id="heureDureeHidden" value="2 heures">
                    <input type="hidden" id="heureModaliteHidden" value="En ligne">
                    <input type="hidden" id="heureMatiereHidden" value="Mathématiques">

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

                    <label for="modalite">📍 Modalité souhaitée *</label>
                    <select id="modalite" required>
                        <option value="">Sélectionnez une modalité</option>
                        <option value="En ligne">En ligne (visio)</option>
                        <option value="À domicile">À domicile</option>
                        <option value="Sur place (Oujda)">Sur place (Oujda)</option>
                    </select>

                    <label for="tel">📱 Téléphone *</label>
                    <input id="tel" type="tel" placeholder="06 XX XX XX XX" required>

                    <label for="disponibilites">📅 Vos disponibilités</label>
                    <textarea id="disponibilites" placeholder="Ex: Lundi 14h-16h, Mercredi 10h-12h..."></textarea>

                    <label for="message">💬 Message (optionnel)</label>
                    <textarea id="message" placeholder="Informations complémentaires..."></textarea>

                    <button type="submit" class="submit-btn" id="submitBtn">
                        💬 Réserver sur WhatsApp
                    </button>
                    <p class="order-note">
                        Votre réservation sera envoyée directement au professeur via WhatsApp.<br>
                        <strong>Numéro : <?= $whatsapp_number ?></strong>
                    </p>
                </form>
            </div>
        </div>
    </div>
</section>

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
    // ===== SÉLECTION D'UNE OFFRE =====
    function selectHeure(id, titre, prix, duree, modalite, matiere) {
        document.getElementById('heureId').value = id;
        document.getElementById('heureTitreHidden').value = titre;
        document.getElementById('heurePrixHidden').value = prix;
        document.getElementById('heureDureeHidden').value = duree;
        document.getElementById('heureModaliteHidden').value = modalite;
        document.getElementById('heureMatiereHidden').value = matiere;

        const infoDiv = document.getElementById('selectedInfo');
        infoDiv.innerHTML = `
            <div class="label">Offre sélectionnée</div>
            <div class="title">${titre}</div>
            <div class="price-info">${prix} DH</div>
            <div class="details">⏱ ${duree} · 📍 ${modalite} · 📚 ${matiere}</div>
        `;

        // Mettre à jour les cartes
        const cards = document.querySelectorAll('.heure-card');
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

    // Sélection automatique du premier élément
    document.addEventListener('DOMContentLoaded', function() {
        const firstCard = document.querySelector('.heure-card');
        if (firstCard) {
            const titre = firstCard.querySelector('.body h3')?.textContent || '';
            const prixText = firstCard.querySelector('.price')?.textContent || '100';
            const prix = parseInt(prixText) || 100;
            const id = <?= !empty($heures) ? $heures[0]['id'] : 0 ?>;
            const duree = firstCard.querySelector('.meta span:nth-child(2)')?.textContent?.trim() || '2h';
            const modalite = firstCard.querySelector('.meta span:nth-child(3)')?.textContent?.trim() || 'En ligne';
            const matiere = firstCard.querySelector('.cover .badge')?.textContent || 'Maths';
            selectHeure(id, titre, prix, duree, modalite, matiere);
        }
    });

    // ===== ENVOI DE LA RÉSERVATION =====
    function sendOrder(event) {
        event.preventDefault();

        const nom = document.getElementById('nom').value.trim();
        const niveau = document.getElementById('niveau').value;
        const modalite = document.getElementById('modalite').value;
        const tel = document.getElementById('tel').value.trim();
        const disponibilites = document.getElementById('disponibilites').value.trim();
        const message = document.getElementById('message').value.trim();
        const heureId = document.getElementById('heureId').value;
        const heureTitre = document.getElementById('heureTitreHidden').value;
        const heurePrix = document.getElementById('heurePrixHidden').value;
        const heureDuree = document.getElementById('heureDureeHidden').value;
        const heureModalite = document.getElementById('heureModaliteHidden').value;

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

        if (!modalite) {
            alert('⚠️ Veuillez sélectionner une modalité.');
            document.getElementById('modalite').focus();
            return;
        }

        if (!tel || tel.length < 10) {
            alert('⚠️ Veuillez entrer un numéro de téléphone valide.');
            document.getElementById('tel').focus();
            return;
        }

        if (!heureId || heureId == 0) {
            alert('⚠️ Veuillez sélectionner une offre.');
            return;
        }

        // Désactiver le bouton
        const btn = document.getElementById('submitBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '⏳ Envoi en cours...';
        btn.disabled = true;

        // Construire le message WhatsApp
        let whatsappMessage = `Bonjour Prof Essbai, je souhaite réserver une séance : ${encodeURIComponent(heureTitre)} (${heurePrix} DH).%0A%0A`;
        whatsappMessage += `👤 Nom: ${encodeURIComponent(nom)}%0A`;
        whatsappMessage += `📚 Niveau: ${encodeURIComponent(niveau)}%0A`;
        whatsappMessage += `📍 Modalité: ${encodeURIComponent(modalite)}%0A`;
        whatsappMessage += `⏱ Durée: ${encodeURIComponent(heureDuree)}%0A`;
        whatsappMessage += `📱 Téléphone: ${encodeURIComponent(tel)}%0A`;
        if (disponibilites) {
            whatsappMessage += `📅 Disponibilités: ${encodeURIComponent(disponibilites)}%0A`;
        }
        if (message) {
            whatsappMessage += `💬 Message: ${encodeURIComponent(message)}%0A`;
        }

        // Ouvrir WhatsApp
        const whatsappUrl = `https://wa.me/<?= $whatsapp_number ?>?text=${whatsappMessage}`;
        window.open(whatsappUrl, '_blank');

        // Réactiver le bouton
        btn.innerHTML = originalText;
        btn.disabled = false;

        // Message de confirmation
        alert('✅ Votre demande a été envoyée ! WhatsApp va s\'ouvrir pour finaliser la réservation.');
    }
</script>

</body>
</html>