<?php

namespace App\Shared\Http;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator as DoctrinePaginator;
use Symfony\Component\HttpFoundation\Request;

/**
 * Pagination des listes : ?page=1&limit=25 (limite maximale : 100).
 */
final class Paginator
{
    /**
     * @param callable(object): array<string, mixed> $present
     *
     * @return array{items: list<array<string, mixed>>, meta: array{page: int, limit: int, total: int, pages: int}}
     */
    public static function paginate(QueryBuilder $queryBuilder, Request $request, callable $present): array
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = min(100, max(1, $request->query->getInt('limit', 25)));

        $queryBuilder->setFirstResult(($page - 1) * $limit)->setMaxResults($limit);
        $paginator = new DoctrinePaginator($queryBuilder);
        $total = \count($paginator);

        $items = [];
        foreach ($paginator as $entity) {
            $items[] = $present($entity);
        }

        return [
            'items' => $items,
            'meta' => ['page' => $page, 'limit' => $limit, 'total' => $total, 'pages' => (int) ceil($total / $limit)],
        ];
    }
}
