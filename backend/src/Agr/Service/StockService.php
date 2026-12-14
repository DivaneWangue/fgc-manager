<?php

namespace App\Agr\Service;

use App\Agr\Entity\AgrProduct;
use App\Agr\Entity\Production;
use App\Agr\Entity\Sale;
use App\Agr\Entity\Stock;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Identity\Repository\UserRepository;
use App\Shared\Audit\Service\AuditLogger;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\Money;
use App\Shared\Notification\Service\Notifier;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Mouvements de stock AGR (§ 4.4) : une production augmente le stock, une
 * vente le diminue sans jamais le rendre négatif. Le stock est verrouillé
 * pendant l'opération pour éviter deux ventes simultanées du même lot.
 */
final readonly class StockService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Notifier $notifier,
        private UserRepository $users,
        private AuditLogger $auditLogger,
    ) {
    }

    public function recordProduction(AgrProduct $product, \DateTimeImmutable $date, string $quantity, string $zone, string $cost, ?User $responsible, ?string $clientId = null): Production
    {
        return $this->entityManager->wrapInTransaction(function () use ($product, $date, $quantity, $zone, $cost, $responsible, $clientId) {
            $stock = $this->lockStock($product);

            $production = new Production($product, $date, $quantity, $zone, $responsible);
            $production->setProductionCost($cost);
            $production->setClientId($clientId);
            $this->entityManager->persist($production);

            $stock->increase($quantity);

            return $production;
        });
    }

    public function recordSale(AgrProduct $product, string $quantity, string $unitPrice, \DateTimeImmutable $date, ?string $customer, string $zone, ?User $recordedBy): Sale
    {
        return $this->entityManager->wrapInTransaction(function () use ($product, $quantity, $unitPrice, $date, $customer, $zone, $recordedBy) {
            $stock = $this->lockStock($product);

            // Alerte bloquante : la vente ne peut pas dépasser le stock disponible
            if (Money::compare($quantity, $stock->getQuantityAvailable()) > 0) {
                throw new BusinessRuleException('agr.insufficient_stock', [
                    '%available%' => $stock->getQuantityAvailable(),
                    '%unit%' => $product->getUnit(),
                ]);
            }

            $wasBelow = $stock->isBelowThreshold();
            $sale = new Sale($product, $quantity, $unitPrice, $date, $customer, $zone, $recordedBy);
            $this->entityManager->persist($sale);
            $stock->decrease($quantity);

            if (!$wasBelow && $stock->isBelowThreshold()) {
                $this->alertLowStock($stock);
            }

            return $sale;
        });
    }

    /** Correction d'inventaire par l'Administrateur, tracée dans le journal d'audit. */
    public function adjust(AgrProduct $product, string $quantity, ?string $threshold): Stock
    {
        return $this->entityManager->wrapInTransaction(function () use ($product, $quantity, $threshold) {
            $stock = $this->lockStock($product);
            $before = ['quantity' => $stock->getQuantityAvailable(), 'threshold' => $stock->getAlertThreshold()];
            $wasBelow = $stock->isBelowThreshold();

            $stock->setQuantity($quantity);
            if (null !== $threshold) {
                $stock->setAlertThreshold($threshold);
            }
            $this->auditLogger->log('agr.stock_adjusted', $stock, $before, ['quantity' => $quantity, 'threshold' => $stock->getAlertThreshold()]);

            if (!$wasBelow && $stock->isBelowThreshold()) {
                $this->alertLowStock($stock);
            }

            return $stock;
        });
    }

    private function lockStock(AgrProduct $product): Stock
    {
        $stock = $product->getStock() ?? throw new BusinessRuleException('agr.no_stock');
        if (null !== $stock->getId()) {
            $this->entityManager->refresh($stock, LockMode::PESSIMISTIC_WRITE);
        }

        return $stock;
    }

    /** Alerte envoyée à l'Administrateur et aux chefs de projet (§ 4.4). */
    private function alertLowStock(Stock $stock): void
    {
        $product = $stock->getProduct();
        $this->notifier->notify(
            $this->users->findActiveByRoles(Role::Admin, Role::ProjectManager),
            'stock_low',
            [
                '%product%' => $product->getName(),
                '%quantity%' => $stock->getQuantityAvailable(),
                '%unit%' => $product->getUnit(),
                '%threshold%' => $stock->getAlertThreshold(),
            ],
            ['productId' => $product->getId()],
        );
    }
}
