const express = require('express');
const mongoose = require('mongoose');
const cors = require('cors');
const path = require('path');
require('dotenv').config();

const app = express();

// Middleware
app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use('/uploads', express.static('uploads'));

// Connexion MongoDB
mongoose.connect(process.env.MONGODB_URI || 'mongodb://localhost:27017/prof_essbai', {
    useNewUrlParser: true,
    useUnifiedTopology: true
})
.then(() => console.log('✅ Connecté à MongoDB'))
.catch(err => console.error('❌ Erreur MongoDB:', err));

// ========== MODÈLES ==========

// Commande
const CommandeSchema = new mongoose.Schema({
    nom: { type: String, required: true },
    niveau: { type: String, required: true },
    mode: { type: String, required: true },
    telephone: { type: String, required: true },
    status: { type: String, default: 'en attente' },
    date: { type: Date, default: Date.now }
});
const Commande = mongoose.model('Commande', CommandeSchema);

// Statistiques
const StatsSchema = new mongoose.Schema({
    instagram: { type: Number, default: 42200 },
    publications: { type: Number, default: 483 },
    youtube: { type: Number, default: 15000 },
    prixCahier: { type: Number, default: 200 }
});
const Statistique = mongoose.model('Statistique', StatsSchema);

// Message
const MessageSchema = new mongoose.Schema({
    nom: { type: String, required: true },
    email: { type: String, required: true },
    message: { type: String, required: true },
    date: { type: Date, default: Date.now }
});
const Message = mongoose.model('Message', MessageSchema);

// ========== ROUTES API ==========

// 1. Enregistrer une commande
app.post('/api/commandes', async (req, res) => {
    try {
        const commande = new Commande(req.body);
        await commande.save();
        res.status(201).json({ success: true, commande });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 2. Envoyer un message
app.post('/api/messages', async (req, res) => {
    try {
        const message = new Message(req.body);
        await message.save();
        res.status(201).json({ success: true, message });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 3. Récupérer les statistiques
app.get('/api/statistiques', async (req, res) => {
    try {
        let stats = await Statistique.findOne();
        if (!stats) {
            stats = new Statistique();
            await stats.save();
        }
        res.json(stats);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// ========== ROUTES ADMIN (protégées) ==========

// Middleware d'authentification admin
const adminAuth = (req, res, next) => {
    const token = req.headers['authorization'];
    if (token === 'Bearer admin123') {
        next();
    } else {
        res.status(401).json({ error: 'Non autorisé' });
    }
};

// 4. Dashboard stats
app.get('/api/admin/stats', adminAuth, async (req, res) => {
    try {
        const totalCommandes = await Commande.countDocuments();
        const enAttente = await Commande.countDocuments({ status: 'en attente' });
        const confirmees = await Commande.countDocuments({ status: 'confirmé' });
        const commandes = await Commande.find().sort({ date: -1 }).limit(5);
        const stats = await Statistique.findOne();
        
        res.json({
            totalCommandes,
            enAttente,
            confirmees,
            chiffreAffaires: totalCommandes * (stats?.prixCahier || 200),
            dernieresCommandes: commandes
        });
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 5. Toutes les commandes
app.get('/api/admin/commandes', adminAuth, async (req, res) => {
    try {
        const commandes = await Commande.find().sort({ date: -1 });
        res.json(commandes);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 6. Mettre à jour le status d'une commande
app.put('/api/admin/commandes/:id', adminAuth, async (req, res) => {
    try {
        const commande = await Commande.findByIdAndUpdate(
            req.params.id,
            { status: req.body.status },
            { new: true }
        );
        res.json(commande);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 7. Tous les messages
app.get('/api/admin/messages', adminAuth, async (req, res) => {
    try {
        const messages = await Message.find().sort({ date: -1 });
        res.json(messages);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 8. Mettre à jour les statistiques
app.put('/api/admin/statistiques', adminAuth, async (req, res) => {
    try {
        let stats = await Statistique.findOne();
        if (!stats) stats = new Statistique();
        
        Object.assign(stats, req.body);
        await stats.save();
        res.json(stats);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// 9. Exporter les commandes en CSV
app.get('/api/admin/export-commandes', adminAuth, async (req, res) => {
    try {
        const commandes = await Commande.find().sort({ date: -1 });
        let csv = 'Nom,Niveau,Mode,Téléphone,Status,Date\n';
        commandes.forEach(cmd => {
            csv += `${cmd.nom},${cmd.niveau},${cmd.mode},${cmd.telephone},${cmd.status},${new Date(cmd.date).toLocaleDateString('fr-FR')}\n`;
        });
        
        res.setHeader('Content-Type', 'text/csv');
        res.setHeader('Content-Disposition', 'attachment; filename=commandes.csv');
        res.send(csv);
    } catch (error) {
        res.status(500).json({ error: error.message });
    }
});

// ========== SERVIR LES FICHIERS STATIQUES ==========
app.use(express.static('public'));

// ========== DÉMARRER LE SERVEUR ==========
const PORT = process.env.PORT || 3000;
app.listen(PORT, () => {
    console.log(`🚀 Serveur démarré sur http://localhost:${PORT}`);
    console.log(`📊 Admin: http://localhost:${PORT}/admin.html`);
});