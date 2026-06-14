<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GlucoseLog;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class GlucoseLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GlucoseLog::class);
    }

    public function save(GlucoseLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->persist($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(GlucoseLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->remove($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneForUser(User $user, int $id): ?GlucoseLog
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    public function findOneByUserAndClientUuid(User $user, string $clientUuid): ?GlucoseLog
    {
        return $this->findOneBy(['user' => $user, 'clientUuid' => trim($clientUuid)]);
    }

    /** @return list<GlucoseLog> */
    public function findForUser(User $user, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('g')
            ->andWhere('g.user = :user')
            ->setParameter('user', $user)
            ->orderBy('g.measuredAt', 'DESC')
            ->setMaxResults(max(1, min($limit, 500)));

        if ($from) {
            $qb->andWhere('g.measuredAt >= :from')->setParameter('from', $from);
        }

        if ($to) {
            $qb->andWhere('g.measuredAt <= :to')->setParameter('to', $to);
        }

        return $qb->getQuery()->getResult();
    }
}
