<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\GlucoseLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GlucoseLogRepository::class)]
#[ORM\Table(
    name: 'glucose_logs',
    indexes: [
        new ORM\Index(name: 'idx_glucose_user_measured_at', columns: ['user_id', 'measured_at']),
        new ORM\Index(name: 'idx_glucose_user_reading_type', columns: ['user_id', 'reading_type']),
    ],
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'uniq_glucose_user_client_uuid', columns: ['user_id', 'client_uuid']),
    ]
)]
class GlucoseLog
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

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    private string $valueMmol = '0.00';

    #[ORM\Column(type: Types::DECIMAL, precision: 7, scale: 2)]
    private string $rawValue = '0.00';

    #[ORM\Column(length: 12, options: ['default' => 'mmol/L'])]
    private string $unit = 'mmol/L';

    #[ORM\Column(length: 40, options: ['default' => 'random'])]
    private string $readingType = 'random';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 40, options: ['default' => 'manual'])]
    private string $source = 'manual';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $extraData = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $measuredAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->measuredAt = $now;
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

    public function getValueMmol(): string
    {
        return $this->valueMmol;
    }

    public function setValueMmol(float|string $valueMmol): self
    {
        $this->valueMmol = number_format((float) $valueMmol, 2, '.', '');
        $this->touch();

        return $this;
    }

    public function getRawValue(): string
    {
        return $this->rawValue;
    }

    public function setRawValue(float|string $rawValue): self
    {
        $this->rawValue = number_format((float) $rawValue, 2, '.', '');
        $this->touch();

        return $this;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function setUnit(string $unit): self
    {
        $unit = trim($unit) ?: 'mmol/L';
        $this->unit = mb_substr($unit, 0, 12);
        $this->touch();

        return $this;
    }

    public function getReadingType(): string
    {
        return $this->readingType;
    }

    public function setReadingType(string $readingType): self
    {
        $allowed = ['fasting', 'before_meal', 'after_meal', 'bedtime', 'random', 'correction', 'exercise'];
        $this->readingType = in_array($readingType, $allowed, true) ? $readingType : 'random';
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

    public function getMeasuredAt(): \DateTimeImmutable
    {
        return $this->measuredAt;
    }

    public function setMeasuredAt(\DateTimeImmutable $measuredAt): self
    {
        $this->measuredAt = $measuredAt;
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
            'valueMmol' => (float) $this->valueMmol,
            'rawValue' => (float) $this->rawValue,
            'unit' => $this->unit,
            'readingType' => $this->readingType,
            'notes' => $this->notes,
            'source' => $this->source,
            'extraData' => $this->extraData,
            'measuredAt' => $this->measuredAt->format(DATE_ATOM),
            'createdAt' => $this->createdAt->format(DATE_ATOM),
            'updatedAt' => $this->updatedAt->format(DATE_ATOM),
        ];
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
