<?php

namespace App\Agr\Controller;

use App\Agr\Dto\AgrView;
use App\Agr\Dto\ProductInput;
use App\Agr\Dto\ProductionInput;
use App\Agr\Dto\SaleInput;
use App\Agr\Dto\StockAdjustmentInput;
use App\Agr\Entity\AgrProduct;
use App\Agr\Entity\Stock;
use App\Agr\Repository\AgrProductRepository;
use App\Agr\Repository\ProductionRepository;
use App\Agr\Repository\SaleRepository;
use App\Agr\Security\AgrVoter;
use App\Agr\Service\AgrStatistics;
use App\Agr\Service\StockService;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use App\Shared\Http\Money;
use App\Shared\Http\Paginator;
use App\Shared\Http\Period;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Module AGR – BioFerNa (§ 4.4) : produits, stock en temps réel, productions et ventes.
 */
#[Route('/api/v1/agr', name: 'api_agr_')]
final class AgrController extends ApiController
{
    public function __construct(
        private readonly AgrProductRepository $products,
        private readonly StockService $stockService,
    ) {
    }

    #[Route('/products', name: 'products', methods: ['GET'])]
    #[IsGranted(AgrVoter::VIEW)]
    public function listProducts(Request $request): JsonResponse
    {
        $criteria = $request->query->getBoolean('includeInactive') ? [] : ['active' => true];

        return $this->json(array_map(AgrView::product(...), $this->products->findBy($criteria, ['name' => 'ASC'])));
    }

    #[Route('/products', name: 'create_product', methods: ['POST'])]
    #[IsGranted(AgrVoter::MANAGE)]
    public function createProduct(#[MapRequestPayload(validationGroups: ['Default', 'create'])] ProductInput $input): JsonResponse
    {
        if ($this->products->findOneBy(['name' => $input->name])) {
            throw BusinessRuleException::conflict('agr.duplicate_product');
        }

        $product = new AgrProduct((string) $input->name, (string) $input->unit, Money::normalize($input->standardUnitPrice));
        $product->setCategory($input->category);
        new Stock($product, Money::normalize($input->alertThreshold ?? 0));
        $this->entityManager->persist($product);
        $this->entityManager->flush();

        return $this->created(AgrView::product($product));
    }

    #[Route('/products/{id<\d+>}', name: 'update_product', methods: ['PATCH'])]
    #[IsGranted(AgrVoter::MANAGE)]
    public function updateProduct(AgrProduct $product, #[MapRequestPayload] ProductInput $input): JsonResponse
    {
        if (null !== $input->name) {
            $product->setName($input->name);
        }
        if (null !== $input->unit) {
            $product->setUnit($input->unit);
        }
        if (null !== $input->standardUnitPrice) {
            $product->setStandardUnitPrice(Money::normalize($input->standardUnitPrice));
        }
        if (null !== $input->category) {
            $product->setCategory($input->category ?: null);
        }
        if (null !== $input->active) {
            $product->setActive($input->active);
        }
        if (null !== $input->alertThreshold) {
            $product->getStock()?->setAlertThreshold(Money::normalize($input->alertThreshold));
        }
        $this->entityManager->flush();

        return $this->json(AgrView::product($product));
    }

    /** Correction d'inventaire (Administrateur, tracée). */
    #[Route('/products/{id<\d+>}/stock', name: 'adjust_stock', methods: ['PUT'])]
    #[IsGranted(AgrVoter::MANAGE)]
    public function adjustStock(AgrProduct $product, #[MapRequestPayload] StockAdjustmentInput $input): JsonResponse
    {
        $this->stockService->adjust(
            $product,
            Money::normalize($input->quantity),
            null !== $input->alertThreshold ? Money::normalize($input->alertThreshold) : null,
        );

        return $this->json(AgrView::product($product));
    }

    #[Route('/productions', name: 'productions', methods: ['GET'])]
    #[IsGranted(AgrVoter::VIEW)]
    public function listProductions(Request $request, ProductionRepository $productions): JsonResponse
    {
        $qb = $productions->createQueryBuilder('x')->join('x.product', 'p')->addSelect('p')->orderBy('x.date', 'DESC')->addOrderBy('x.id', 'DESC');

        return $this->json(Paginator::paginate($this->filter($qb, $request), $request, AgrView::production(...)));
    }

    /** Le stock du produit augmente automatiquement. */
    #[Route('/productions', name: 'create_production', methods: ['POST'])]
    #[IsGranted(AgrVoter::RECORD_PRODUCTION)]
    public function createProduction(#[MapRequestPayload] ProductionInput $input): JsonResponse
    {
        $production = $this->stockService->recordProduction(
            $this->activeProduct($input->productId),
            new \DateTimeImmutable((string) $input->date),
            Money::normalize($input->quantity),
            (string) $input->zone,
            Money::normalize($input->productionCost ?? 0),
            $this->currentUser(),
        );

        return $this->created(AgrView::production($production));
    }

    #[Route('/sales', name: 'sales', methods: ['GET'])]
    #[IsGranted(AgrVoter::VIEW)]
    public function listSales(Request $request, SaleRepository $sales): JsonResponse
    {
        $qb = $sales->createQueryBuilder('x')->join('x.product', 'p')->addSelect('p')->orderBy('x.date', 'DESC')->addOrderBy('x.id', 'DESC');

        return $this->json(Paginator::paginate($this->filter($qb, $request), $request, AgrView::sale(...)));
    }

    /** Refusée si la quantité dépasse le stock disponible ; alerte si le seuil est franchi. */
    #[Route('/sales', name: 'create_sale', methods: ['POST'])]
    #[IsGranted(AgrVoter::RECORD_SALE)]
    public function createSale(#[MapRequestPayload] SaleInput $input): JsonResponse
    {
        $product = $this->activeProduct($input->productId);
        $sale = $this->stockService->recordSale(
            $product,
            Money::normalize($input->quantity),
            Money::normalize($input->unitPrice ?? $product->getStandardUnitPrice()),
            new \DateTimeImmutable((string) $input->date),
            $input->customer,
            (string) $input->zone,
            $this->currentUser(),
        );

        return $this->created(AgrView::sale($sale) + ['stock' => AgrView::product($product)['stock']]);
    }

    /** Chiffre d'affaires, marge et répartition par zone : synthèse visible par le bailleur. */
    #[Route('/stats', name: 'stats', methods: ['GET'])]
    #[IsGranted(AgrVoter::SUMMARY)]
    public function stats(Request $request, AgrStatistics $statistics): JsonResponse
    {
        return $this->json($statistics->compute(Period::fromRequest($request), $request->query->getInt('productId') ?: null));
    }

    private function activeProduct(?int $id): AgrProduct
    {
        $product = $this->reference(AgrProduct::class, $id, 'productId');
        if (!$product->isActive()) {
            throw new BusinessRuleException('agr.inactive_product');
        }

        return $product;
    }

    private function filter(QueryBuilder $qb, Request $request): QueryBuilder
    {
        $period = Period::fromRequest($request);
        if ($productId = $request->query->getInt('productId')) {
            $qb->andWhere('p.id = :product')->setParameter('product', $productId);
        }
        if ($zone = $request->query->getString('zone')) {
            $qb->andWhere('x.zone = :zone')->setParameter('zone', $zone);
        }
        if ($period->from) {
            $qb->andWhere('x.date >= :from')->setParameter('from', $period->from);
        }
        if ($period->to) {
            $qb->andWhere('x.date <= :to')->setParameter('to', $period->to);
        }

        return $qb;
    }
}
