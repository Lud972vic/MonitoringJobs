#!/usr/bin/env node

// Script de test qui affiche "Bonjour" avec une alerte visuelle
const colors = {
    reset: '\x1b[0m',
    bright: '\x1b[1m',
    red: '\x1b[31m',
    green: '\x1b[32m',
    yellow: '\x1b[33m',
    blue: '\x1b[34m',
    magenta: '\x1b[35m',
    cyan: '\x1b[36m',
    white: '\x1b[37m'
};

// Créer une "alerte" visuelle
console.log(colors.yellow + "╔══════════════════════════════════════╗" + colors.reset);
console.log(colors.yellow + "║" + colors.bright + colors.green + "          🚨 ALERTE JAVASCRIPT 🚨        " + colors.yellow + "║" + colors.reset);
console.log(colors.yellow + "╠══════════════════════════════════════╣" + colors.reset);
console.log(colors.yellow + "║" + colors.cyan + "  🎉 BONJOUR DEPUIS JAVASCRIPT ! 🎉    " + colors.yellow + "║" + colors.reset);
console.log(colors.yellow + "║" + colors.white + "                                      " + colors.yellow + "║" + colors.reset);
console.log(colors.yellow + "║" + colors.magenta + "  📅 " + new Date().toLocaleString('fr-FR').padEnd(30) + colors.yellow + "║" + colors.reset);
console.log(colors.yellow + "║" + colors.green + "  ✅ Job exécuté avec succès !        " + colors.yellow + "║" + colors.reset);
console.log(colors.yellow + "╚══════════════════════════════════════╝" + colors.reset);

// Faire clignoter le message
setTimeout(() => {
    console.log(colors.bright + colors.red + "\n🔔 NOTIFICATION: Script JavaScript terminé ! 🔔" + colors.reset);
}, 100);