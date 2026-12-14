<?php

namespace App\Agr\Dto;

use App\Agr\Entity\AgrProduct;
use App\Agr\Entity\Production;
use App\Agr\Entity\Sale;
use App\Identity\Dto\UserView;

final class AgrView
{
    /** @return array<string, mixed> */
    public static function product(AgrProduct $product): array
    {
        $stock = $product->getStock();

        return [
            'id' => $product->getId(),
            'name' => $product->getName(),
            'unit' => $product->getUnit(),
            'category' => $product->getCategory(),
            'standardUnitPrice' => $product->getStandardUnitPrice(),
            'active' => $product->isActive(),
            'stock' => $stock ? [
                'quantityAvailable' => $stock->getQuantityAvailable(),
                'alertThreshold' => $stock->getAlertThreshold(),
                'belowThreshold' => $stock->isBelowThreshold(),
                'updatedAt' => $stock->getUpdatedAt()->format(\DATE_ATOM),
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function production(Production $production): array
    {
        return [
            'id' => $production->getId(),
            'clientId' => $production->getClientId(),
            'product' => ['id' => $production->getProduct()->getId(), 'name' => $production->getProduct()->getName(), 'unit' => $production->getProduct()->getUnit()],
            'date' => $production->getDate()->format('Y-m-d'),
            'quantity' => $production->getQuantity(),
            'zone' => $production->getZone(),
            'productionCost' => $production->getProductionCost(),
            'responsible' => UserView::summary($production->getResponsible()),
            'createdAt' => $production->getCreatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public static function sale(Sale $sale): array
    {
        return [
            'id' => $sale->getId(),
            'product' => ['id' => $sale->getProduct()->getId(), 'name' => $sale->getProduct()->getName(), 'unit' => $sale->getProduct()->getUnit()],
            'quantity' => $sale->getQuantity(),
            'unitPrice' => $sale->getUnitPrice(),
            'totalAmount' => $sale->getTotalAmount(),
            'date' => $sale->getDate()->format('Y-m-d'),
            'customer' => $sale->getCustomer(),
            'zone' => $sale->getZone(),
            'recordedBy' => UserView::summary($sale->getRecordedBy()),
            'createdAt' => $sale->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
