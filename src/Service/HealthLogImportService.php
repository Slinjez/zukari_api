<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\FoodLog;
use App\Entity\GlucoseLog;
use App\Entity\InsulinLog;
use App\Entity\User;
use App\Repository\FoodLogRepository;
use App\Repository\GlucoseLogRepository;
use App\Repository\InsulinLogRepository;
use Doctrine\ORM\EntityManagerInterface;

final class HealthLogImportService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly GlucoseLogRepository $glucoseLogs,
        private readonly InsulinLogRepository $insulinLogs,
        private readonly FoodLogRepository $foodLogs,
    ) {
    }

    /** @param list<array<string, mixed>> $items */
    public function importGlucoseLogs(User $user, array $items, string $source = 'mobile_sync'): array
    {
        $result = $this->blankResult();

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $result['failed'][] = ['index' => $index, 'message' => 'Invalid glucose item.'];
                continue;
            }

            try {
                $log = $this->upsertGlucoseLog($user, $item, $source);
                $result['items'][] = $log->toApiArray();
                $result['imported']++;
            } catch (\Throwable $exception) {
                $result['failed'][] = ['index' => $index, 'message' => $exception->getMessage()];
            }
        }

        $this->em->flush();
        $result['failedCount'] = count($result['failed']);
        $result['total'] = count($items);

        return $result;
    }

    /** @param list<array<string, mixed>> $items */
    public function importInsulinLogs(User $user, array $items, string $source = 'mobile_sync'): array
    {
        $result = $this->blankResult();

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $result['failed'][] = ['index' => $index, 'message' => 'Invalid insulin item.'];
                continue;
            }

            try {
                $log = $this->upsertInsulinLog($user, $item, $source);
                $result['items'][] = $log->toApiArray();
                $result['imported']++;
            } catch (\Throwable $exception) {
                $result['failed'][] = ['index' => $index, 'message' => $exception->getMessage()];
            }
        }

        $this->em->flush();
        $result['failedCount'] = count($result['failed']);
        $result['total'] = count($items);

        return $result;
    }

    /** @param list<array<string, mixed>> $items */
    public function importFoodLogs(User $user, array $items, string $source = 'mobile_sync'): array
    {
        $result = $this->blankResult();

        foreach ($items as $index => $item) {
            if (!is_array($item)) {
                $result['failed'][] = ['index' => $index, 'message' => 'Invalid food item.'];
                continue;
            }

            try {
                $log = $this->upsertFoodLog($user, $item, $source);
                $result['items'][] = $log->toApiArray();
                $result['imported']++;
            } catch (\Throwable $exception) {
                $result['failed'][] = ['index' => $index, 'message' => $exception->getMessage()];
            }
        }

        $this->em->flush();
        $result['failedCount'] = count($result['failed']);
        $result['total'] = count($items);

        return $result;
    }

    /** @param array<string, mixed> $item */
    public function upsertGlucoseLog(User $user, array $item, string $fallbackSource = 'manual'): GlucoseLog
    {
        $clientUuid = $this->clientUuid($item);
        $log = $clientUuid ? $this->glucoseLogs->findOneByUserAndClientUuid($user, $clientUuid) : null;
        $log ??= new GlucoseLog();

        return $this->fillGlucoseLog($log, $user, $item, $fallbackSource);
    }

    /** @param array<string, mixed> $item */
    public function fillGlucoseLog(GlucoseLog $log, User $user, array $item, string $fallbackSource = 'manual'): GlucoseLog
    {
        $clientUuid = $this->clientUuid($item) ?? $log->getClientUuid();
        $rawValue = $this->numeric($item['value'] ?? $item['rawValue'] ?? $item['glucose'] ?? null, 'Glucose value is required.');
        $unit = trim((string) ($item['unit'] ?? 'mmol/L')) ?: 'mmol/L';
        $valueMmol = $this->glucoseToMmol($rawValue, $unit);

        if ($valueMmol < 1 || $valueMmol > 60) {
            throw new \InvalidArgumentException('Glucose value looks outside the supported range.');
        }

        $log
            ->setUser($user)
            ->setClientUuid($clientUuid)
            ->setRawValue($rawValue)
            ->setValueMmol($valueMmol)
            ->setUnit($unit)
            ->setReadingType((string) ($item['readingType'] ?? $item['type'] ?? 'random'))
            ->setNotes($this->nullableString($item['notes'] ?? null))
            ->setSource((string) ($item['source'] ?? $fallbackSource))
            ->setMeasuredAt($this->dateValue($item['measuredAt'] ?? $item['loggedAt'] ?? $item['createdAt'] ?? $item['timestamp'] ?? null))
            ->setExtraData($this->extraData($item));

        $this->em->persist($log);

        return $log;
    }

    /** @param array<string, mixed> $item */
    public function upsertInsulinLog(User $user, array $item, string $fallbackSource = 'manual'): InsulinLog
    {
        $clientUuid = $this->clientUuid($item);
        $log = $clientUuid ? $this->insulinLogs->findOneByUserAndClientUuid($user, $clientUuid) : null;
        $log ??= new InsulinLog();

        return $this->fillInsulinLog($log, $user, $item, $fallbackSource);
    }

    /** @param array<string, mixed> $item */
    public function fillInsulinLog(InsulinLog $log, User $user, array $item, string $fallbackSource = 'manual'): InsulinLog
    {
        $clientUuid = $this->clientUuid($item) ?? $log->getClientUuid();
        $units = $this->numeric($item['units'] ?? $item['dose'] ?? null, 'Insulin units are required.');

        if ($units <= 0 || $units > 300) {
            throw new \InvalidArgumentException('Insulin units look outside the supported range.');
        }

        $log
            ->setUser($user)
            ->setClientUuid($clientUuid)
            ->setInsulinName($this->nullableString($item['insulinName'] ?? $item['name'] ?? null))
            ->setInsulinType((string) ($item['insulinType'] ?? $item['type'] ?? 'rapid'))
            ->setUnits($units)
            ->setNotes($this->nullableString($item['notes'] ?? null))
            ->setSource((string) ($item['source'] ?? $fallbackSource))
            ->setTakenAt($this->dateValue($item['takenAt'] ?? $item['loggedAt'] ?? $item['createdAt'] ?? $item['timestamp'] ?? null))
            ->setExtraData($this->extraData($item));

        $this->em->persist($log);

        return $log;
    }

    /** @param array<string, mixed> $item */
    public function upsertFoodLog(User $user, array $item, string $fallbackSource = 'manual'): FoodLog
    {
        $clientUuid = $this->clientUuid($item);
        $log = $clientUuid ? $this->foodLogs->findOneByUserAndClientUuid($user, $clientUuid) : null;
        $log ??= new FoodLog();

        return $this->fillFoodLog($log, $user, $item, $fallbackSource);
    }

    /** @param array<string, mixed> $item */
    public function fillFoodLog(FoodLog $log, User $user, array $item, string $fallbackSource = 'manual'): FoodLog
    {
        $clientUuid = $this->clientUuid($item) ?? $log->getClientUuid();
        $description = trim((string) ($item['description'] ?? $item['food'] ?? $item['meal'] ?? ''));

        if ($description === '') {
            throw new \InvalidArgumentException('Food description is required.');
        }

        $carbs = $item['carbsGrams'] ?? $item['carbs'] ?? $item['carbohydrates'] ?? null;
        $calories = $item['calories'] ?? null;

        $log
            ->setUser($user)
            ->setClientUuid($clientUuid)
            ->setMealType((string) ($item['mealType'] ?? $item['type'] ?? 'meal'))
            ->setDescription($description)
            ->setCarbsGrams($carbs !== null && $carbs !== '' ? max(0, (float) $carbs) : null)
            ->setCalories($calories !== null && $calories !== '' ? max(0, (int) $calories) : null)
            ->setPhotoUrl($this->nullableString($item['photoUrl'] ?? $item['imageUrl'] ?? null))
            ->setNotes($this->nullableString($item['notes'] ?? null))
            ->setSource((string) ($item['source'] ?? $fallbackSource))
            ->setLoggedAt($this->dateValue($item['loggedAt'] ?? $item['eatenAt'] ?? $item['createdAt'] ?? $item['timestamp'] ?? null))
            ->setExtraData($this->extraData($item));

        $this->em->persist($log);

        return $log;
    }

    private function blankResult(): array
    {
        return [
            'total' => 0,
            'imported' => 0,
            'failedCount' => 0,
            'items' => [],
            'failed' => [],
        ];
    }

    /** @param array<string, mixed> $item */
    private function clientUuid(array $item): ?string
    {
        $value = $item['clientUuid'] ?? $item['localId'] ?? $item['uuid'] ?? null;

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return mb_substr(trim((string) $value), 0, 64);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function numeric(mixed $value, string $message): float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            throw new \InvalidArgumentException($message);
        }

        return (float) $value;
    }

    private function glucoseToMmol(float $value, string $unit): float
    {
        $normalized = mb_strtolower(str_replace([' ', '_'], '', $unit));

        if (str_contains($normalized, 'mg/dl') || str_contains($normalized, 'mgdl')) {
            return round($value / 18.0182, 2);
        }

        return round($value, 2);
    }

    private function dateValue(mixed $value): \DateTimeImmutable
    {
        if ($value instanceof \DateTimeImmutable) {
            return $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        if ($value === null || trim((string) $value) === '') {
            return new \DateTimeImmutable();
        }

        try {
            return new \DateTimeImmutable((string) $value);
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Invalid date/time value.');
        }
    }

    /** @param array<string, mixed> $item */
    private function extraData(array $item): ?array
    {
        $extra = $item['extraData'] ?? $item['metadata'] ?? null;

        return is_array($extra) ? $extra : null;
    }
}
