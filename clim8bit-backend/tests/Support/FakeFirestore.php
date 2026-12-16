<?php

namespace Tests\Support;

use App\Services\FirebaseService;

class FakeFirestore extends FirebaseService
{
    /** @var array<string, array<string, array>> */
    public array $data = [];

    public bool $online = true;

    public function __construct() {}

    public function isConfigured(): bool
    {
        return true;
    }

    public function getDocument(string $collection, string $id): ?array
    {
        $document = $this->data[$collection][$id] ?? null;

        return $this->online && $document ? $document + ['id' => $id, '_document' => $id] : null;
    }

    public function getCollection(string $collection, ?string $whereField = null, mixed $whereValue = null): ?array
    {
        if (! $this->online) {
            return null;
        }

        $found = [];
        foreach ($this->data[$collection] ?? [] as $name => $document) {
            if ($whereField === null || ($document[$whereField] ?? null) === $whereValue) {
                $found[] = $document + ['id' => (string) $name, '_document' => (string) $name];
            }
        }

        return $found;
    }

    public function setDocument(string $collection, string $id, array $data): bool
    {
        if ($this->online) {
            $this->data[$collection][$id] = $data;
        }

        return $this->online;
    }

    public function deleteDocument(string $collection, string $id): bool
    {
        if ($this->online) {
            unset($this->data[$collection][$id]);
        }

        return $this->online;
    }
}
