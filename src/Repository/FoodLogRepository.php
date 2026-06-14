<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\FoodLog;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class FoodLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, FoodLog::class);
    }

    public function save(FoodLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->persist($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(FoodLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->remove($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneForUser(User $user, int $id): ?FoodLog
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    public function findOneByUserAndClientUuid(User $user, string $clientUuid): ?FoodLog
    {
        return $this->findOneBy(['user' => $user, 'clientUuid' => trim($clientUuid)]);
    }

    /** @return list<FoodLog> */
    public function findForUser(User $user, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('f')
            ->andWhere('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.loggedAt', 'DESC')
            ->setMaxResults(max(1, min($limit, 500)));

        if ($from) {
            $qb->andWhere('f.loggedAt >= :from')->setParameter('from', $from);
        }

        if ($to) {
            $qb->andWhere('f.loggedAt <= :to')->setParameter('to', $to);
        }

        return $qb->getQuery()->getResult();
    }
}
