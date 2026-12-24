<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rule;

use App\Entity\Document;
use App\Rule\MaxDocumentSizeRule;
use App\Validation\RuleResult;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MaxDocumentSizeRuleTest extends TestCase {

  public function testDocumentMaxSizePass(): void {
    $rule = new MaxDocumentSizeRule(4);

    $result = $rule->validate(new Document('doc-1', 'tenant-1', 'four'));

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }

  public function testDocumentMaxSizeError(): void {
    $rule = new MaxDocumentSizeRule(3);

    $result = $rule->validate(new Document('doc-1', 'tenant-1', 'four'));

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame('document.too_large', $error->getCode());
    self::assertStringContainsString('4 characters', $error->getMessage());
  }

  public function testMaximumSizeCountsUtf8Characters(): void {
    // 'Привет' is 6 characters but 12 bytes in UTF-8.
    $result = (new MaxDocumentSizeRule(6))->validate(new Document('doc-1', 'tenant-1', 'Привет'));
    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }

  public function testUtf8CharacterCountIsReportedWhenOverTheLimit(): void {
    $doc = new Document('doc-1', 'tenant-1', 'Привет');
    $result = (new MaxDocumentSizeRule(5))->validate($doc);

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame('document.too_large', $error->getCode());
    self::assertSame(
      'Document size of 6 characters exceeds the maximum of 5 characters.',
      $error->getMessage(),
    );
  }

  public function testMaximumSizeMustBePositive(): void {
    $this->expectException(InvalidArgumentException::class);

    new MaxDocumentSizeRule(0);
  }

  public function testNegativeMaximumSizeIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new MaxDocumentSizeRule(-1);
  }

  public function testEmptyContentPassWithTheSmallestValidLimit(): void {
    $result = (new MaxDocumentSizeRule(1))->validate(new Document('doc-1', 'tenant-1', ''));

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }
}