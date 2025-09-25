<?php

namespace App\Service;

use App\Entity\Job;
use App\Entity\JobLog;
use App\Repository\JobLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Process\Process;

class JobExecutorService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private JobLogRepository $jobLogRepository,
        private LoggerInterface $logger,
        private string $projectDir
    ) {
    }

    /**
     * Exécute un job de manière asynchrone
     */
    public function executeJob(Job $job, array $additionalParams = []): JobLog
    {
        // Créer un nouveau log pour ce job
        $jobLog = new JobLog();
        $jobLog->setJob($job);
        $jobLog->setStatus(JobLog::STATUS_PENDING);
        $jobLog->setStartedAt(new \DateTime());

        // Construire la commande complète
        $command = $this->buildCommand($job, $additionalParams);
        $jobLog->setExecutedCommand($command);

        $this->entityManager->persist($jobLog);
        $this->entityManager->flush();

        // Exécuter le job en arrière-plan
        $this->runJobAsync($jobLog);

        return $jobLog;
    }

    /**
     * Construit la commande à exécuter
     */
    private function buildCommand(Job $job, array $additionalParams = []): string
    {
        $command = $job->getCommand();
        
        // Ajouter les paramètres du job
        if ($job->getParameters()) {
            $command .= ' ' . $job->getParameters();
        }

        // Ajouter les paramètres additionnels
        if (!empty($additionalParams)) {
            $command .= ' ' . implode(' ', $additionalParams);
        }

        return $command;
    }

    /**
     * Exécute le job de manière asynchrone
     */
    private function runJobAsync(JobLog $jobLog): void
    {
        // Marquer le job comme en cours
        $jobLog->setStatus(JobLog::STATUS_RUNNING);
        $this->entityManager->flush();

        $job = $jobLog->getJob();
        $command = $jobLog->getExecutedCommand();

        try {
            // Créer le processus
            $process = Process::fromShellCommandline($command);
            
            // Définir le répertoire de travail
            $workingDirectory = $job->getOutputDirectory() ?: $this->projectDir;
            $process->setWorkingDirectory($workingDirectory);

            // Définir le timeout
            if ($job->getMaxExecutionTime()) {
                $process->setTimeout($job->getMaxExecutionTime());
            }

            $this->logger->info('Démarrage du job', [
                'job_id' => $job->getId(),
                'job_name' => $job->getName(),
                'command' => $command
            ]);

            // Exécuter le processus
            $process->run();

            // Mettre à jour le log avec les résultats
            $jobLog->setFinishedAt(new \DateTime());
            $jobLog->setExitCode($process->getExitCode());
            $jobLog->setOutput($process->getOutput());
            $jobLog->setErrorOutput($process->getErrorOutput());

            // Déterminer le statut final
            if ($process->isSuccessful()) {
                $jobLog->setStatus(JobLog::STATUS_COMPLETED);
                $this->logger->info('Job terminé avec succès', [
                    'job_id' => $job->getId(),
                    'exit_code' => $process->getExitCode()
                ]);
            } else {
                $jobLog->setStatus(JobLog::STATUS_FAILED);
                $this->logger->error('Job échoué', [
                    'job_id' => $job->getId(),
                    'exit_code' => $process->getExitCode(),
                    'error' => $process->getErrorOutput()
                ]);
            }

        } catch (\Exception $e) {
            $jobLog->setFinishedAt(new \DateTime());
            $jobLog->setStatus(JobLog::STATUS_FAILED);
            $jobLog->setErrorOutput($e->getMessage());
            
            $this->logger->error('Erreur lors de l\'exécution du job', [
                'job_id' => $job->getId(),
                'error' => $e->getMessage()
            ]);
        }

        $this->entityManager->flush();
    }

    /**
     * Annule un job en cours d'exécution
     */
    public function cancelJob(JobLog $jobLog): bool
    {
        if ($jobLog->getStatus() !== JobLog::STATUS_RUNNING) {
            return false;
        }

        $jobLog->setStatus(JobLog::STATUS_CANCELLED);
        $jobLog->setFinishedAt(new \DateTime());
        
        $this->entityManager->flush();

        $this->logger->info('Job annulé', [
            'job_log_id' => $jobLog->getId(),
            'job_id' => $jobLog->getJob()->getId()
        ]);

        return true;
    }

    /**
     * Vérifie si un job peut être exécuté
     */
    public function canExecuteJob(Job $job): bool
    {
        if (!$job->isActive()) {
            return false;
        }

        // Vérifier s'il n'y a pas déjà un job en cours pour ce job
        $runningLogs = $this->jobLogRepository->findRunningLogs($job);
        
        return empty($runningLogs);
    }

    /**
     * Obtient le statut d'exécution d'un job
     */
    public function getJobStatus(Job $job): array
    {
        $latestLog = $this->jobLogRepository->findLatestByJob($job);
        
        if (!$latestLog) {
            return [
                'status' => 'never_run',
                'last_execution' => null,
                'can_execute' => $this->canExecuteJob($job)
            ];
        }

        return [
            'status' => $latestLog->getStatus(),
            'last_execution' => $latestLog->getStartedAt(),
            'last_log' => $latestLog,
            'can_execute' => $this->canExecuteJob($job)
        ];
    }
}