<?php

namespace App\Shared\Attachment\Service;

use App\Identity\Entity\User;
use App\Shared\Attachment\Entity\Attachment;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

final readonly class AttachmentService
{
    /** Formats acceptés : documents, images et tableurs. */
    public const array ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'odt', 'ods', 'txt'];
    public const int MAX_SIZE = 20 * 1024 * 1024;

    public function __construct(
        private FileStorage $storage,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function upload(UploadedFile $file, string $entityType, int $entityId, ?User $uploadedBy): Attachment
    {
        if (!$file->isValid()) {
            throw new BusinessRuleException('attachment.upload_failed');
        }
        $extension = strtolower(pathinfo($file->getClientOriginalName(), \PATHINFO_EXTENSION));
        if (!\in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new BusinessRuleException('attachment.invalid_type', ['%types%' => implode(', ', self::ALLOWED_EXTENSIONS)]);
        }
        if ($file->getSize() > self::MAX_SIZE) {
            throw new BusinessRuleException('attachment.too_large', ['%max%' => '20 Mo']);
        }

        return $this->store(
            (string) file_get_contents($file->getPathname()),
            self::safeName($file->getClientOriginalName()),
            $file->getClientMimeType() ?: 'application/octet-stream',
            $entityType,
            $entityId,
            $uploadedBy,
        );
    }

    /** Enregistre un contenu produit par l'application (ex. rapport PDF). */
    public function store(string $contents, string $fileName, string $mimeType, string $entityType, int $entityId, ?User $uploadedBy): Attachment
    {
        if (!\in_array($entityType, Attachment::ENTITY_TYPES, true)) {
            throw new BusinessRuleException('attachment.invalid_entity');
        }

        $key = \sprintf('%s/%d/%s-%s', $entityType, $entityId, Uuid::v7()->toBase58(), $fileName);
        $this->storage->write($key, $contents);

        $attachment = new Attachment($entityType, $entityId, $fileName, $mimeType, \strlen($contents), $key, $uploadedBy);
        $this->entityManager->persist($attachment);

        return $attachment;
    }

    public function delete(Attachment $attachment): void
    {
        $this->storage->delete($attachment->getStorageKey());
        $this->entityManager->remove($attachment);
    }

    private static function safeName(string $name): string
    {
        $ascii = (string) transliterator_transliterate('Any-Latin; Latin-ASCII', $name);
        $clean = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $ascii), '-');

        return substr($clean ?: 'fichier', -120);
    }
}
