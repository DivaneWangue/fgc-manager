<?php

namespace App\Shared\Attachment\Controller;

use App\Activity\Entity\Activity;
use App\Activity\Entity\Session;
use App\Activity\Security\ActivityVoter;
use App\Finance\Entity\Expense;
use App\Finance\Security\ExpenseVoter;
use App\Identity\Dto\UserView;
use App\Project\Entity\Project;
use App\Project\Security\ProjectVoter;
use App\Reporting\Entity\Report;
use App\Reporting\Security\ReportVoter;
use App\Shared\Attachment\Entity\Attachment;
use App\Shared\Attachment\Repository\AttachmentRepository;
use App\Shared\Attachment\Service\AttachmentService;
use App\Shared\Attachment\Service\FileStorage;
use App\Shared\Exception\BusinessRuleException;
use App\Shared\Http\ApiController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Documents joints aux projets, activités, sessions et dépenses
 * (contrats, fiches, photos, justificatifs). Les droits suivent ceux de l'objet.
 */
#[Route('/api/v1/attachments', name: 'api_attachments_')]
final class AttachmentController extends ApiController
{
    /** ?entityType=project&entityId=3 */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, AttachmentRepository $attachments): JsonResponse
    {
        $type = $request->query->getString('entityType');
        $id = $request->query->getInt('entityId');
        $this->checkAccess($type, $id, write: false);

        return $this->json(array_map(self::view(...), $attachments->findBy(['entityType' => $type, 'entityId' => $id], ['uploadedAt' => 'DESC'])));
    }

    /** multipart/form-data : entityType, entityId, file. */
    #[Route('', name: 'upload', methods: ['POST'])]
    public function upload(Request $request, AttachmentService $service): JsonResponse
    {
        $type = $request->request->getString('entityType');
        $id = $request->request->getInt('entityId');
        $this->checkAccess($type, $id, write: true);

        $file = $request->files->get('file') ?? throw new BusinessRuleException('attachment.file_required');
        $attachment = $service->upload($file, $type, $id, $this->currentUser());
        $this->entityManager->flush();

        return $this->created(self::view($attachment));
    }

    #[Route('/{id<\d+>}/download', name: 'download', methods: ['GET'])]
    public function download(Attachment $attachment, FileStorage $storage): Response
    {
        $this->checkAccess($attachment->getEntityType(), $attachment->getEntityId(), write: false);

        $stream = $storage->readStream($attachment->getStorageKey());
        $response = new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
            fclose($stream);
        });
        $response->headers->set('Content-Type', $attachment->getMimeType());
        $response->headers->set('Content-Disposition', \sprintf('attachment; filename="%s"', $attachment->getFileName()));
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }

    #[Route('/{id<\d+>}', name: 'delete', methods: ['DELETE'])]
    public function delete(Attachment $attachment, AttachmentService $service): JsonResponse
    {
        $this->checkAccess($attachment->getEntityType(), $attachment->getEntityId(), write: true);
        if ('report' === $attachment->getEntityType()) {
            throw $this->createAccessDeniedException();
        }

        // Un justificatif de dépense se remplace depuis la dépense elle-même
        $expense = $this->entityManager->getRepository(Expense::class)->findOneBy(['receipt' => $attachment]);
        if ($expense && !$expense->isEditable()) {
            throw BusinessRuleException::conflict('attachment.receipt_locked');
        }
        $expense?->setReceipt(null);

        $service->delete($attachment);
        $this->entityManager->flush();

        return $this->noContent();
    }

    private function checkAccess(string $type, int $id, bool $write): void
    {
        [$class, $read, $edit] = match ($type) {
            'project' => [Project::class, ProjectVoter::VIEW, ProjectVoter::EDIT],
            'activity' => [Activity::class, ActivityVoter::VIEW, ActivityVoter::FIELD_ENTRY],
            'session' => [Session::class, ActivityVoter::VIEW, ActivityVoter::FIELD_ENTRY],
            'expense' => [Expense::class, ExpenseVoter::VIEW, ExpenseVoter::EDIT],
            'report' => [Report::class, ReportVoter::VIEW, ReportVoter::EDIT],
            default => throw new BusinessRuleException('attachment.invalid_entity'),
        };

        $subject = $this->entityManager->find($class, $id) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted($write ? $edit : $read, $subject);
    }

    /** @return array<string, mixed> */
    private static function view(Attachment $attachment): array
    {
        return [
            'id' => $attachment->getId(),
            'entityType' => $attachment->getEntityType(),
            'entityId' => $attachment->getEntityId(),
            'fileName' => $attachment->getFileName(),
            'mimeType' => $attachment->getMimeType(),
            'size' => $attachment->getSize(),
            'uploadedBy' => UserView::summary($attachment->getUploadedBy()),
            'uploadedAt' => $attachment->getUploadedAt()->format(\DATE_ATOM),
        ];
    }
}
