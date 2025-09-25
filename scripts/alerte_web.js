#!/usr/bin/env node

const fs = require('fs');
const path = require('path');

// Créer une page HTML avec une alerte JavaScript
const htmlContent = `<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerte JavaScript</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .alert-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            text-align: center;
            max-width: 500px;
            animation: bounce 0.6s ease-out;
        }
        @keyframes bounce {
            0% { transform: scale(0.3); opacity: 0; }
            50% { transform: scale(1.05); }
            70% { transform: scale(0.9); }
            100% { transform: scale(1); opacity: 1; }
        }
        .alert-title {
            color: #e74c3c;
            font-size: 2.5em;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        .alert-message {
            color: #2c3e50;
            font-size: 1.5em;
            margin-bottom: 20px;
        }
        .alert-time {
            color: #7f8c8d;
            font-size: 1.1em;
            margin-bottom: 30px;
        }
        .alert-button {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            padding: 15px 30px;
            font-size: 1.2em;
            border-radius: 25px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        .alert-button:hover {
            transform: scale(1.05);
        }
        .blinking {
            animation: blink 1s infinite;
        }
        @keyframes blink {
            0%, 50% { opacity: 1; }
            51%, 100% { opacity: 0.3; }
        }
    </style>
</head>
<body>
    <div class="alert-container">
        <div class="alert-title blinking">🚨 ALERTE ! 🚨</div>
        <div class="alert-message">🎉 BONJOUR DEPUIS JAVASCRIPT ! 🎉</div>
        <div class="alert-time">📅 ${new Date().toLocaleString('fr-FR')}</div>
        <button class="alert-button" onclick="showAlert()">Afficher l'alerte popup</button>
    </div>

    <script>
        // Alerte automatique au chargement
        window.onload = function() {
            setTimeout(() => {
                alert("🎉 BONJOUR ! Job JavaScript exécuté avec succès ! ✅");
            }, 1000);
        };

        // Fonction pour afficher une autre alerte
        function showAlert() {
            alert("🔔 Nouvelle alerte JavaScript ! 🔔\\n\\nHeure: " + new Date().toLocaleString('fr-FR'));
        }

        // Faire clignoter le titre
        setInterval(() => {
            document.querySelector('.alert-title').classList.toggle('blinking');
        }, 2000);
    </script>
</body>
</html>`;

// Sauvegarder le fichier HTML dans le dossier public
const outputPath = path.join(__dirname, '..', 'public', 'alerte_javascript.html');
fs.writeFileSync(outputPath, htmlContent);

console.log("🎉 Page d'alerte JavaScript créée !");
console.log("📁 Fichier sauvegardé : " + outputPath);
console.log("🌐 Accessible via : http://localhost:8000/alerte_javascript.html");
console.log("✅ Job terminé avec succès !");