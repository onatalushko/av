<?php

declare(strict_types=1);

namespace App\Entity;

use InvalidArgumentException;

/**
 * Tenant-scoped document.
 */
final class Document {

  /**
   * Metadata keys have to be non-empty strings, values can be anything.
   *
   * @param array<string, mixed> $metadata
   */
  public function __construct(
    private readonly string $id,
    private readonly string $tenantId,
    private readonly string $content,
    private readonly array $metadata = [],
  ) {
    if ($id === '') {
      throw new InvalidArgumentException('Document ID must not be empty.');
    }

    if ($tenantId === '') {
      throw new InvalidArgumentException('Tenant ID must not be empty.');
    }

    foreach ($metadata as $key => $_value) {
      if (!is_string($key) || $key === '') {
        throw new InvalidArgumentException('Metadata keys must be non-empty strings.');
      }
    }
  }

  public function getId(): string {
    return $this->id;
  }

  public function getTenantId(): string {
    return $this->tenantId;
  }

  public function getContent(): string {
    return $this->content;
  }

  /** @return array<string, mixed> */
  public function getMetadata(): array {
    return $this->metadata;
  }

  /**
   * Get a metadata value by key.
   *
   * @param string $item
   *   Metadata key.
   *
   * @return mixed
   *   The value, or null when the key is missing or value is null.
   */
  public function getMetadataItem(string $item): mixed {
    return $this->metadata[$item] ?? null;
  }

}