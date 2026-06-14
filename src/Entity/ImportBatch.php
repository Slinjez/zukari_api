<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\ImportBatchRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ImportBatchRepository::class)]
#[ORM\Table(
    name: 'import_batches',
    indexes: [
        new ORM\Index(name: 'idx_import_batch_user_created', columns: ['user_id', 'created_at']),
        new ORM\Index(name: 'idx_import_batch_status', columns: ['status']),
    ]
)]
class ImportBatch
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 40, options: ['default' => 'combined'])]
    private string $importType = 'combined';

    #[ORM\Column(length: 40, options: ['default' => 'mobile_sync'])]
    private string $source = 'mobile_sync';

    #[ORM\Column(length: 20, options: ['default' => 'pending'])]
    private string $status = 'pending';

    #[ORM\Column(options: ['default' => 0])]
    private int $totalRecords = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $importedRecords = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $skippedRecords = 0;

    #[ORM\Column(options: ['default' => 0])]
    private int $failedRecords = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $errorSummary = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $completedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;

        return $this;
    }

    public function setImportType(string $importType): self
    {
        $this->importType = mb_substr(trim($importType) ?: 'combined', 0, 40);

        return $this;
    }

    public function setSource(string $source): self
    {
        $this->source = mb_substr(trim($source) ?: 'mobile_sync', 0, 40);

        return $this;
    }

    public function finish(int $total, int $imported, int $skipped, int $failed, ?string $errorSummary = null): self
    {
        $this->totalRecords = $total;
        $this->importedRecords = $imported;
        $this->skippedRecords = $skipped;
        $this->failedRecords = $failed;
        $this->errorSummary = $errorSummary;
        $this->status = $failed > 0 ? ($imported > 0 ? 'partial' : 'failed') : 'completed';
        $this->completedAt = new \DateTimeImmutable();

        return $this;
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'importType' => $this->importType,
            'source' => $this->source,
            'status' => $this->status,
            'totalRecords' => $this->totalRecords,
            'importedRecords' => $this->importedRecords,
            'skippedRecords' => $this->skippedRecords,
            'failedRecords' => $this->failedRecords,
            'errorSummary' => $this->errorSummary,
            'createdAt' => $this->createdAt->format(DATE_ATOM),
            'completedAt' => $this->completedAt?->format(DATE_ATOM),
        ];
    }
}
