<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\InsulinLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InsulinLogRepository::class)]
#[ORM\Table(
    name: 'insulin_logs',
    indexes: [
        new ORM\Index(name: 'idx_insulin_user_taken_at', columns: ['user_id', 'taken_at']),
        new ORM\Index(name: 'idx_insulin_user_type', columns: ['user_id', 'insulin_type']),
    ],
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'uniq_insulin_user_client_uuid', columns: ['user_id', 'client_uuid']),
    ]
)]
class InsulinLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $clientUuid = null;

    #[ORM\Column(length: 80, nullable: true)]
    private ?string $insulinName = null;

    #[ORM\Column(length: 40, options: ['default' => 'rapid'])]
    private string $insulinType = 'rapid';

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $units = '0.00';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 40, options: ['default' => 'manual'])]
    private string $source = 'manual';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $extraData = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $takenAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->takenAt = $now;
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        $this->touch();

        return $this;
    }

    public function getClientUuid(): ?string
    {
        return $this->clientUuid;
    }

    public function setClientUuid(?string $clientUuid): self
    {
        $clientUuid = $clientUuid !== null ? trim($clientUuid) : null;
        $this->clientUuid = $clientUuid !== '' ? mb_substr((string) $clientUuid, 0, 64) : null;
        $this->touch();

        return $this;
    }

    public function getInsulinName(): ?string
    {
        return $this->insulinName;
    }

    public function setInsulinName(?string $insulinName): self
    {
        $insulinName = $insulinName !== null ? trim($insulinName) : null;
        $this->insulinName = $insulinName !== '' ? mb_substr((string) $insulinName, 0, 80) : null;
        $this->touch();

        return $this;
    }

    public function getInsulinType(): string
    {
        return $this->insulinType;
    }

    public function setInsulinType(string $insulinType): self
    {
        $allowed = ['rapid', 'long_acting', 'mixed', 'correction', 'basal', 'bolus', 'other'];
        $this->insulinType = in_array($insulinType, $allowed, true) ? $insulinType : 'other';
        $this->touch();

        return $this;
    }

    public function getUnits(): string
    {
        return $this->units;
    }

    public function setUnits(float|string $units): self
    {
        $this->units = number_format((float) $units, 2, '.', '');
        $this->touch();

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $notes = $notes !== null ? trim($notes) : null;
        $this->notes = $notes !== '' ? $notes : null;
        $this->touch();

        return $this;
    }

    public function getSource(): string
    {
        return $this->source;
    }

    public function setSource(string $source): self
    {
        $source = trim($source) ?: 'manual';
        $this->source = mb_substr($source, 0, 40);
        $this->touch();

        return $this;
    }

    public function getExtraData(): ?array
    {
        return $this->extraData;
    }

    public function setExtraData(?array $extraData): self
    {
        $this->extraData = $extraData;
        $this->touch();

        return $this;
    }

    public function getTakenAt(): \DateTimeImmutable
    {
        return $this->takenAt;
    }

    public function setTakenAt(\DateTimeImmutable $takenAt): self
    {
        $this->takenAt = $takenAt;
        $this->touch();

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'clientUuid' => $this->clientUuid,
            'insulinName' => $this->insulinName,
            'insulinType' => $this->insulinType,
            'units' => (float) $this->units,
            'notes' => $this->notes,
            'source' => $this->source,
            'extraData' => $this->extraData,
            'takenAt' => $this->takenAt->format(DATE_ATOM),
            'createdAt' => $this->createdAt->format(DATE_ATOM),
            'updatedAt' => $this->updatedAt->format(DATE_ATOM),
        ];
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
