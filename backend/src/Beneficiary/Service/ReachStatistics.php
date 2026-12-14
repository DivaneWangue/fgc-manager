<?php

namespace App\Beneficiary\Service;

use App\Activity\Entity\Attendance;
use App\Activity\Entity\Session;
use App\Beneficiary\Entity\AgeRange;
use App\Beneficiary\Entity\BeneficiaryCategory;
use App\Beneficiary\Entity\Gender;
use App\Identity\Entity\User;
use App\Project\Security\ProjectAccess;
use App\Shared\Http\Period;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Statistiques des personnes touchées (§ 4.2) : chaque bénéficiaire est
 * compté une seule fois sur la période, même s'il a participé à plusieurs sessions.
 */
final readonly class ReachStatistics
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ProjectAccess $access,
    ) {
    }

    /**
     * @param array{projectIds?: list<int>, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     *
     * @return array{peopleReached: int, women: int, youth: int, womenShare: float, youthShare: float, sessions: int, declaredParticipants: int, regionsCovered: int, byRegion: list<array{region: string, people: int}>}
     */
    public function compute(?User $user, Period $period, array $filters = []): array
    {
        $people = $this->attendanceQuery($user, $period, $filters)
            ->select('COUNT(DISTINCT b.id) AS total')
            ->addSelect('COUNT(DISTINCT NULLIF(CASE WHEN b.gender = :female OR b.category = :woman THEN b.id ELSE 0 END, 0)) AS women')
            ->addSelect('COUNT(DISTINCT NULLIF(CASE WHEN b.ageRange IN (:young) OR b.category = :youth THEN b.id ELSE 0 END, 0)) AS youth')
            ->setParameter('female', Gender::Female)
            ->setParameter('woman', BeneficiaryCategory::Woman)
            ->setParameter('young', [AgeRange::Under18, AgeRange::From18To35])
            ->setParameter('youth', BeneficiaryCategory::Youth)
            ->getQuery()->getSingleResult();

        $sessions = $this->sessionQuery($user, $period, $filters)
            ->select('COUNT(s.id) AS sessions, COALESCE(SUM(s.participantsCount), 0) AS participants, COUNT(DISTINCT s.region) AS regions')
            ->getQuery()->getSingleResult();

        $byRegion = $this->attendanceQuery($user, $period, $filters)
            ->select("COALESCE(s.region, b.region, '—') AS region, COUNT(DISTINCT b.id) AS people")
            ->groupBy('region')
            ->orderBy('people', 'DESC')
            ->getQuery()->getArrayResult();

        $total = (int) $people['total'];

        return [
            'peopleReached' => $total,
            'women' => (int) $people['women'],
            'youth' => (int) $people['youth'],
            'womenShare' => $total ? round(100 * $people['women'] / $total, 1) : 0.0,
            'youthShare' => $total ? round(100 * $people['youth'] / $total, 1) : 0.0,
            'sessions' => (int) $sessions['sessions'],
            'declaredParticipants' => (int) $sessions['participants'],
            'regionsCovered' => (int) $sessions['regions'],
            'byRegion' => array_map(static fn ($row) => ['region' => (string) $row['region'], 'people' => (int) $row['people']], $byRegion),
        ];
    }

    /**
     * @param array{projectIds?: list<int>, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     */
    private function attendanceQuery(?User $user, Period $period, array $filters): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->from(Attendance::class, 'att')
            ->join('att.beneficiary', 'b')
            ->join('att.session', 's')
            ->join('s.activity', 'a')
            ->join('a.project', 'p');

        return $this->filter($qb, $user, $period, $filters);
    }

    /**
     * @param array{projectIds?: list<int>, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     */
    private function sessionQuery(?User $user, Period $period, array $filters): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()
            ->from(Session::class, 's')
            ->join('s.activity', 'a')
            ->join('a.project', 'p');

        return $this->filter($qb, $user, $period, $filters);
    }

    /**
     * @param array{projectIds?: list<int>, region?: ?string, donorId?: ?int, axisId?: ?int} $filters
     */
    private function filter(QueryBuilder $qb, ?User $user, Period $period, array $filters): QueryBuilder
    {
        $this->access->restrict($qb, 'p', $user);

        if ($period->from) {
            $qb->andWhere('s.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('s.date <= :to')->setParameter('to', $period->to);
        }
        if (!empty($filters['projectIds'])) {
            $qb->andWhere('p.id IN (:projectIds)')->setParameter('projectIds', $filters['projectIds']);
        }
        if (!empty($filters['region'])) {
            $qb->andWhere('s.region = :region OR (s.region IS NULL AND p.region = :region)')->setParameter('region', $filters['region']);
        }
        if (!empty($filters['donorId'])) {
            $qb->andWhere('IDENTITY(p.donor) = :donorId')->setParameter('donorId', $filters['donorId']);
        }
        if (!empty($filters['axisId'])) {
            $qb->andWhere('IDENTITY(p.strategicAxis) = :axisId')->setParameter('axisId', $filters['axisId']);
        }

        return $qb;
    }
}
