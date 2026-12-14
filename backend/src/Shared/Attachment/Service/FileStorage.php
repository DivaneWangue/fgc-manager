<?php

namespace App\Shared\Attachment\Service;

/**
 * Stockage des fichiers. L'implémentation locale suffit en développement ;
 * en production, une implémentation S3 (OVH, AWS, DigitalOcean, § 6.1)
 * pourra la remplacer sans toucher au reste du code.
 */
interface FileStorage
{
    public function write(string $key, string $contents): void;

    /**
     * @return resource
     */
    public function readStream(string $key);

    public function delete(string $key): void;
}
