<?php

namespace App\Repository;

use App\Entity\Job;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Job>
 */
class JobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Job::class);
    }

    /**
     * Trouve tous les jobs avec leurs derniers logs
     */
    public function findAllWithLatestLogs(): array
    {
        return $this->createQueryBuilder('j')
            ->leftJoin('j.jobLogs', 'jl')
            ->addSelect('jl')
            ->orderBy('j.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les jobs en cours d'exécution
     */
    public function findRunningJobs(): array
    {
        return $this->createQueryBuilder('j')
            ->innerJoin('j.jobLogs', 'jl')
            ->where('jl.status = :status')
            ->setParameter('status', 'en cours')
            ->andWhere('jl.endedAt IS NULL')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un job par son nom
     */
    public function findByName(string $name): ?Job
    {
        return $this->createQueryBuilder('j')
            ->where('j.name = :name')
            ->setParameter('name', $name)
            ->getQuery()
            ->getOneOrNullResult();
    }
}