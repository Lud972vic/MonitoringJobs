# MonitoringJobs

## Présentation du projet

MonitoringJobs est un projet développé en Live Coding qui permet de lancer et surveiller des traitements à distance sur un serveur, comme des jobs TOS Talend. Cette application web basée sur Symfony offre une interface centralisée pour gérer l'exécution de tâches automatisées, suivre leur progression et analyser leurs résultats.

*Capture d'écran du tableau de bord principal*
![Aperçu du tableau de bord](docs/images/dashboard1.png)
![Aperçu du tableau de bord](docs/images/dashboard4.png)

## Fonctionnalités principales

- **Gestion des jobs** : Création, configuration et planification de tâches automatisées
- **Exécution à distance** : Lancement de traitements sur des serveurs distants
- **Surveillance en temps réel** : Suivi de l'état d'avancement des jobs en cours
- **Historique des exécutions** : Conservation des logs et résultats pour analyse
- **Détection de fichiers** : Surveillance automatique des répertoires de sortie
- **Interface web intuitive** : Tableau de bord pour visualiser l'état global du système

## Technologies utilisées

- **Backend** : Symfony 6, PHP 8
- **Base de données** : Doctrine ORM
- **Frontend** : Twig, JavaScript, CSS
- **Outils** : Symfony CLI, Composer

## Installation

### Prérequis

- PHP 8.1 ou supérieur
- Composer
- Symfony CLI
- MySQL

### Étapes d'installation

1. Cloner le dépôt
   ```bash
   git clone https://github.com/votre-username/MonitoringJobs.git
   cd MonitoringJobs
   ```

2. Installer les dépendances
   ```bash
   composer install
   ```

3. Configurer les variables d'environnement
   ```bash
   cp .env .env.local
   # Modifier .env.local avec vos paramètres de base de données
   ```

4. Créer la base de données
   ```bash
   php bin/console doctrine:database:create
   php bin/console doctrine:migrations:migrate
   ```

5. Lancer le serveur de développement
   ```bash
   symfony server:start
   ```

## Utilisation

### Configuration d'un job

1. Accéder à l'interface d'administration
2. Créer un nouveau job en spécifiant :
   - Nom et description
   - Commande à exécuter
   - Paramètres (optionnels)
   - Répertoire de sortie
   - Pattern de fichiers à surveiller

*Capture d'écran de l'interface de configuration d'un job*
![Interface de configuration d'un job](docs/images/dashboard2.png)
![Interface de configuration d'un job](docs/images/dashboard3.png)

### Lancement d'un job

```php
// Via l'interface web ou en code PHP
$jobManager->runJobByName('nom_du_job', ['param1' => 'valeur1']);
```

*Capture d'écran du lancement d'un job*
![Lancement d'un jo](docs/images/dashboard5.png)

### Surveillance des résultats

Le service `FileWatcherService` surveille automatiquement les répertoires de sortie et détecte les nouveaux fichiers générés par les jobs.

*Capture d'écran de la surveillance des résultats*
![Surveillance des résultats](docs/images/dashboard6.png)
![Surveillance des résultats](docs/images/dashboard7.png)

## Contribution

Ce projet est un premier pas dans le développement d'une solution de monitoring de jobs. Les contributions sont les bienvenues !

1. Forker le projet
2. Créer une branche pour votre fonctionnalité (`git checkout -b feature/nouvelle-fonctionnalite`)
3. Committer vos changements (`git commit -m 'Ajout d'une nouvelle fonctionnalité'`)
4. Pousser vers la branche (`git push origin feature/nouvelle-fonctionnalite`)
5. Ouvrir une Pull Request

## Licence

Ce projet est sous licence MIT. Voir le fichier LICENSE pour plus de détails.