<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rule;

use App\Entity\Document;
use App\Rule\ProhibitedWordsRule;
use App\Validation\RuleResult;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ProhibitedWordsRuleTest extends TestCase {

  public function testMatchingIsCaseInsensitiveAndDoesNotReportRepeatedOccurrences(): void {
    $rule = new ProhibitedWordsRule(['secret']);
    $document = new Document('doc-1', 'tenant-1', 'A SECRET appears, then secret again.');

    $result = $rule->validate($document);

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame('content.prohibited_word', $error->getCode());
    self::assertSame('Document content contains prohibited text "secret".', $error->getMessage());
  }

  public function testNoMatchPassAndEmptyConfigurationIsRejected(): void {
    $result = (new ProhibitedWordsRule(['secret']))
      ->validate(new Document('doc-1', 'tenant-1', 'public content'));

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());

    $this->expectException(InvalidArgumentException::class);
    new ProhibitedWordsRule([]);
  }

  public function testReportsEachDistinctConfiguredMatchOnce(): void {
    $rule = new ProhibitedWordsRule(['secret', 'blocked', 'secret']);
    $document = new Document('doc-1', 'tenant-1', 'SECRET and blocked, then secret again.');

    $result = $rule->validate($document);

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame(
      'Document content contains prohibited text "secret". Document content contains prohibited text "blocked".',
      $error->getMessage(),
    );
    self::assertSame('content.prohibited_word', $error->getCode());
  }

  public function testDeduplicatesUsingStrictStringComparison(): void {
    $rule = new ProhibitedWordsRule(['1', '01', '1']);

    $result = $rule->validate(new Document('doc-1', 'tenant-1', 'Values 01 and 1 are present.'));

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame(
      'Document content contains prohibited text "1". Document content contains prohibited text "01".',
      $result->getError()?->getMessage(),
    );
  }

  public function testMatchingIsSubstringBased(): void {
    $result = (new ProhibitedWordsRule(['ban']))
      ->validate(new Document('doc-1', 'tenant-1', 'The word banana contains the prohibited text.'));

    self::assertFalse($result->isValid());
    self::assertSame('Document content contains prohibited text "ban".', $result->getError()?->getMessage());
  }

  public function testCaseInsensitiveMatchingIsAsciiOnly(): void {
    $rule = new ProhibitedWordsRule(['secret', 'секрет']);

    $result = $rule->validate(new Document('doc-1', 'tenant-1', 'SECRET СЕКРЕТ'));

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame('Document content contains prohibited text "secret".', $error->getMessage());
  }

  public function testAssociativeConfigurationIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new ProhibitedWordsRule(['blocked' => 'secret']);
  }

  public function testListWithMissingIndexIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new ProhibitedWordsRule([0 => 'secret', 2 => 'blocked']);
  }

  public function testEmptyWordIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new ProhibitedWordsRule(['']);
  }

  public function testNonStringWordIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    // @phpstan-ignore argument.type (invalid input on purpose)
    new ProhibitedWordsRule(['secret', 1]);
  }

  public function testWhitespaceOnlyWordIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new ProhibitedWordsRule(['   ']);
  }
}