<?php

namespace App\Service;

use App\Entity\Job;
use App\Entity\JobLog;
use App\Repository\JobRepository;
use App\Repository\JobLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class JobManagerService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private JobRepository $jobRepository,
        private JobLogRepository $jobLogRepository,
        private JobExecutorService $jobExecutor,
        private LoggerInterface $logger
    ) {
    }

    /**
     * Lance un job par son nom
     */
    public function runJobByName(string $jobName, array $parameters = []): ?JobLog
    {
        $job = $this->jobRepository->findByName($jobName);
        
        if (!$job) {
            $this->logger->error('Job non trouvé', ['job_name' => $jobName]);
            return null;
        }

        return $this->runJob($job, $parameters);
    }

    /**
     * Lance un job par son ID
     */
    public function runJobById(int $jobId, array $parameters = []): ?JobLog
    {
        $job = $this->jobRepository->find($jobId);
        
        if (!$job) {
            $this->logger->error('Job non trouvé', ['job_id' => $jobId]);
            return null;
        }

        return $this->runJob($job, $parameters);
    }

    /**
     * Lance un job
     */
    public function runJob(Job $job, array $parameters = []): ?JobLog
    {
        if (!$this->jobExecutor->canExecuteJob($job)) {
            $this->logger->warning('Job ne peut pas être exécuté', [
                'job_id' => $job->getId(),
                'job_name' => $job->getName(),
                'is_active' => $job->isActive()
            ]);
            return null;
        }

        $this->logger->info('Lancement du job', [
            'job_id' => $job->getId(),
            'job_name' => $job->getName(),
            'parameters' => $parameters
        ]);

        return $this->jobExecutor->executeJob($job, $parameters);
    }

    /**
     * Annule un job en cours
     */
    public function cancelJob(int $jobLogId): bool
    {
        $jobLog = $this->jobLogRepository->find($jobLogId);
        
        if (!$jobLog) {
            $this->logger->error('JobLog non trouvé', ['job_log_id' => $jobLogId]);
            return false;
        }

        return $this->jobExecutor->cancelJob($jobLog);
    }

    /**
     * Obtient le statut de tous les jobs
     */
    public function getAllJobsStatus(): array
    {
        $jobs = $this->jobRepository->findAll();
        $statuses = [];

        foreach ($jobs as $job) {
            $statuses[] = [
                'job' => $job,
                'status' => $this->jobExecutor->getJobStatus($job)
            ];
        }

        return $statuses;
    }

    /**
     * Obtient le statut des jobs actifs
     */
    public function getActiveJobsStatus(): array
    {
        $jobs = $this->jobRepository->findBy(['isActive' => true]);
        $statuses = [];

        foreach ($jobs as $job) {
            $statuses[] = [
                'job' => $job,
                'status' => $this->jobExecutor->getJobStatus($job)
            ];
        }

        return $statuses;
    }

    /**
     * Obtient les jobs en cours d'exécution
     */
    public function getRunningJobs(): array
    {
        $runningLogs = $this->jobLogRepository->findRunningLogs();
        $runningJobs = [];

        foreach ($runningLogs as $log) {
            $runningJobs[] = [
                'job' => $log->getJob(),
                'log' => $log,
                'duration' => $log->getDuration()
            ];
        }

        return $runningJobs;
    }

    /**
     * Obtient l'historique des exécutions d'un job
     */
    public function getJobHistory(Job $job, int $limit = 10): array
    {
        return $this->jobLogRepository->findByJobOrderedByDate($job, $limit);
    }

    /**
     * Obtient les logs récents
     */
    public function getRecentLogs(int $limit = 20): array
    {
        return $this->jobLogRepository->findRecentLogs($limit);
    }

    /**
     * Nettoie les anciens logs
     */
    public function cleanOldLogs(\DateTime $beforeDate): int
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        $query = $qb->delete(JobLog::class, 'jl')
            ->where('jl.startedAt < :beforeDate')
            ->andWhere('jl.status IN (:completedStatuses)')
            ->setParameter('beforeDate', $beforeDate)
            ->setParameter('completedStatuses', [
                JobLog::STATUS_COMPLETED,
                JobLog::STATUS_FAILED,
                JobLog::STATUS_CANCELLED
            ])
            ->getQuery();

        $deletedCount = $query->execute();
        
        $this->logger->info('Nettoyage des anciens logs', [
            'deleted_count' => $deletedCount,
            'before_date' => $beforeDate->format('Y-m-d H:i:s')
        ]);

        return $deletedCount;
    }

    /**
     * Vérifie l'état de santé du système
     */
    public function getSystemHealth(): array
    {
        $totalJobs = $this->jobRepository->count([]);
        $activeJobs = $this->jobRepository->count(['isActive' => true]);
        $runningJobs = count($this->jobLogRepository->findRunningLogs());
        
        // Compter les jobs par statut dans les dernières 24h
        $yesterday = new \DateTime('-24 hours');
        $recentLogs = $this->jobLogRepository->findRecentLogs(1000, $yesterday);
        
        $statusCounts = [
            JobLog::STATUS_COMPLETED => 0,
            JobLog::STATUS_FAILED => 0,
            JobLog::STATUS_CANCELLED => 0
        ];

        foreach ($recentLogs as $log) {
            if (isset($statusCounts[$log->getStatus()])) {
                $statusCounts[$log->getStatus()]++;
            }
        }

        return [
            'total_jobs' => $totalJobs,
            'active_jobs' => $activeJobs,
            'running_jobs' => $runningJobs,
            'last_24h_stats' => $statusCounts,
            'success_rate' => $this->calculateSuccessRate($recentLogs)
        ];
    }

    /**
     * Calcule le taux de succès
     */
    private function calculateSuccessRate(array $logs): float
    {
        if (empty($logs)) {
            return 0.0;
        }

        $completed = array_filter($logs, fn($log) => $log->getStatus() === JobLog::STATUS_COMPLETED);
        
        return (count($completed) / count($logs)) * 100;
    }
}