<?php

namespace App\Reporting\Service;

use App\Reporting\Entity\Report;
use App\Shared\Attachment\Service\AttachmentService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;

/**
 * Produit le PDF d'un rapport à partir des gabarits templates/reports/.
 */
final readonly class ReportGenerator
{
    public function __construct(
        private ReportData $reportData,
        private Environment $twig,
        private AttachmentService $attachments,
        private LocaleSwitcher $localeSwitcher,
    ) {
    }

    public function generate(Report $report): void
    {
        // Le rapport est rédigé dans la langue de la personne qui l'a demandé
        $html = $this->localeSwitcher->runWithLocale(
            $report->getGeneratedBy()?->getLocale() ?? 'fr',
            fn () => $this->twig->render('reports/report.html.twig', $this->reportData->collect($report)),
        );

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        $previous = $report->getFile();
        $fileName = \sprintf('rapport-%s-%s-%s.pdf',
            $report->getType()->value,
            $report->getProject()?->getCode() ?? 'consolide',
            $report->getPeriodEnd()->format('Y-m-d'),
        );
        $file = $this->attachments->store((string) $dompdf->output(), $fileName, 'application/pdf', 'report', (int) $report->getId(), $report->getGeneratedBy());
        $report->markGenerated($file);

        if ($previous) {
            $this->attachments->delete($previous);
        }
    }
}
