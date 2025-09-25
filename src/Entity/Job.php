<?php

namespace App\Entity;

use App\Repository\JobRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: JobRepository::class)]
#[ORM\Table(name: 'jobs')]
#[ORM\HasLifecycleCallbacks]
class Job
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(length: 500)]
    private ?string $command = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $parameters = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $outputDirectory = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $filePattern = null;

    #[ORM\Column(nullable: true)]
    private ?int $maxExecutionTime = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isActive = true;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private ?\DateTimeInterface $updatedAt = null;

    /**
     * @var Collection<int, JobLog>
     */
    #[ORM\OneToMany(targetEntity: JobLog::class, mappedBy: 'job', orphanRemoval: true)]
    private Collection $jobLogs;

    /**
     * @var Collection<int, ResultFile>
     */
    #[ORM\OneToMany(targetEntity: ResultFile::class, mappedBy: 'job', orphanRemoval: true)]
    private Collection $resultFiles;

    public function __construct()
    {
        $this->jobLogs = new ArrayCollection();
        $this->resultFiles = new ArrayCollection();
        $this->createdAt = new \DateTime();
        $this->updatedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCommand(): ?string
    {
        return $this->command;
    }

    public function setCommand(string $command): static
    {
        $this->command = $command;

        return $this;
    }

    public function getParameters(): ?string
    {
        return $this->parameters;
    }

    public function setParameters(?string $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    public function getOutputDirectory(): ?string
    {
        return $this->outputDirectory;
    }

    public function setOutputDirectory(?string $outputDirectory): static
    {
        $this->outputDirectory = $outputDirectory;

        return $this;
    }

    public function getFilePattern(): ?string
    {
        return $this->filePattern;
    }

    public function setFilePattern(?string $filePattern): static
    {
        $this->filePattern = $filePattern;

        return $this;
    }

    public function getMaxExecutionTime(): ?int
    {
        return $this->maxExecutionTime;
    }

    public function setMaxExecutionTime(?int $maxExecutionTime): static
    {
        $this->maxExecutionTime = $maxExecutionTime;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeInterface
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeInterface $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function setUpdatedAtValue(): void
    {
        $this->updatedAt = new \DateTime();
    }

    /**
     * @return Collection<int, JobLog>
     */
    public function getJobLogs(): Collection
    {
        return $this->jobLogs;
    }

    public function addJobLog(JobLog $jobLog): static
    {
        if (!$this->jobLogs->contains($jobLog)) {
            $this->jobLogs->add($jobLog);
            $jobLog->setJob($this);
        }

        return $this;
    }

    public function removeJobLog(JobLog $jobLog): static
    {
        if ($this->jobLogs->removeElement($jobLog)) {
            // set the owning side to null (unless already changed)
            if ($jobLog->getJob() === $this) {
                $jobLog->setJob(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ResultFile>
     */
    public function getResultFiles(): Collection
    {
        return $this->resultFiles;
    }

    public function addResultFile(ResultFile $resultFile): static
    {
        if (!$this->resultFiles->contains($resultFile)) {
            $this->resultFiles->add($resultFile);
            $resultFile->setJob($this);
        }

        return $this;
    }

    public function removeResultFile(ResultFile $resultFile): static
    {
        if ($this->resultFiles->removeElement($resultFile)) {
            // set the owning side to null (unless already changed)
            if ($resultFile->getJob() === $this) {
                $resultFile->setJob(null);
            }
        }

        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? '';
    }

    /**
     * Retourne le dernier log du job
     */
    public function getLatestLog(): ?JobLog
    {
        $logs = $this->jobLogs->toArray();
        if (empty($logs)) {
            return null;
        }

        usort($logs, function(JobLog $a, JobLog $b) {
            return $b->getStartedAt() <=> $a->getStartedAt();
        });

        return $logs[0];
    }

    /**
     * Retourne le statut actuel du job
     */
    public function getCurrentStatus(): ?string
    {
        $latestLog = $this->getLatestLog();
        return $latestLog ? $latestLog->getStatus() : null;
    }
}