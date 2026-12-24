<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Document;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase {

  public function testDocumentAcceptsStringMetadataKeysAndArbitraryValues(): void {
    $metadata = ['title' => null, 'pages' => 0, 'tags' => ['a', 'b']];
    $document = new Document('doc-1', 'tenant-1', 'content', $metadata);

    self::assertSame('doc-1', $document->getId());
    self::assertSame('tenant-1', $document->getTenantId());
    self::assertSame('content', $document->getContent());
    self::assertSame($metadata, $document->getMetadata());
    self::assertNull($document->getMetadataItem('title'));
    self::assertSame(0, $document->getMetadataItem('pages'));
    self::assertNull($document->getMetadataItem('missing'));
  }

  public function testEmptyDocumentIdIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new Document('', 'tenant-1', 'content');
  }

  public function testEmptyTenantIdIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new Document('doc-1', '', 'content');
  }

  public function testEmptyMetadataKeyIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new Document('doc-1', 'tenant-1', 'content', ['' => 'value']);
  }

}