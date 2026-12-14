<?php

namespace App\Reporting\Message;

use App\Reporting\Repository\ReportRepository;
use App\Reporting\Service\ReportGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class GenerateReportHandler
{
    public function __construct(
        private ReportRepository $reports,
        private ReportGenerator $generator,
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(GenerateReport $message): void
    {
        $report = $this->reports->find($message->reportId);
        if (null === $report) {
            return;
        }

        try {
            $this->generator->generate($report);
        } catch (\Throwable $exception) {
            $report->markFailed();
            $this->logger->error('Report generation failed', ['reportId' => $report->getId(), 'exception' => $exception]);
        }
        $this->entityManager->flush();
    }
}
