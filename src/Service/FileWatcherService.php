<?php

namespace App\Service;

use App\Entity\Job;
use App\Entity\ResultFile;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;
use Psr\Log\LoggerInterface;

class FileWatcherService
{
    private EntityManagerInterface $entityManager;
    private Filesystem $filesystem;
    private LoggerInterface $logger;

    public function __construct(
        EntityManagerInterface $entityManager,
        LoggerInterface $logger
    ) {
        $this->entityManager = $entityManager;
        $this->filesystem = new Filesystem();
        $this->logger = $logger;
    }

    /**
     * Surveille les fichiers de résultats pour un job donné
     */
    public function watchJobResults(Job $job): array
    {
        $outputDirectory = $job->getOutputDirectory();
        
        if (!$outputDirectory || !$this->filesystem->exists($outputDirectory)) {
            $this->logger->warning('Output directory not found for job', [
                'job_id' => $job->getId(),
                'directory' => $outputDirectory
            ]);
            return [];
        }

        $finder = new Finder();
        $finder->files()->in($outputDirectory);
        
        // Appliquer le pattern de fichier si défini
        if ($job->getFilePattern()) {
            $finder->name($job->getFilePattern());
        }

        $newFiles = [];
        $existingFiles = $this->getExistingResultFiles($job);

        foreach ($finder as $file) {
            $filePath = $file->getRealPath();
            $fileName = $file->getFilename();
            
            // Vérifier si le fichier n'est pas déjà enregistré
            if (!$this->isFileAlreadyRegistered($existingFiles, $filePath)) {
                $resultFile = $this->createResultFile($job, $filePath, $fileName);
                $newFiles[] = $resultFile;
                
                $this->logger->info('New result file detected', [
                    'job_id' => $job->getId(),
                    'file_path' => $filePath
                ]);
            }
        }

        if (!empty($newFiles)) {
            $this->entityManager->flush();
        }

        return $newFiles;
    }

    /**
     * Surveille tous les jobs actifs
     */
    public function watchAllActiveJobs(): array
    {
        $jobRepository = $this->entityManager->getRepository(Job::class);
        $activeJobs = $jobRepository->findBy(['isActive' => true]);

        $allNewFiles = [];
        foreach ($activeJobs as $job) {
            $newFiles = $this->watchJobResults($job);
            $allNewFiles = array_merge($allNewFiles, $newFiles);
        }

        return $allNewFiles;
    }

    /**
     * Analyse un fichier de résultat pour extraire des métadonnées
     */
    public function analyzeResultFile(ResultFile $resultFile): array
    {
        $filePath = $resultFile->getFilePath();
        
        if (!$this->filesystem->exists($filePath)) {
            return ['error' => 'File not found'];
        }

        $fileInfo = [
            'size' => filesize($filePath),
            'modified_at' => new \DateTime('@' . filemtime($filePath)),
            'extension' => pathinfo($filePath, PATHINFO_EXTENSION),
            'mime_type' => mime_content_type($filePath) ?: 'unknown'
        ];

        // Analyse spécifique selon le type de fichier
        switch (strtolower($fileInfo['extension'])) {
            case 'txt':
            case 'log':
                $fileInfo['line_count'] = $this->countLines($filePath);
                break;
            case 'csv':
                $fileInfo['line_count'] = $this->countLines($filePath);
                $fileInfo['columns'] = $this->getCsvColumns($filePath);
                break;
            case 'json':
                $fileInfo['is_valid_json'] = $this->isValidJson($filePath);
                break;
        }

        // Mettre à jour les métadonnées du fichier
        $resultFile->setMetadata(json_encode($fileInfo));
        $this->entityManager->flush();

        return $fileInfo;
    }

    /**
     * Nettoie les anciens fichiers de résultats
     */
    public function cleanupOldFiles(int $daysOld = 30): int
    {
        $cutoffDate = new \DateTime("-{$daysOld} days");
        
        $resultFileRepository = $this->entityManager->getRepository(ResultFile::class);
        $oldFiles = $resultFileRepository->createQueryBuilder('rf')
            ->where('rf.createdAt < :cutoff')
            ->setParameter('cutoff', $cutoffDate)
            ->getQuery()
            ->getResult();

        $deletedCount = 0;
        foreach ($oldFiles as $resultFile) {
            $filePath = $resultFile->getFilePath();
            
            // Supprimer le fichier physique s'il existe
            if ($this->filesystem->exists($filePath)) {
                $this->filesystem->remove($filePath);
            }
            
            // Supprimer l'enregistrement de la base de données
            $this->entityManager->remove($resultFile);
            $deletedCount++;
        }

        if ($deletedCount > 0) {
            $this->entityManager->flush();
            $this->logger->info('Cleaned up old result files', ['count' => $deletedCount]);
        }

        return $deletedCount;
    }

    private function getExistingResultFiles(Job $job): array
    {
        return $this->entityManager->getRepository(ResultFile::class)
            ->findBy(['job' => $job]);
    }

    private function isFileAlreadyRegistered(array $existingFiles, string $filePath): bool
    {
        foreach ($existingFiles as $existingFile) {
            if ($existingFile->getFilePath() === $filePath) {
                return true;
            }
        }
        return false;
    }

    private function createResultFile(Job $job, string $filePath, string $fileName): ResultFile
    {
        $resultFile = new ResultFile();
        $resultFile->setJob($job);
        $resultFile->setFileName($fileName);
        $resultFile->setFilePath($filePath);
        $resultFile->setFileSize(filesize($filePath));
        $resultFile->setCreatedAt(new \DateTime());

        $this->entityManager->persist($resultFile);
        $job->addResultFile($resultFile);

        return $resultFile;
    }

    private function countLines(string $filePath): int
    {
        $lineCount = 0;
        $handle = fopen($filePath, 'r');
        
        if ($handle) {
            while (($line = fgets($handle)) !== false) {
                $lineCount++;
            }
            fclose($handle);
        }
        
        return $lineCount;
    }

    private function getCsvColumns(string $filePath): array
    {
        $handle = fopen($filePath, 'r');
        $columns = [];
        
        if ($handle) {
            $firstLine = fgets($handle);
            if ($firstLine) {
                $columns = str_getcsv($firstLine);
            }
            fclose($handle);
        }
        
        return $columns;
    }

    private function isValidJson(string $filePath): bool
    {
        $content = file_get_contents($filePath);
        json_decode($content);
        return json_last_error() === JSON_ERROR_NONE;
    }
}