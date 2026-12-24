<?php

declare(strict_types=1);

namespace App\Tests\Unit\Rule;

use App\Entity\Document;
use App\Rule\RequiredMetadataFieldsRule;
use App\Validation\RuleResult;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RequiredMetadataFieldsRuleTest extends TestCase {

  public function testReportsAbsentAndEmptyFieldsButAcceptsZero(): void {
    $rule = new RequiredMetadataFieldsRule(['title', 'author', 'pages']);
    $document = new Document('doc-1', 'tenant-1', '', ['title' => '', 'pages' => 0]);

    $result = $rule->validate($document);

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame(
      'Missing or empty required metadata: "title", "author".',
      $error->getMessage(),
    );
    self::assertSame('metadata.required', $error->getCode());
  }

  public function testRequiredFieldsMustBeAListOfNonEmptyStrings(): void {
    $this->expectException(InvalidArgumentException::class);

    new RequiredMetadataFieldsRule(['']);
  }

  public function testEmptyFieldListIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new RequiredMetadataFieldsRule([]);
  }

  public function testNullAndEmptyStringValuesAreMissing(): void {
    $rule = new RequiredMetadataFieldsRule(['null-value', 'empty-value']);
    $document = new Document('doc-1', 'tenant-1', '', [
      'null-value' => null,
      'empty-value' => '',
    ]);

    $result = $rule->validate($document);

    self::assertFalse($result->isValid());
    self::assertSame(
      'Missing or empty required metadata: "null-value", "empty-value".',
      $result->getError()?->getMessage(),
    );
  }

  public function testProvidedValuesPassAndDuplicateFieldNamesAreReportedOnce(): void {
    $rule = new RequiredMetadataFieldsRule(['title', 'title', 'pages']);

    $validResult = $rule->validate(new Document('doc-1', 'tenant-1', '', [
      'title' => 'Report',
      'pages' => 0,
    ]));
    self::assertTrue($validResult->isValid());
    self::assertNull($validResult->getError());

    $invalidResult = $rule->validate(new Document('doc-2', 'tenant-1', '', []));
    $error = $invalidResult->getError();
    self::assertFalse($invalidResult->isValid());
    self::assertNotNull($error);
    self::assertSame(
      'Missing or empty required metadata: "title", "pages".',
      $error->getMessage(),
    );
    self::assertSame('metadata.required', $error->getCode());
  }

  public function testValuesOtherThanNullAndEmptyStringAreConsideredPresent(): void {
    $rule = new RequiredMetadataFieldsRule(['boolean', 'list', 'whitespace', 'zero-string', 'float']);
    $document = new Document('doc-1', 'tenant-1', '', [
      'boolean' => false,
      'list' => [],
      'whitespace' => '  ',
      'zero-string' => '0',
      'float' => 0.0,
    ]);

    $result = $rule->validate($document);

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }

  public function testAssociativeFieldConfigurationIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new RequiredMetadataFieldsRule(['required' => 'title']);
  }

  public function testConfigurationWithNonStringFieldIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    // @phpstan-ignore argument.type (invalid input on purpose)
    new RequiredMetadataFieldsRule(['title', 1]);
  }

  public function testWhitespaceOnlyFieldNameIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new RequiredMetadataFieldsRule(['   ']);
  }
}