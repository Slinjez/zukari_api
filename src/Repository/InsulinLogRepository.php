<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\InsulinLog;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class InsulinLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InsulinLog::class);
    }

    public function save(InsulinLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->persist($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(InsulinLog $log, bool $flush = true): void
    {
        $this->getEntityManager()->remove($log);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function findOneForUser(User $user, int $id): ?InsulinLog
    {
        return $this->findOneBy(['id' => $id, 'user' => $user]);
    }

    public function findOneByUserAndClientUuid(User $user, string $clientUuid): ?InsulinLog
    {
        return $this->findOneBy(['user' => $user, 'clientUuid' => trim($clientUuid)]);
    }

    /** @return list<InsulinLog> */
    public function findForUser(User $user, ?\DateTimeImmutable $from = null, ?\DateTimeImmutable $to = null, int $limit = 100): array
    {
        $qb = $this->createQueryBuilder('i')
            ->andWhere('i.user = :user')
            ->setParameter('user', $user)
            ->orderBy('i.takenAt', 'DESC')
            ->setMaxResults(max(1, min($limit, 500)));

        if ($from) {
            $qb->andWhere('i.takenAt >= :from')->setParameter('from', $from);
        }

        if ($to) {
            $qb->andWhere('i.takenAt <= :to')->setParameter('to', $to);
        }

        return $qb->getQuery()->getResult();
    }
}
