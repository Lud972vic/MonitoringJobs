<?php

namespace App\Controller;

use App\Entity\Job;
use App\Entity\JobLog;
use App\Entity\ResultFile;
use App\Service\JobExecutorService;
use App\Service\JobManagerService;
use App\Service\FileWatcherService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/monitoring')]
class JobMonitoringController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private JobExecutorService $jobExecutor;
    private JobManagerService $jobManager;
    private FileWatcherService $fileWatcher;

    public function __construct(
        EntityManagerInterface $entityManager,
        JobExecutorService $jobExecutor,
        JobManagerService $jobManager,
        FileWatcherService $fileWatcher
    ) {
        $this->entityManager = $entityManager;
        $this->jobExecutor = $jobExecutor;
        $this->jobManager = $jobManager;
        $this->fileWatcher = $fileWatcher;
    }

    #[Route('/', name: 'job_monitoring_dashboard')]
    public function dashboard(): Response
    {
        $jobs = $this->entityManager->getRepository(Job::class)->findBy(
            ['isActive' => true],
            ['createdAt' => 'DESC']
        );

        return $this->render('monitoring/dashboard.html.twig', [
            'jobs' => $jobs,
        ]);
    }

    #[Route('/job/{id}', name: 'job_monitoring_detail')]
    public function jobDetail(Job $job): Response
    {
        // Surveiller les nouveaux fichiers avant d'afficher la page
        $this->fileWatcher->watchJobResults($job);
        
        // Rafraîchir l'entité pour s'assurer que les relations sont à jour
        $this->entityManager->refresh($job);
        
        $logs = $this->entityManager->getRepository(JobLog::class)->findBy(
            ['job' => $job],
            ['startedAt' => 'DESC']
        );

        return $this->render('monitoring/job_detail.html.twig', [
            'job' => $job,
            'logs' => $logs,
        ]);
    }

    #[Route('/api/jobs', name: 'api_jobs_list', methods: ['GET'])]
    public function apiJobsList(): JsonResponse
    {
        $jobs = $this->entityManager->getRepository(Job::class)->findBy(
            ['isActive' => true],
            ['createdAt' => 'DESC']
        );

        $data = [];
        foreach ($jobs as $job) {
            $latestLog = $job->getLatestLog();
            $data[] = [
                'id' => $job->getId(),
                'name' => $job->getName(),
                'description' => $job->getDescription(),
                'status' => $job->getCurrentStatus(),
                'latest_execution' => $latestLog ? $latestLog->getStartedAt()->format('Y-m-d H:i:s') : null,
                'result_files_count' => $job->getResultFiles()->count(),
            ];
        }

        return new JsonResponse($data);
    }

    #[Route('/api/job/{id}/execute', name: 'api_job_execute', methods: ['POST'])]
    public function apiExecuteJob(Job $job): JsonResponse
    {
        try {
            $jobLog = $this->jobManager->runJob($job);
            
            if ($jobLog) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Job lancé avec succès',
                    'job_log_id' => $jobLog->getId(),
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le job ne peut pas être exécuté actuellement',
                ], 400);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors du lancement du job: ' . $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/api/job/{id}/cancel/{logId}', name: 'api_job_cancel', methods: ['POST'])]
    public function apiCancelJob(Job $job, int $logId): JsonResponse
    {
        try {
            $cancelled = $this->jobManager->cancelJob($logId);
            
            if ($cancelled) {
                return new JsonResponse([
                    'success' => true,
                    'message' => 'Job annulé avec succès',
                ]);
            } else {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Impossible d\'annuler le job',
                ]);
            }
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de l\'annulation du job: ' . $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/api/log/{id}/output', name: 'api_log_output', methods: ['GET'])]
    public function apiLogOutput(int $id): JsonResponse
    {
        try {
            $jobLog = $this->entityManager->getRepository(JobLog::class)->find($id);
            if (!$jobLog) {
                return new JsonResponse(['success' => false, 'message' => 'Log non trouvé'], 404);
            }

            return new JsonResponse([
                'success' => true,
                'output' => $jobLog->getOutput() ?? 'Aucune sortie disponible',
                'error_output' => $jobLog->getErrorOutput() ?? '',
                'status' => $jobLog->getStatus(),
                'exit_code' => $jobLog->getExitCode()
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la récupération de la sortie: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/api/job/{id}/status', name: 'api_job_status', methods: ['GET'])]
    public function apiJobStatus(Job $job): JsonResponse
    {
        $latestLog = $job->getLatestLog();
        
        if (!$latestLog) {
            return new JsonResponse([
                'status' => 'never_executed',
                'message' => 'Ce job n\'a jamais été exécuté',
            ]);
        }

        $data = [
            'status' => $latestLog->getStatus(),
            'started_at' => $latestLog->getStartedAt()->format('Y-m-d H:i:s'),
            'finished_at' => $latestLog->getFinishedAt() ? $latestLog->getFinishedAt()->format('Y-m-d H:i:s') : null,
            'duration' => $latestLog->getDurationFormatted(),
            'exit_code' => $latestLog->getExitCode(),
            'output' => $latestLog->getOutput(),
            'error_output' => $latestLog->getErrorOutput(),
        ];

        return new JsonResponse($data);
    }

    #[Route('/api/job/{id}/logs', name: 'api_job_logs', methods: ['GET'])]
    public function apiJobLogs(Job $job, Request $request): JsonResponse
    {
        $limit = $request->query->getInt('limit', 10);
        $offset = $request->query->getInt('offset', 0);

        $logs = $this->entityManager->getRepository(JobLog::class)
            ->createQueryBuilder('jl')
            ->where('jl.job = :job')
            ->setParameter('job', $job)
            ->orderBy('jl.startedAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();

        $data = [];
        foreach ($logs as $log) {
            $data[] = [
                'id' => $log->getId(),
                'status' => $log->getStatus(),
                'status_label' => $log->getStatusLabel(),
                'started_at' => $log->getStartedAt()->format('Y-m-d H:i:s'),
                'finished_at' => $log->getFinishedAt() ? $log->getFinishedAt()->format('Y-m-d H:i:s') : null,
                'duration' => $log->getDurationFormatted(),
                'exit_code' => $log->getExitCode(),
            ];
        }

        return new JsonResponse($data);
    }

    #[Route('/api/job/{id}/files', name: 'api_job_files', methods: ['GET'])]
    public function apiJobFiles(Job $job): JsonResponse
    {
        // Surveiller les nouveaux fichiers
        $newFiles = $this->fileWatcher->watchJobResults($job);
        
        $files = [];
        foreach ($job->getResultFiles() as $file) {
            $files[] = [
                'id' => $file->getId(),
                'filename' => $file->getFilename(),
                'file_path' => $file->getFilePath(),
                'file_size' => $file->getFileSize(),
                'file_size_formatted' => $file->getFileSizeFormatted(),
                'created_at' => $file->getCreatedAt()->format('Y-m-d H:i:s'),
                'exists' => $file->exists(),
                'metadata' => $file->getMetadata() ? json_decode($file->getMetadata(), true) : null,
            ];
        }

        return new JsonResponse([
            'files' => $files,
            'new_files_detected' => count($newFiles),
        ]);
    }



    #[Route('/download/file/{id}', name: 'download_file', methods: ['GET'])]
    public function downloadFile(ResultFile $file): Response
    {
        $filePath = $file->getFullPath();
        
        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Le fichier demandé n\'existe pas.');
        }

        return $this->file($filePath, $file->getFilename());
    }
}