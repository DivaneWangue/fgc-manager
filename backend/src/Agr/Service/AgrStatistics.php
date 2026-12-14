<?php

namespace App\Agr\Service;

use App\Agr\Entity\Production;
use App\Agr\Entity\Sale;
use App\Agr\Entity\Stock;
use App\Shared\Http\Money;
use App\Shared\Http\Period;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Indicateurs économiques AGR (§ 4.4) : chiffre d'affaires, coûts, marge
 * et répartition par zone et par produit sur une période.
 */
final readonly class AgrStatistics
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function compute(Period $period, ?int $productId = null): array
    {
        $sales = $this->filter($this->entityManager->createQueryBuilder()->from(Sale::class, 's'), 's', $period, $productId)
            ->select('COALESCE(SUM(s.totalAmount), 0) AS revenue, COALESCE(SUM(s.quantity), 0) AS quantity, COUNT(s.id) AS count')
            ->getQuery()->getSingleResult();

        $production = $this->filter($this->entityManager->createQueryBuilder()->from(Production::class, 'pr'), 'pr', $period, $productId)
            ->select('COALESCE(SUM(pr.productionCost), 0) AS cost, COALESCE(SUM(pr.quantity), 0) AS quantity')
            ->getQuery()->getSingleResult();

        $byZone = $this->filter($this->entityManager->createQueryBuilder()->from(Sale::class, 's'), 's', $period, $productId)
            ->select('s.zone AS zone, SUM(s.totalAmount) AS revenue, SUM(s.quantity) AS quantity')
            ->groupBy('s.zone')
            ->orderBy('revenue', 'DESC')
            ->getQuery()->getArrayResult();

        $byProduct = $this->filter($this->entityManager->createQueryBuilder()->from(Sale::class, 's'), 's', $period, $productId)
            ->join('s.product', 'p')
            ->select('p.id AS id, p.name AS name, p.unit AS unit, SUM(s.totalAmount) AS revenue, SUM(s.quantity) AS quantity')
            ->groupBy('p.id, p.name, p.unit')
            ->orderBy('revenue', 'DESC')
            ->getQuery()->getArrayResult();

        $revenue = Money::normalize($sales['revenue']);
        $cost = Money::normalize($production['cost']);

        return [
            'revenue' => $revenue,
            'productionCost' => $cost,
            // Marge = chiffre d'affaires − coûts de production de la période
            'margin' => Money::sub($revenue, $cost),
            'marginRate' => Money::percent(Money::sub($revenue, $cost), $revenue),
            'salesCount' => (int) $sales['count'],
            'quantitySold' => Money::normalize($sales['quantity']),
            'quantityProduced' => Money::normalize($production['quantity']),
            'lowStockProducts' => $this->lowStockCount(),
            'byZone' => array_map(static fn ($r) => [
                'zone' => $r['zone'],
                'revenue' => Money::normalize($r['revenue']),
                'quantity' => Money::normalize($r['quantity']),
            ], $byZone),
            'byProduct' => array_map(static fn ($r) => [
                'id' => (int) $r['id'],
                'name' => $r['name'],
                'unit' => $r['unit'],
                'revenue' => Money::normalize($r['revenue']),
                'quantity' => Money::normalize($r['quantity']),
            ], $byProduct),
        ];
    }

    public function lowStockCount(): int
    {
        return (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(st.id)')
            ->from(Stock::class, 'st')
            ->join('st.product', 'p')
            ->where('p.active = true AND st.quantityAvailable < st.alertThreshold')
            ->getQuery()->getSingleScalarResult();
    }

    private function filter(QueryBuilder $qb, string $alias, Period $period, ?int $productId): QueryBuilder
    {
        if ($period->from) {
            $qb->andWhere("$alias.date >= :from")->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere("$alias.date <= :to")->setParameter('to', $period->to);
        }
        if ($productId) {
            $qb->andWhere("IDENTITY($alias.product) = :product")->setParameter('product', $productId);
        }

        return $qb;
    }
}
