<?php

namespace App\Command;

use App\Service\FileWatcherService;
use App\Repository\JobRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-file-watcher',
    description: 'Test le service FileWatcherService',
)]
class TestFileWatcherCommand extends Command
{
    public function __construct(
        private FileWatcherService $fileWatcherService,
        private JobRepository $jobRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Test du FileWatcherService');

        // Récupérer le job avec ID 4
        $job = $this->jobRepository->find(4);

        if (!$job) {
            $io->error('Job non trouvé!');
            return Command::FAILURE;
        }

        $io->info('Job: ' . $job->getName());
        $io->info('Répertoire de sortie: ' . $job->getOutputDirectory());

        // Tester la surveillance des fichiers
        $io->section('Surveillance des fichiers...');
        $newFiles = $this->fileWatcherService->watchJobResults($job);

        $io->success('Nombre de nouveaux fichiers détectés: ' . count($newFiles));

        if (!empty($newFiles)) {
            $io->section('Fichiers détectés:');
            foreach ($newFiles as $file) {
                $io->writeln('- ' . $file->getFilename() . ' (' . $file->getFilePath() . ')');
            }
        }

        return Command::SUCCESS;
    }
}