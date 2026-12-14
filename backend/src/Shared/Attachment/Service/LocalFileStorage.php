<?php

namespace App\Shared\Attachment\Service;

use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Filesystem\Filesystem;

#[AsAlias(FileStorage::class)]
final readonly class LocalFileStorage implements FileStorage
{
    private Filesystem $filesystem;

    public function __construct(private string $storageDir)
    {
        $this->filesystem = new Filesystem();
    }

    public function write(string $key, string $contents): void
    {
        $this->filesystem->dumpFile($this->path($key), $contents);
    }

    public function readStream(string $key)
    {
        $stream = @fopen($this->path($key), 'r');
        if (false === $stream) {
            throw new \RuntimeException(\sprintf('File "%s" not found in storage.', $key));
        }

        return $stream;
    }

    public function delete(string $key): void
    {
        $this->filesystem->remove($this->path($key));
    }

    private function path(string $key): string
    {
        if (str_contains($key, '..')) {
            throw new \InvalidArgumentException('Invalid storage key.');
        }

        return rtrim($this->storageDir, '/\\').'/'.$key;
    }
}
