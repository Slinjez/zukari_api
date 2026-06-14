<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FoodLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: FoodLogRepository::class)]
#[ORM\Table(
    name: 'food_logs',
    indexes: [
        new ORM\Index(name: 'idx_food_user_logged_at', columns: ['user_id', 'logged_at']),
        new ORM\Index(name: 'idx_food_user_meal_type', columns: ['user_id', 'meal_type']),
    ],
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'uniq_food_user_client_uuid', columns: ['user_id', 'client_uuid']),
    ]
)]
class FoodLog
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

    #[ORM\Column(length: 40, options: ['default' => 'meal'])]
    private string $mealType = 'meal';

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(type: Types::DECIMAL, precision: 7, scale: 2, nullable: true)]
    private ?string $carbsGrams = null;

    #[ORM\Column(nullable: true)]
    private ?int $calories = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photoUrl = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $notes = null;

    #[ORM\Column(length: 40, options: ['default' => 'manual'])]
    private string $source = 'manual';

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $extraData = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $loggedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->loggedAt = $now;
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

    public function getMealType(): string
    {
        return $this->mealType;
    }

    public function setMealType(string $mealType): self
    {
        $allowed = ['breakfast', 'lunch', 'dinner', 'snack', 'drink', 'meal', 'other'];
        $this->mealType = in_array($mealType, $allowed, true) ? $mealType : 'meal';
        $this->touch();

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = trim($description);
        $this->touch();

        return $this;
    }

    public function getCarbsGrams(): ?string
    {
        return $this->carbsGrams;
    }

    public function setCarbsGrams(float|string|null $carbsGrams): self
    {
        $this->carbsGrams = $carbsGrams !== null && $carbsGrams !== ''
            ? number_format((float) $carbsGrams, 2, '.', '')
            : null;
        $this->touch();

        return $this;
    }

    public function getCalories(): ?int
    {
        return $this->calories;
    }

    public function setCalories(int|string|null $calories): self
    {
        $this->calories = $calories !== null && $calories !== '' ? max(0, (int) $calories) : null;
        $this->touch();

        return $this;
    }

    public function getPhotoUrl(): ?string
    {
        return $this->photoUrl;
    }

    public function setPhotoUrl(?string $photoUrl): self
    {
        $photoUrl = $photoUrl !== null ? trim($photoUrl) : null;
        $this->photoUrl = $photoUrl !== '' ? mb_substr((string) $photoUrl, 0, 255) : null;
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

    public function getLoggedAt(): \DateTimeImmutable
    {
        return $this->loggedAt;
    }

    public function setLoggedAt(\DateTimeImmutable $loggedAt): self
    {
        $this->loggedAt = $loggedAt;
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
            'mealType' => $this->mealType,
            'description' => $this->description,
            'carbsGrams' => $this->carbsGrams !== null ? (float) $this->carbsGrams : null,
            'calories' => $this->calories,
            'photoUrl' => $this->photoUrl,
            'notes' => $this->notes,
            'source' => $this->source,
            'extraData' => $this->extraData,
            'loggedAt' => $this->loggedAt->format(DATE_ATOM),
            'createdAt' => $this->createdAt->format(DATE_ATOM),
            'updatedAt' => $this->updatedAt->format(DATE_ATOM),
        ];
    }

    private function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
