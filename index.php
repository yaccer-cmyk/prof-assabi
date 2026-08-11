<?php
// index.php - Landing page dynamique (RACINE) - Version Bilingue
require_once 'config/database.php';

// Détection de la langue
session_start();
$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? 'fr';
if (!in_array($lang, ['fr', 'ar'])) {
    $lang = 'fr';
}
$_SESSION['lang'] = $lang;

// Récupérer les statistiques
$sql_stats = "SELECT * FROM statistiques LIMIT 1";
$result_stats = $conn->query($sql_stats);
$stats = $result_stats->fetch_assoc();

if (!$stats) {
    $stats = [
        'instagram_abonnes' => 42200,
        'publications' => 483,
        'prix_cahier' => 200
    ];
}

// Récupérer les offres en ligne
$sql_offres = "SELECT * FROM offres_en_ligne ORDER BY id DESC LIMIT 3";
$result_offres = $conn->query($sql_offres);
$offres_affiches = [];
if ($result_offres && $result_offres->num_rows > 0) {
    while($row = $result_offres->fetch_assoc()) {
        $offres_affiches[] = $row;
    }
}

// Si aucune offre n'existe, créer une offre par défaut
if (empty($offres_affiches)) {
    $sql_insert = "INSERT INTO offres_en_ligne (titre, description, prix, niveau, matiere, duree, modalite, points) VALUES 
                   ('Soutien en Mathématiques - 1ère Bac SM', 
                   'Séances de soutien personnalisées en mathématiques. Cours particuliers en visio avec exercices et devoirs corrigés.',
                   150,
                   '1ère Bac Sciences Mathématiques',
                   'Mathématiques',
                   '2 heures',
                   'En ligne (visio)',
                   'Soutien personnalisé;Suivi régulier;Exercices adaptés au niveau;Préparation aux contrôles')";
    $conn->query($sql_insert);
    
    $result_offres = $conn->query("SELECT * FROM offres_en_ligne LIMIT 1");
    if ($result_offres && $result_offres->num_rows > 0) {
        $offres_affiches[] = $result_offres->fetch_assoc();
    }
}

// Compter le nombre total d'offres en ligne
$total_offres = $conn->query("SELECT COUNT(*) as total FROM offres_en_ligne")->fetch_assoc()['total'] ?? 0;

// Récupérer TOUS les cahiers pour l'affichage dans la section
$sql_cahiers = "SELECT * FROM cahier ORDER BY id DESC LIMIT 3";
$result_cahiers = $conn->query($sql_cahiers);
$cahiers_affiches = [];
if ($result_cahiers && $result_cahiers->num_rows > 0) {
    while($row = $result_cahiers->fetch_assoc()) {
        $cahiers_affiches[] = $row;
    }
}

// Si aucun cahier n'existe, créer un cahier par défaut
if (empty($cahiers_affiches)) {
    $sql_insert = "INSERT INTO cahier (titre, description, prix, niveau, points) VALUES 
                   ('Cahier de Maths 1Bac Sciences Mathématiques', 
                   'Cours et exercices et devoirs corrigés - Collection 2025-2024',
                   200,
                   '1Bac SM',
                   'Cours résumés par chapitre;Exercices type Bac corrigés;Devoirs surveillés avec solutions;Préparation aux examens')";
    $conn->query($sql_insert);
    
    $result_cahiers = $conn->query("SELECT * FROM cahier LIMIT 1");
    if ($result_cahiers && $result_cahiers->num_rows > 0) {
        $cahiers_affiches[] = $result_cahiers->fetch_assoc();
    }
}

// Compter le nombre total de cahiers
$total_cahiers = $conn->query("SELECT COUNT(*) as total FROM cahier")->fetch_assoc()['total'] ?? 0;

// ===== TRADUCTIONS =====
$translations = [
    'fr' => [
        'title' => 'Prof. Essbai — Professeur de Mathématiques',
        'nav_home' => 'Accueil',
        'nav_about' => 'À propos',
        'nav_channels' => 'Chaînes',
        'nav_offres' => 'Soutien en ligne',
        'nav_cahiers' => 'Cahiers',
        'nav_contact' => 'Contact',
        'nav_whatsapp' => 'WhatsApp',
        'eyebrow' => '✎ Oujda · Maroc · 1Bac / 2Bac',
        'hero_title' => 'Les maths, <br>expliquées <span class="accent">clairement</span>.',
        'hero_lead' => 'Anass Essbai, professeur de mathématiques. Cours, corrigés et méthode pour réussir le Bac — sur YouTube, TikTok, et en cahier papier.',
        'hero_cta_offres' => 'Découvrir nos offres',
        'hero_cta_instagram' => 'Voir Instagram',
        'stats_instagram' => 'abonnés Instagram',
        'stats_publications' => 'publications',
        'stats_cahier' => 'le cahier complet',
        'about_tag' => 'À propos',
        'about_p1' => '<strong>Anass Essbai</strong>, professeur de mathématiques basé à Oujda, met son expertise de 10 ans d\'enseignement au service des élèves de 1ère et 2ème année Bac. Passionné par la transmission des savoirs, il allie rigueur pédagogique et bienveillance pour aider chaque élève à comprendre les mathématiques en profondeur et à aborder les épreuves du Bac avec confiance.',
        'about_p2' => 'Grâce à une solide expérience en classe et en accompagnement personnalisé, il propose des cours structurés, des exercices corrigés et une méthode claire adaptée à tous les niveaux. Que ce soit en présentiel à Oujda ou en ligne, son objectif est le même : rendre les mathématiques accessibles, logiques et même passionnantes.',
        'about_pill_1' => 'Prof de Mathématiques',
        'about_pill_2' => '1Bac · 2Bac',
        'about_pill_3' => 'Oujda, Maroc',
        'channels_tag' => 'Suivre les cours',
        'channels_title' => 'Une chaîne pour chaque besoin',
        'channels_desc' => 'Cours vidéo, groupes WhatsApp par niveau, et contenu court sur TikTok — choisissez ce qui vous convient.',
        'channels_youtube' => 'Cours complets & corrigés',
        'channels_whatsapp_1' => 'Chaîne dédiée 1ère Bac',
        'channels_whatsapp_2' => 'Chaîne dédiée 2ème Bac',
        'offres_tag' => '💻 Soutien en ligne',
        'offres_title' => 'Nos offres de soutien en ligne',
        'offres_desc' => 'offre(s) disponible(s) — Réservez votre séance sur WhatsApp',
        'offres_voir_tout' => 'Voir toutes les offres →',
        'offres_reserver' => '📝 Réserver',
        'offres_whatsapp' => '💬 WhatsApp',
        'cahiers_tag' => '📖 Cahiers disponibles',
        'cahiers_title' => 'Nos cahiers de mathématiques',
        'cahiers_desc' => 'cahier(s) disponible(s) — Commandez directement sur WhatsApp',
        'cahiers_voir_tout' => 'Voir tous les cahiers →',
        'cahiers_commander' => '📖 Commander',
        'cahiers_paiement' => '💳 Paiement avant l\'envoi',
        'contact_tag' => 'Contact',
        'contact_title' => 'Une question ? Écrivez directement.',
        'contact_whatsapp' => 'Contacter sur WhatsApp',
    ],
    'ar' => [
        'title' => 'الأستاذ الصباي — أستاذ الرياضيات',
        'nav_home' => 'الرئيسية',
        'nav_about' => 'نبذة عنا',
        'nav_channels' => 'القنوات',
        'nav_offres' => 'الدعم عبر الإنترنت',
        'nav_cahiers' => 'الكراسات',
        'nav_contact' => 'اتصل بنا',
        'nav_whatsapp' => 'واتساب',
        'eyebrow' => '✎ وجدة · المغرب · 1باك / 2باك',
        'hero_title' => 'الرياضيات، <br>شرح <span class="accent">واضح</span>.',
        'hero_lead' => 'أنس الصباي، أستاذ الرياضيات. دروس، تصحيحات، ومنهجية للنجاح في البكالوريا — على يوتيوب، تيك توك، وكراسات ورقية.',
        'hero_cta_offres' => 'اكتشف عروضنا',
        'hero_cta_instagram' => 'تابعنا على إنستغرام',
        'stats_instagram' => 'متابع على إنستغرام',
        'stats_publications' => 'منشور',
        'stats_cahier' => 'ثمن الكراسة الكاملة',
        'about_tag' => 'نبذة عن الأستاذ',
        'about_p1' => '<strong>أنس الصباي</strong>، أستاذ الرياضيات بمدينة وجدة، يضع خبرته التي تمتد لعشر سنوات في خدمة تلاميذ السنة الأولى والثانية باكالوريا. شغوف بنقل المعرفة، يجمع بين الدقة التربوية والرعاية لمساعدة كل تلميذ على فهم الرياضيات بعمق والاستعداد لامتحانات البكالوريا بثقة.',
        'about_p2' => 'بفضل خبرته الواسعة في الفصول الدراسية والمرافقة الشخصية، يقدم دروسًا منظمة، وتمارين مصححة، ومنهجية واضحة تتكيف مع جميع المستويات. سواء كان ذلك حضورياً بمدينة وجدة أو عبر الإنترنت، يظل هدفه واحداً: جعل الرياضيات في متناول الجميع، منطقية، بل ومثيرة للاهتمام.',
        'about_pill_1' => 'أستاذ الرياضيات',
        'about_pill_2' => '1باك · 2باك',
        'about_pill_3' => 'وجدة، المغرب',
        'channels_tag' => 'متابعة الدروس',
        'channels_title' => 'قناة لكل احتياج',
        'channels_desc' => 'دروس فيديو، مجموعات واتساب حسب المستوى، ومحتوى قصير على تيك توك — اختر ما يناسبك.',
        'channels_youtube' => 'دروس كاملة مع التصحيح',
        'channels_whatsapp_1' => 'قناة مخصصة للسنة الأولى باك',
        'channels_whatsapp_2' => 'قناة مخصصة للسنة الثانية باك',
        'offres_tag' => '💻 الدعم عبر الإنترنت',
        'offres_title' => 'عروضنا للدعم عبر الإنترنت',
        'offres_desc' => 'عرض(عروض) متاحة — احجز جلستك عبر واتساب',
        'offres_voir_tout' => 'عرض جميع العروض ←',
        'offres_reserver' => '📝 احجز',
        'offres_whatsapp' => '💬 واتساب',
        'cahiers_tag' => '📖 الكراسات المتاحة',
        'cahiers_title' => 'كراسات الرياضيات لدينا',
        'cahiers_desc' => 'كراسة(كراسات) متاحة — اطلب مباشرة عبر واتساب',
        'cahiers_voir_tout' => 'عرض جميع الكراسات ←',
        'cahiers_commander' => '📖 اطلب الآن',
        'cahiers_paiement' => '💳 الدفع قبل الإرسال',
        'contact_tag' => 'اتصل بنا',
        'contact_title' => 'لديك سؤال؟ اكتب لنا مباشرة.',
        'contact_whatsapp' => 'تواصل عبر واتساب',
    ]
];

$t = $translations[$lang];
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['title'] ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kalam:wght@400;700&family=Work+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        /* ===== STYLES EXISTANTS ===== */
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
        
        html {
            scroll-behavior: smooth;
        }
        
        body {
            font-family: 'Work Sans', sans-serif;
            color: var(--ink);
            background: var(--paper);
            -webkit-font-smoothing: antialiased;
        }
        
        /* Styles RTL pour l'arabe */
        html[lang="ar"] {
            direction: rtl;
        }
        
        html[lang="ar"] .navlinks {
            gap: 20px;
        }
        
        html[lang="ar"] .hero-stats {
            flex-direction: row-reverse;
        }
        
        html[lang="ar"] .about-grid {
            direction: rtl;
        }
        
        html[lang="ar"] .offre-section .section-head .header-actions {
            flex-direction: row-reverse;
        }
        
        html[lang="ar"] .cahier-section .section-head .header-actions {
            flex-direction: row-reverse;
        }
        
        .chalk {
            font-family: 'Kalam', cursive;
        }
        
        .mono {
            font-family: 'JetBrains Mono', monospace;
        }
        
        a {
            color: inherit;
            text-decoration: none;
        }
        
        img {
            max-width: 100%;
            display: block;
        }
        
        .wrap {
            max-width: 1040px;
            margin: 0 auto;
            padding: 0 24px;
        }
        
        .paper-bg {
            background-color: var(--paper);
            background-image: linear-gradient(var(--grid-line) 1px, transparent 1px), linear-gradient(90deg, var(--grid-line) 1px, transparent 1px);
            background-size: 28px 28px;
        }
        
        .board-bg {
            background-color: var(--chalk-green);
            background-image: linear-gradient(var(--grid-line-dark) 1px, transparent 1px), linear-gradient(90deg, var(--grid-line-dark) 1px, transparent 1px);
            background-size: 34px 34px;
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
        
        .brand .dot {
            color: var(--chalk-yellow);
        }
        
        .navlinks {
            display: flex;
            gap: 28px;
            align-items: center;
        }
        
        .navlinks a {
            color: rgba(245, 243, 236, 0.78);
            font-size: 0.92rem;
            font-weight: 500;
            transition: color .15s;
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
        }
        
        /* Sélecteur de langue */
        .lang-switcher {
            display: flex;
            gap: 4px;
            margin-left: 10px;
        }
        
        .lang-switcher a {
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            background: rgba(245, 243, 236, 0.1);
            color: rgba(245, 243, 236, 0.6);
            transition: all 0.3s;
        }
        
        .lang-switcher a:hover,
        .lang-switcher a.active {
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark);
        }
        
        @media(max-width:720px) {
            .navlinks {
                display: none;
            }
            .lang-switcher {
                margin-left: 0;
            }
            .lang-switcher a {
                padding: 2px 8px;
                font-size: 0.65rem;
            }
        }
        
        .hero {
            position: relative;
            color: var(--chalk-white);
            padding: 96px 0 84px;
            overflow: hidden;
        }
        
        .hero-inner {
            position: relative;
            z-index: 2;
            display: grid;
            grid-template-columns: 1.15fr 0.85fr;
            gap: 48px;
            align-items: center;
        }
        
        @media(max-width:800px) {
            .hero-inner {
                grid-template-columns: 1fr;
            }
        }
        
        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.78rem;
            letter-spacing: 0.06em;
            color: var(--chalk-yellow);
            border: 1px solid rgba(232, 185, 74, 0.4);
            padding: 6px 12px;
            border-radius: 100px;
            margin-bottom: 22px;
        }
        
        .hero h1 {
            font-family: 'Kalam', cursive;
            font-weight: 700;
            font-size: clamp(2.6rem, 5.2vw, 4.4rem);
            line-height: 1.05;
            margin-bottom: 18px;
        }
        
        .hero h1 .accent {
            color: var(--chalk-yellow);
        }
        
        .hero p.lead {
            font-size: 1.12rem;
            color: rgba(245, 243, 236, 0.82);
            max-width: 480px;
            line-height: 1.6;
            margin-bottom: 32px;
        }
        
        .hero-ctas {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 14px 24px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.96rem;
            transition: transform .15s ease, box-shadow .15s ease;
            border: 1.5px solid transparent;
            cursor: pointer;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark);
        }
        
        .btn-primary:hover {
            box-shadow: 0 8px 22px rgba(232, 185, 74, 0.35);
        }
        
        .btn-ghost {
            border-color: rgba(245, 243, 236, 0.35);
            color: var(--chalk-white);
        }
        
        .btn-ghost:hover {
            border-color: var(--chalk-white);
        }
        
        .btn-green {
            background: var(--chalk-green);
            color: var(--chalk-white);
        }
        
        .btn-green:hover {
            background: var(--chalk-green-dark);
        }
        
        .hero-stats {
            display: flex;
            gap: 32px;
            margin-top: 44px;
        }
        
        .stat b {
            display: block;
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.6rem;
            color: var(--chalk-yellow);
        }
        
        .stat span {
            font-size: 0.82rem;
            color: rgba(245, 243, 236, 0.68);
        }
        
        .doodle-card {
            position: relative;
            z-index: 2;
            background: rgba(245, 243, 236, 0.04);
            border: 1.5px dashed rgba(245, 243, 236, 0.28);
            border-radius: 14px;
            padding: 28px;
            aspect-ratio: 1/1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .doodle-card svg {
            width: 100%;
            height: 100%;
        }
        
        .section {
            padding: 80px 0;
        }
        
        .section-head {
            max-width: 560px;
            margin-bottom: 48px;
        }
        
        .section-tag {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.78rem;
            letter-spacing: 0.08em;
            color: var(--chalk-red);
            text-transform: uppercase;
            margin-bottom: 10px;
            display: block;
        }
        
        .section-head h2 {
            font-family: 'Kalam', cursive;
            font-size: 2.2rem;
            line-height: 1.15;
            margin-bottom: 12px;
        }
        
        .section-head p {
            color: var(--muted);
            line-height: 1.6;
        }
        
        .about-grid {
            display: grid;
            grid-template-columns: 220px 1fr;
            gap: 44px;
            align-items: start;
        }
        
        @media(max-width:700px) {
            .about-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .avatar-frame {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            padding: 5px;
            background: conic-gradient(from 180deg, var(--chalk-yellow), var(--chalk-red), var(--chalk-yellow));
        }
        
        .avatar-frame img {
            border-radius: 50%;
            width: 100%;
            height: 100%;
            object-fit: cover;
            border: 4px solid var(--paper);
        }
        
        .about-text p {
            line-height: 1.75;
            color: var(--ink);
            margin-bottom: 14px;
            font-size: 1rem;
        }
        
        .about-text p:first-of-type {
            font-size: 1.08rem;
        }
        
        .pill-row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
        }
        
        .pill {
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.78rem;
            background: rgba(31, 61, 52, 0.06);
            border: 1px solid rgba(31, 61, 52, 0.14);
            padding: 6px 12px;
            border-radius: 100px;
            color: var(--chalk-green);
        }
        
        .board-section .section-tag {
            color: var(--chalk-yellow);
        }
        
        .board-section .section-head h2,
        .board-section .section-head p {
            color: var(--chalk-white);
        }
        
        .board-section .section-head p {
            color: rgba(245, 243, 236, 0.7);
        }
        
        .link-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
        
        @media(max-width:760px) {
            .link-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media(max-width:520px) {
            .link-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .link-card {
            background: rgba(245, 243, 236, 0.05);
            border: 1px solid rgba(245, 243, 236, 0.16);
            border-radius: 12px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            transition: border-color .15s, background .15s, transform .15s;
        }
        
        .link-card:hover {
            border-color: var(--chalk-yellow);
            background: rgba(245, 243, 236, 0.09);
            transform: translateY(-3px);
        }
        
        .link-card .icon {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            background: rgba(232, 185, 74, 0.14);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--chalk-yellow);
        }
        
        .link-card b {
            color: var(--chalk-white);
            font-size: 1rem;
        }
        
        .link-card span {
            color: rgba(245, 243, 236, 0.55);
            font-size: 0.82rem;
            font-family: 'JetBrains Mono', monospace;
            word-break: break-all;
        }
        
        /* ===== OFFRES EN LIGNE ===== */
        .offre-section {
            padding: 88px 0 96px;
        }
        
        .offre-section .section-head {
            max-width: 100%;
        }
        
        .offre-section .section-head .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 10px;
        }
        
        .offre-section .section-head .header-actions a {
            white-space: nowrap;
        }
        
        .offre-grid-index {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 20px;
        }
        
        @media(max-width:820px) {
            .offre-grid-index {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media(max-width:520px) {
            .offre-grid-index {
                grid-template-columns: 1fr;
            }
        }
        
        .offre-card-mini {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .offre-card-mini:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 40px rgba(31, 61, 52, 0.15);
        }
        
        .offre-card-mini .cover {
            background: linear-gradient(135deg, #1a237e, #283593);
            padding: 24px 20px;
            color: var(--chalk-white);
            position: relative;
            min-height: 140px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .offre-card-mini .cover::before {
            content: '';
            position: absolute;
            top: 8px;
            left: 8px;
            right: 8px;
            bottom: 8px;
            border: 2px dashed rgba(245, 243, 236, 0.12);
            border-radius: 8px;
        }
        
        .offre-card-mini .cover .badge {
            display: inline-block;
            background: #4CAF50;
            color: white;
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            align-self: flex-start;
        }
        
        .offre-card-mini .cover h3 {
            font-family: 'Kalam', cursive;
            font-size: 1.1rem;
            line-height: 1.2;
            position: relative;
            z-index: 1;
        }
        
        .offre-card-mini .cover .formula {
            position: absolute;
            right: 15px;
            bottom: 15px;
            font-size: 1.5rem;
            color: rgba(76, 175, 80, 0.2);
            z-index: 0;
        }
        
        .offre-card-mini .body {
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .offre-card-mini .body .price {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.5rem;
            font-weight: 700;
            color: #4CAF50;
        }
        
        .offre-card-mini .body .price sup {
            font-size: 0.8rem;
            color: var(--muted);
            font-weight: 400;
        }
        
        .offre-card-mini .body .meta-mini {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin: 6px 0;
        }
        
        .offre-card-mini .body .meta-mini span {
            font-size: 0.7rem;
            background: rgba(26, 35, 126, 0.08);
            padding: 2px 10px;
            border-radius: 20px;
            color: var(--muted);
        }
        
        .offre-card-mini .body .desc {
            color: var(--muted);
            font-size: 0.85rem;
            line-height: 1.5;
            margin: 4px 0 8px;
            flex: 1;
        }
        
        .offre-card-mini .body .points-mini {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }
        
        .offre-card-mini .body .points-mini span {
            font-size: 0.7rem;
            background: rgba(31, 61, 52, 0.06);
            padding: 3px 10px;
            border-radius: 20px;
            color: var(--muted);
        }
        
        .offre-card-mini .body .btn {
            padding: 10px 16px;
            font-size: 0.85rem;
            justify-content: center;
            width: 100%;
        }
        
        .offre-card-mini .body .btn-whatsapp {
            background: #25D366;
            color: white;
            margin-top: 8px;
        }
        
        .offre-card-mini .body .btn-whatsapp:hover {
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
        }
        
        /* ===== SECTION CAHIER ===== */
        .cahier-section {
            padding: 88px 0 96px;
        }
        
        .cahier-section .section-head {
            max-width: 100%;
        }
        
        .cahier-section .section-head .header-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-top: 10px;
        }
        
        .cahier-section .section-head .header-actions a {
            white-space: nowrap;
        }
        
        .cahier-grid-index {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin-top: 20px;
        }
        
        @media(max-width:820px) {
            .cahier-grid-index {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media(max-width:520px) {
            .cahier-grid-index {
                grid-template-columns: 1fr;
            }
        }
        
        .cahier-card-mini {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            display: flex;
            flex-direction: column;
        }
        
        .cahier-card-mini:hover {
            transform: translateY(-6px);
            box-shadow: 0 8px 40px rgba(31, 61, 52, 0.15);
        }
        
        .cahier-card-mini .cover {
            background: linear-gradient(135deg, var(--chalk-green), var(--chalk-green-dark));
            padding: 24px 20px;
            color: var(--chalk-white);
            position: relative;
            min-height: 140px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .cahier-card-mini .cover::before {
            content: '';
            position: absolute;
            top: 8px;
            left: 8px;
            right: 8px;
            bottom: 8px;
            border: 2px dashed rgba(245, 243, 236, 0.12);
            border-radius: 8px;
        }
        
        .cahier-card-mini .cover .badge {
            display: inline-block;
            background: var(--chalk-yellow);
            color: var(--chalk-green-dark);
            padding: 2px 12px;
            border-radius: 20px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
            align-self: flex-start;
        }
        
        .cahier-card-mini .cover h3 {
            font-family: 'Kalam', cursive;
            font-size: 1.1rem;
            line-height: 1.2;
            position: relative;
            z-index: 1;
        }
        
        .cahier-card-mini .cover .formula {
            position: absolute;
            right: 15px;
            bottom: 15px;
            font-family: 'Kalam', cursive;
            font-size: 1.5rem;
            color: rgba(232, 185, 74, 0.15);
            z-index: 0;
        }
        
        .cahier-card-mini .body {
            padding: 18px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .cahier-card-mini .body .price {
            font-family: 'JetBrains Mono', monospace;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--chalk-yellow);
        }
        
        .cahier-card-mini .body .price sup {
            font-size: 0.8rem;
            color: var(--muted);
            font-weight: 400;
        }
        
        .cahier-card-mini .body .desc {
            color: var(--muted);
            font-size: 0.85rem;
            line-height: 1.5;
            margin: 8px 0 12px;
            flex: 1;
        }
        
        .cahier-card-mini .body .points-mini {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 12px;
        }
        
        .cahier-card-mini .body .points-mini span {
            font-size: 0.7rem;
            background: rgba(31, 61, 52, 0.06);
            padding: 3px 10px;
            border-radius: 20px;
            color: var(--muted);
        }
        
        .cahier-card-mini .body .paiement-info {
            font-size: 0.65rem;
            color: var(--muted);
            margin: 4px 0 8px;
            background: #FFF3CD;
            padding: 4px 10px;
            border-radius: 4px;
            display: inline-block;
            align-self: flex-start;
        }
        
        .cahier-card-mini .body .paiement-info strong {
            color: #856404;
        }
        
        .cahier-card-mini .body .btn {
            padding: 10px 16px;
            font-size: 0.85rem;
            justify-content: center;
            width: 100%;
        }
        
        .cahier-card-mini .body .btn-whatsapp {
            background: #25D366;
            color: white;
            margin-top: 8px;
        }
        
        .cahier-card-mini .body .btn-whatsapp:hover {
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.4);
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
        
        footer .foot-links a:hover {
            color: var(--chalk-yellow);
        }
        
        @media (prefers-reduced-motion: reduce) {
            html {
                scroll-behavior: auto;
            }
            .btn,
            .link-card {
                transition: none;
            }
        }
    </style>
</head>
<body>

<nav>
    <div class="wrap">
        <div class="brand">Prof. Essbai<span class="dot">.</span></div>
        <div class="navlinks">
            <a href="index.php<?= $lang == 'fr' ? '' : '?lang=fr' ?>"><?= $t['nav_home'] ?></a>
            <a href="index.php<?= $lang == 'fr' ? '#about' : '?lang=ar#about' ?>"><?= $t['nav_about'] ?></a>
            <a href="index.php<?= $lang == 'fr' ? '#channels' : '?lang=ar#channels' ?>"><?= $t['nav_channels'] ?></a>
            <a href="index.php<?= $lang == 'fr' ? '#offres' : '?lang=ar#offres' ?>"><?= $t['nav_offres'] ?></a>
            <a href="index.php<?= $lang == 'fr' ? '#cahier' : '?lang=ar#cahier' ?>"><?= $t['nav_cahiers'] ?></a>
            <a href="index.php<?= $lang == 'fr' ? '#contact' : '?lang=ar#contact' ?>"><?= $t['nav_contact'] ?></a>
            <div class="lang-switcher">
                <a href="?lang=fr" class="<?= $lang == 'fr' ? 'active' : '' ?>">FR</a>
                <a href="?lang=ar" class="<?= $lang == 'ar' ? 'active' : '' ?>">عربي</a>
            </div>
        </div>
        <a class="nav-cta" href="https://wa.me/212624039511" target="_blank" rel="noopener"><?= $t['nav_whatsapp'] ?></a>
    </div>
</nav>

<header class="hero board-bg">
    <div class="wrap hero-inner">
        <div>
            <span class="eyebrow"><?= $t['eyebrow'] ?></span>
            <h1><?= $t['hero_title'] ?></h1>
            <p class="lead"><?= $t['hero_lead'] ?></p>
            <div class="hero-ctas">
                <a class="btn btn-primary" href="index.php<?= $lang == 'fr' ? '#offres' : '?lang=ar#offres' ?>"><?= $t['hero_cta_offres'] ?></a>
                <a class="btn btn-ghost" href="https://www.instagram.com/prof_essbai" target="_blank" rel="noopener"><?= $t['hero_cta_instagram'] ?></a>
            </div>
            <div class="hero-stats">
                <div class="stat"><b><?= number_format($stats['instagram_abonnes'] ?? 42200) ?></b><span><?= $t['stats_instagram'] ?></span></div>
                <div class="stat"><b><?= $stats['publications'] ?? 483 ?></b><span><?= $t['stats_publications'] ?></span></div>
                <div class="stat"><b><?= $stats['prix_cahier'] ?? 200 ?> DH</b><span><?= $t['stats_cahier'] ?></span></div>
            </div>
        </div>
        <div class="doodle-card">
            <svg viewBox="0 0 300 300" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 220 Q 80 40 150 150 T 280 90" stroke="#E8B94A" stroke-width="3" fill="none" stroke-linecap="round"/>
                <text x="30" y="60" font-family="Kalam, cursive" font-size="34" fill="#F5F3EC">∫f(x)dx</text>
                <text x="150" y="140" font-family="Kalam, cursive" font-size="30" fill="#C6503F">π r²</text>
                <text x="40" y="260" font-family="Kalam, cursive" font-size="30" fill="#F5F3EC">lim x→∞</text>
                <circle cx="230" cy="200" r="34" stroke="#F5F3EC" stroke-width="2" opacity="0.6"/>
                <line x1="196" y1="200" x2="264" y2="200" stroke="#F5F3EC" stroke-width="1.5" opacity="0.4"/>
                <line x1="230" y1="166" x2="230" y2="234" stroke="#F5F3EC" stroke-width="1.5" opacity="0.4"/>
                <text x="245" y="55" font-family="JetBrains Mono, monospace" font-size="16" fill="#E8B94A" opacity="0.85">√2</text>
            </svg>
        </div>
    </div>
</header>

<!-- ===== SECTION À PROPOS ===== -->
<section class="section paper-bg" id="about">
    <div class="wrap">
        <div class="about-grid">
            <div class="avatar-frame">
                <img src="uploads/logo.jpg" alt="Prof. Essbai" style="width:100%;height:100%;border-radius:50%;object-fit:cover;border:4px solid var(--paper);">
            </div>
            <div class="about-text">
                <span class="section-tag"><?= $t['about_tag'] ?></span>
                <p><?= $t['about_p1'] ?></p>
                <p><?= $t['about_p2'] ?></p>
                <div class="pill-row">
                    <span class="pill"><?= $t['about_pill_1'] ?></span>
                    <span class="pill"><?= $t['about_pill_2'] ?></span>
                    <span class="pill"><?= $t['about_pill_3'] ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== SECTION CHAÎNES ===== -->
<section class="section board-bg board-section" id="channels">
    <div class="wrap">
        <div class="section-head">
            <span class="section-tag"><?= $t['channels_tag'] ?></span>
            <h2><?= $t['channels_title'] ?></h2>
            <p><?= $t['channels_desc'] ?></p>
        </div>
        <div class="link-grid">
            <a class="link-card" href="https://www.youtube.com/channel/UClNIYRcCgMVeszFfENNi10w" target="_blank" rel="noopener">
                <div class="icon">▶</div>
                <b>YouTube</b>
                <span><?= $t['channels_youtube'] ?></span>
            </a>
            <a class="link-card" href="https://whatsapp.com/channel/0029VakHodU65yD2xfzE8i0a" target="_blank" rel="noopener">
                <div class="icon">①</div>
                <b>WhatsApp — 1Bac</b>
                <span><?= $t['channels_whatsapp_1'] ?></span>
            </a>
            <a class="link-card" href="https://whatsapp.com/channel/0029VafSzi94o7qFni5FzT0D" target="_blank" rel="noopener">
                <div class="icon">②</div>
                <b>WhatsApp — 2Bac</b>
                <span><?= $t['channels_whatsapp_2'] ?></span>
            </a>
            <a class="link-card" href="https://www.tiktok.com/@prof_essbai" target="_blank" rel="noopener">
                <div class="icon">♪</div>
                <b>TikTok</b>
                <span>@prof_essbai</span>
            </a>
            <a class="link-card" href="https://www.instagram.com/prof_essbai" target="_blank" rel="noopener">
                <div class="icon">◎</div>
                <b>Instagram</b>
                <span>@prof_essbai · <?= number_format($stats['instagram_abonnes'] ?? 42200) ?> <?= $lang == 'fr' ? 'abonnés' : 'متابع' ?></span>
            </a>
            <a class="link-card" href="https://www.facebook.com/Prof.Essbai" target="_blank" rel="noopener">
                <div class="icon">f</div>
                <b>Facebook</b>
                <span>Page Prof_Essbai</span>
            </a>
        </div>
    </div>
</section>

<!-- ===== SECTION OFFRES EN LIGNE ===== -->
<section class="section offre-section paper-bg" id="offres">
    <div class="wrap">
        <div class="section-head">
            <span class="section-tag"><?= $t['offres_tag'] ?></span>
            <div class="header-actions">
                <div>
                    <h2><?= $t['offres_title'] ?></h2>
                    <p><?= $total_offres ?> <?= $t['offres_desc'] ?></p>
                </div>
                <a href="offres_en_ligne.php<?= $lang == 'ar' ? '?lang=ar' : '' ?>" class="btn btn-green" style="padding:12px 24px;border-radius:8px;">
                    <?= $t['offres_voir_tout'] ?>
                </a>
            </div>
        </div>

        <div class="offre-grid-index">
            <?php if (!empty($offres_affiches)): ?>
                <?php foreach ($offres_affiches as $offre): 
                    $points = [];
                    if (!empty($offre['points'])) {
                        $points = explode(';', $offre['points']);
                    }
                    if (empty($points)) {
                        $points = ['Soutien personnalisé', 'Suivi régulier', 'Exercices adaptés'];
                    }
                    $points_affiches = array_slice($points, 0, 2);
                    $badgeText = $offre['matiere'] ?? 'Mathématiques';
                ?>
                <div class="offre-card-mini">
                    <div class="cover">
                        <span class="badge"><?= htmlspecialchars($badgeText) ?></span>
                        <h3><?= htmlspecialchars($offre['titre']) ?></h3>
                        <div class="formula">💻</div>
                    </div>
                    <div class="body">
                        <div class="price"><?= $offre['prix'] ?? 150 ?><sup> DH</sup></div>
                        <div class="meta-mini">
                            <span>⏱ <?= htmlspecialchars($offre['duree'] ?? '2h') ?></span>
                            <span>📍 <?= htmlspecialchars($offre['modalite'] ?? 'En ligne') ?></span>
                            <span>📚 <?= htmlspecialchars($offre['niveau'] ?? '1ère Bac SM') ?></span>
                        </div>
                        <p class="desc"><?= htmlspecialchars(substr($offre['description'] ?? 'Soutien personnalisé en ligne', 0, 60)) ?>...</p>
                        <div class="points-mini">
                            <?php foreach ($points_affiches as $point): ?>
                                <span>✓ <?= htmlspecialchars(trim($point)) ?></span>
                            <?php endforeach; ?>
                            <?php if (count($points) > 2): ?>
                                <span>+<?= count($points) - 2 ?> <?= $lang == 'fr' ? 'autres' : 'أخرى' ?></span>
                            <?php endif; ?>
                        </div>
                        <a href="offres_en_ligne.php<?= $lang == 'ar' ? '?lang=ar' : '' ?>" class="btn btn-primary" style="background:#4CAF50;color:white;"><?= $t['offres_reserver'] ?></a>
                        <a href="https://wa.me/0778737771?text=Bonjour%20Prof%20Essbai%2C%20je%20souhaite%20r%C3%A9server%20une%20s%C3%A9ance%20de%20soutien%20en%20ligne%20%3A%20<?= urlencode($offre['titre']) ?>" 
                           target="_blank" 
                           class="btn btn-whatsapp"><?= $t['offres_whatsapp'] ?></a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column:1/-1;text-align:center;padding:40px;background:white;border-radius:16px;">
                    <p style="color:var(--muted);"><?= $lang == 'fr' ? 'Aucune offre de soutien en ligne disponible pour le moment.' : 'لا توجد عروض دعم عبر الإنترنت متاحة حالياً.' ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== SECTION CAHIER ===== -->
<section class="section cahier-section paper-bg" id="cahier">
    <div class="wrap">
        <div class="section-head">
            <span class="section-tag"><?= $t['cahiers_tag'] ?></span>
            <div class="header-actions">
                <div>
                    <h2><?= $t['cahiers_title'] ?></h2>
                    <p><?= $total_cahiers ?> <?= $t['cahiers_desc'] ?></p>
                </div>
                <a href="cahier.php<?= $lang == 'ar' ? '?lang=ar' : '' ?>" class="btn btn-green" style="padding:12px 24px;border-radius:8px;">
                    <?= $t['cahiers_voir_tout'] ?>
                </a>
            </div>
        </div>

        <div class="cahier-grid-index">
            <?php if (!empty($cahiers_affiches)): ?>
                <?php foreach ($cahiers_affiches as $cahier): 
                    $points = [];
                    if (!empty($cahier['points'])) {
                        $points = explode(';', $cahier['points']);
                    }
                    if (empty($points)) {
                        $points = ['Cours résumés', 'Exercices corrigés', 'Devoirs type Bac'];
                    }
                    $points_affiches = array_slice($points, 0, 2);
                    $badgeText = $cahier['niveau'] ?? 'Cahier';
                ?>
                <div class="cahier-card-mini">
                    <div class="cover">
                        <span class="badge"><?= htmlspecialchars($badgeText) ?></span>
                        <h3><?= htmlspecialchars($cahier['titre']) ?></h3>
                        <div class="formula">∫</div>
                    </div>
                    <div class="body">
                        <div class="price"><?= $cahier['prix'] ?? 200 ?><sup> DH</sup></div>
                        <p class="desc"><?= htmlspecialchars(substr($cahier['description'] ?? 'Cahier complet', 0, 60)) ?>...</p>
                        <div class="points-mini">
                            <?php foreach ($points_affiches as $point): ?>
                                <span>✓ <?= htmlspecialchars(trim($point)) ?></span>
                            <?php endforeach; ?>
                            <?php if (count($points) > 2): ?>
                                <span>+<?= count($points) - 2 ?> <?= $lang == 'fr' ? 'autres' : 'أخرى' ?></span>
                            <?php endif; ?>
                        </div>
                        <!-- ===== MENTION PAIEMENT AVANT L'ENVOI ===== -->
                        <div class="paiement-info">
                            💳 <?= $t['cahiers_paiement'] ?>
                        </div>
                        <a href="cahier.php<?= $lang == 'ar' ? '?lang=ar' : '' ?>" class="btn btn-primary"><?= $t['cahiers_commander'] ?></a>
                        <a href="https://wa.me/0778737771?text=Bonjour%20Prof%20Essbai%2C%20je%20souhaite%20commander%20le%20cahier%20%3A%20<?= urlencode($cahier['titre']) ?>" 
                           target="_blank" 
                           class="btn btn-whatsapp"><?= $t['offres_whatsapp'] ?></a>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column:1/-1;text-align:center;padding:40px;background:white;border-radius:16px;">
                    <p style="color:var(--muted);"><?= $lang == 'fr' ? 'Aucun cahier disponible pour le moment.' : 'لا توجد كراسات متاحة حالياً.' ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- ===== SECTION CONTACT ===== -->
<section class="section board-bg" id="contact">
    <div class="wrap" style="text-align:center;">
        <span class="section-tag" style="color:var(--chalk-yellow); display:block; margin-bottom:12px;"><?= $t['contact_tag'] ?></span>
        <h2 class="chalk" style="color:var(--chalk-white); font-size:2rem; margin-bottom:14px;"><?= $t['contact_title'] ?></h2>
        <p style="color:rgba(245,243,236,0.7); margin-bottom:28px;">06 24 03 95 11 · Oujda, Maroc</p>
        <a class="btn btn-primary" href="https://wa.me/212624039511" target="_blank" rel="noopener"><?= $t['contact_whatsapp'] ?></a>
    </div>
</section>

<footer>
    <div class="wrap">
        <div class="foot-brand">Prof. Essbai</div>
        <div class="foot-links">
            <a href="https://www.instagram.com/prof_essbai" target="_blank" rel="noopener">Instagram</a>
            <a href="https://www.tiktok.com/@prof_essbai" target="_blank" rel="noopener">TikTok</a>
            <a href="https://www.youtube.com/channel/UClNIYRcCgMVeszFfENNi10w" target="_blank" rel="noopener">YouTube</a>
            <a href="admin.php">Admin</a>
        </div>
    </div>
</footer>

</body>
</html>