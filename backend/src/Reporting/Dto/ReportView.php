<?php

namespace App\Reporting\Dto;

use App\Identity\Dto\UserView;
use App\Project\Dto\ProjectView;
use App\Reporting\Entity\Report;

final class ReportView
{
    /** @return array<string, mixed> */
    public static function from(Report $report): array
    {
        return [
            'id' => $report->getId(),
            'title' => $report->getTitle(),
            'type' => $report->getType()->value,
            'project' => $report->getProject() ? ProjectView::summary($report->getProject()) : null,
            'periodStart' => $report->getPeriodStart()->format('Y-m-d'),
            'periodEnd' => $report->getPeriodEnd()->format('Y-m-d'),
            'status' => $report->getStatus()->value,
            'hasFile' => null !== $report->getFile(),
            'fileSize' => $report->getFile()?->getSize(),
            'generatedBy' => UserView::summary($report->getGeneratedBy()),
            'generatedAt' => $report->getGeneratedAt()?->format(\DATE_ATOM),
            'validatedBy' => UserView::summary($report->getValidatedBy()),
            'validatedAt' => $report->getValidatedAt()?->format(\DATE_ATOM),
            'createdAt' => $report->getCreatedAt()->format(\DATE_ATOM),
        ];
    }
}
