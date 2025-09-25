<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Kernel;
use App\Service\FileWatcherService;
use App\Repository\JobRepository;

$kernel = new Kernel('dev', true);
$kernel->boot();
$container = $kernel->getContainer();

$fileWatcherService = $container->get(FileWatcherService::class);
$jobRepository = $container->get(JobRepository::class);

// Récupérer le job avec ID 1 (Test File Creator)
$job = $jobRepository->find(1);

if (!$job) {
    echo "Job non trouvé!\n";
    exit(1);
}

echo "=== Test du FileWatcherService ===\n";
echo "Job: " . $job->getName() . "\n";
echo "Répertoire de sortie: " . $job->getOutputDirectory() . "\n\n";

// Tester la surveillance des fichiers
echo "Surveillance des fichiers...\n";
$newFiles = $fileWatcherService->watchJobResults($job);

echo "Nombre de nouveaux fichiers détectés: " . count($newFiles) . "\n";

foreach ($newFiles as $file) {
    echo "- " . $file->getFilename() . " (" . $file->getFilePath() . ")\n";
}

echo "\n=== Fin du test ===\n";