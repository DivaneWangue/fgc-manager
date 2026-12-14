<?php

namespace App\Project\Dto;

use App\Identity\Dto\UserView;
use App\Project\Entity\Donor;
use App\Project\Entity\Project;
use App\Shared\Http\Money;

final class ProjectView
{
    /**
     * @param array{spent: string, progress: int, beneficiaries: int, activities: int}|null $metrics
     *
     * @return array<string, mixed>
     */
    public static function from(Project $project, ?array $metrics = null): array
    {
        $view = [
            'id' => $project->getId(),
            'code' => $project->getCode(),
            'title' => $project->getTitle(),
            'description' => $project->getDescription(),
            'objectives' => $project->getObjectives(),
            'startDate' => $project->getStartDate()->format('Y-m-d'),
            'endDate' => $project->getEndDate()->format('Y-m-d'),
            'status' => $project->getStatus()->value,
            'region' => $project->getRegion(),
            'totalBudget' => $project->getTotalBudget(),
            'currency' => $project->getCurrency(),
            'archived' => $project->isArchived(),
            'donor' => self::donorSummary($project->getDonor()),
            'strategicAxis' => $project->getStrategicAxis() ? [
                'id' => $project->getStrategicAxis()->getId(),
                'label' => $project->getStrategicAxis()->getLabel(),
            ] : null,
            'manager' => UserView::summary($project->getManager()),
            'createdAt' => $project->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $project->getUpdatedAt()->format(\DATE_ATOM),
        ];

        if ($metrics) {
            $view['metrics'] = $metrics + ['consumptionRate' => Money::percent($metrics['spent'], $project->getTotalBudget())];
        }

        return $view;
    }

    /** @return array{id: ?int, name: string}|null */
    public static function donorSummary(?Donor $donor): ?array
    {
        return $donor ? ['id' => $donor->getId(), 'name' => $donor->getName()] : null;
    }

    /** @return array{id: ?int, code: string, title: string} */
    public static function summary(Project $project): array
    {
        return ['id' => $project->getId(), 'code' => $project->getCode(), 'title' => $project->getTitle()];
    }
}
