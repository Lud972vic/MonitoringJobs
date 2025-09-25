<?php

namespace App\Repository;

use App\Entity\JobLog;
use App\Entity\Job;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<JobLog>
 */
class JobLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, JobLog::class);
    }

    /**
     * Trouve les logs d'un job spécifique, triés par date de début décroissante
     */
    public function findByJobOrderedByDate(Job $job): array
    {
        return $this->createQueryBuilder('jl')
            ->where('jl.job = :job')
            ->setParameter('job', $job)
            ->orderBy('jl.startedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve le dernier log d'un job
     */
    public function findLatestByJob(Job $job): ?JobLog
    {
        return $this->createQueryBuilder('jl')
            ->where('jl.job = :job')
            ->setParameter('job', $job)
            ->orderBy('jl.startedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve tous les logs en cours d'exécution
     */
    public function findAllRunningLogs(): array
    {
        return $this->createQueryBuilder('jl')
            ->where('jl.status = :status')
            ->setParameter('status', JobLog::STATUS_RUNNING)
            ->andWhere('jl.finishedAt IS NULL')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les logs en cours d'exécution pour un job spécifique
     */
    public function findRunningLogs(Job $job): array
    {
        return $this->createQueryBuilder('jl')
            ->where('jl.status = :status')
            ->andWhere('jl.job = :job')
            ->setParameter('status', JobLog::STATUS_RUNNING)
            ->setParameter('job', $job)
            ->andWhere('jl.finishedAt IS NULL')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les logs par statut
     */
    public function findByStatus(string $status): array
    {
        return $this->createQueryBuilder('jl')
            ->where('jl.status = :status')
            ->setParameter('status', $status)
            ->orderBy('jl.startedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les logs des dernières 24 heures
     */
    public function findRecentLogs(): array
    {
        $yesterday = new \DateTime('-24 hours');
        
        return $this->createQueryBuilder('jl')
            ->where('jl.startedAt >= :yesterday')
            ->setParameter('yesterday', $yesterday)
            ->orderBy('jl.startedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}