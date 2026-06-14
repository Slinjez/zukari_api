<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/dashboard')]
final class DashboardController extends AbstractController
{
    public function __construct(private readonly Connection $db)
    {
    }

    #[Route('', name: 'api_dashboard_summary', methods: ['GET'])]
    public function summary(#[CurrentUser] ?User $user): JsonResponse
    {
        if (!$user) {
            return $this->json(['status' => 'fail', 'message' => 'Not authenticated.'], 401);
        }

        $uid = $user->getId();
        $todayStart = (new \DateTimeImmutable('today'))->format('Y-m-d H:i:s');
        $weekStart = (new \DateTimeImmutable('-6 days midnight'))->format('Y-m-d H:i:s');

        $lastGlucose = $this->db->fetchAssociative(
            'SELECT id, value_mmol, reading_type, measured_at FROM glucose_logs WHERE user_id = :uid ORDER BY measured_at DESC LIMIT 1',
            ['uid' => $uid]
        ) ?: null;

        $todayGlucose = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS readings_count, AVG(value_mmol) AS average_mmol, MIN(value_mmol) AS lowest_mmol, MAX(value_mmol) AS highest_mmol FROM glucose_logs WHERE user_id = :uid AND measured_at >= :from',
            ['uid' => $uid, 'from' => $todayStart]
        );

        $weekGlucose = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS readings_count, AVG(value_mmol) AS average_mmol, SUM(CASE WHEN value_mmol BETWEEN 3.9 AND 10.0 THEN 1 ELSE 0 END) AS in_range_count, SUM(CASE WHEN value_mmol < 3.9 THEN 1 ELSE 0 END) AS low_count, SUM(CASE WHEN value_mmol > 10.0 THEN 1 ELSE 0 END) AS high_count FROM glucose_logs WHERE user_id = :uid AND measured_at >= :from',
            ['uid' => $uid, 'from' => $weekStart]
        );

        $todayInsulin = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS injections_count, COALESCE(SUM(units), 0) AS total_units FROM insulin_logs WHERE user_id = :uid AND taken_at >= :from',
            ['uid' => $uid, 'from' => $todayStart]
        );

        $todayFood = $this->db->fetchAssociative(
            'SELECT COUNT(*) AS meals_count, COALESCE(SUM(carbs_grams), 0) AS carbs_grams, COALESCE(SUM(calories), 0) AS calories FROM food_logs WHERE user_id = :uid AND logged_at >= :from',
            ['uid' => $uid, 'from' => $todayStart]
        );

        $weekCount = (int) ($weekGlucose['readings_count'] ?? 0);
        $inRange = (int) ($weekGlucose['in_range_count'] ?? 0);

        return $this->json([
            'status' => 'ok',
            'today' => [
                'glucose' => [
                    'readingsCount' => (int) ($todayGlucose['readings_count'] ?? 0),
                    'averageMmol' => $this->floatOrNull($todayGlucose['average_mmol'] ?? null),
                    'lowestMmol' => $this->floatOrNull($todayGlucose['lowest_mmol'] ?? null),
                    'highestMmol' => $this->floatOrNull($todayGlucose['highest_mmol'] ?? null),
                    'lastReading' => $lastGlucose ? [
                        'id' => (int) $lastGlucose['id'],
                        'valueMmol' => (float) $lastGlucose['value_mmol'],
                        'readingType' => $lastGlucose['reading_type'],
                        'measuredAt' => (new \DateTimeImmutable((string) $lastGlucose['measured_at']))->format(DATE_ATOM),
                    ] : null,
                ],
                'insulin' => [
                    'logsCount' => (int) ($todayInsulin['injections_count'] ?? 0),
                    'totalUnits' => (float) ($todayInsulin['total_units'] ?? 0),
                ],
                'food' => [
                    'logsCount' => (int) ($todayFood['meals_count'] ?? 0),
                    'carbsGrams' => (float) ($todayFood['carbs_grams'] ?? 0),
                    'calories' => (int) ($todayFood['calories'] ?? 0),
                ],
            ],
            'week' => [
                'glucose' => [
                    'readingsCount' => $weekCount,
                    'averageMmol' => $this->floatOrNull($weekGlucose['average_mmol'] ?? null),
                    'inRangeCount' => $inRange,
                    'lowCount' => (int) ($weekGlucose['low_count'] ?? 0),
                    'highCount' => (int) ($weekGlucose['high_count'] ?? 0),
                    'timeInRangePercent' => $weekCount > 0 ? round(($inRange / $weekCount) * 100, 1) : null,
                ],
            ],
        ]);
    }

    private function floatOrNull(mixed $value): ?float
    {
        return $value !== null ? round((float) $value, 2) : null;
    }
}
