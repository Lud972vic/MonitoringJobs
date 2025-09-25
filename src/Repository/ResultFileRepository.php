<?php

namespace App\Repository;

use App\Entity\ResultFile;
use App\Entity\Job;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ResultFile>
 */
class ResultFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResultFile::class);
    }

    /**
     * Trouve les fichiers résultats d'un job spécifique
     */
    public function findByJob(Job $job): array
    {
        return $this->createQueryBuilder('rf')
            ->where('rf.job = :job')
            ->setParameter('job', $job)
            ->orderBy('rf.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un fichier résultat par job et nom de fichier
     */
    public function findByJobAndFilename(Job $job, string $filename): ?ResultFile
    {
        return $this->createQueryBuilder('rf')
            ->where('rf.job = :job')
            ->andWhere('rf.filename = :filename')
            ->setParameter('job', $job)
            ->setParameter('filename', $filename)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve les fichiers résultats créés récemment
     */
    public function findRecentFiles(\DateTime $since = null): array
    {
        if ($since === null) {
            $since = new \DateTime('-24 hours');
        }

        return $this->createQueryBuilder('rf')
            ->where('rf.createdAt >= :since')
            ->setParameter('since', $since)
            ->orderBy('rf.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les fichiers résultats d'un job
     */
    public function countByJob(Job $job): int
    {
        return $this->createQueryBuilder('rf')
            ->select('COUNT(rf.id)')
            ->where('rf.job = :job')
            ->setParameter('job', $job)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Supprime les anciens fichiers résultats (plus de X jours)
     */
    public function deleteOldFiles(int $daysOld = 30): int
    {
        $cutoffDate = new \DateTime("-{$daysOld} days");

        return $this->createQueryBuilder('rf')
            ->delete()
            ->where('rf.createdAt < :cutoffDate')
            ->setParameter('cutoffDate', $cutoffDate)
            ->getQuery()
            ->execute();
    }
}