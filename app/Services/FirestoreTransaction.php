<?php

namespace App\Services;

class FirestoreTransaction
{
    /** @var array<int, array<string, mixed>> */
    private array $writes = [];

    /** @var array<int, array<string, mixed>> */
    private array $operations = [];

    public function __construct(
        private FirestoreClient $client,
        private string $transactionId,
    ) {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function get(string $collection, string $id): ?array
    {
        return $this->client->getDocumentInTransaction($collection, $id, $this->transactionId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function set(string $collection, string $id, array $data): void
    {
        $this->writes[] = [
            'update' => [
                'name' => $this->client->documentPath($collection, $id),
                'fields' => $this->client->encodeFields($data),
            ],
        ];
        $this->operations[] = [
            'type' => 'set',
            'collection' => $collection,
            'id' => $id,
            'data' => $data,
        ];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function update(string $collection, string $id, array $fields): void
    {
        $this->writes[] = [
            'update' => [
                'name' => $this->client->documentPath($collection, $id),
                'fields' => $this->client->encodeFields($fields),
            ],
            'updateMask' => [
                'fieldPaths' => array_keys($fields),
            ],
        ];
        $this->operations[] = [
            'type' => 'update',
            'collection' => $collection,
            'id' => $id,
            'data' => $fields,
        ];
    }

    public function delete(string $collection, string $id): void
    {
        $this->writes[] = [
            'delete' => $this->client->documentPath($collection, $id),
        ];
        $this->operations[] = [
            'type' => 'delete',
            'collection' => $collection,
            'id' => $id,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingOperations(): array
    {
        return $this->operations;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingWrites(): array
    {
        return $this->writes;
    }
}
