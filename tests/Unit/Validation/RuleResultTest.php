<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validation;

use App\Validation\Error;
use App\Validation\RuleResult;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RuleResultTest extends TestCase {

  public function testValidRuleResultHasNoError(): void {
    $result = new RuleResult(true);

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }

  public function testOkFactoryCreatesValidRuleResult(): void {
    $result = RuleResult::ok();

    self::assertTrue($result->isValid());
    self::assertNull($result->getError());
  }

  public function testInvalidRuleResultContainsOneError(): void {
    $error = new Error('rule.failed', 'The rule failed.');
    $result = new RuleResult(false, $error);

    self::assertFalse($result->isValid());
    self::assertSame($error, $result->getError());
  }

  public function testFailFactoryCreatesErrorFromCodeAndMessage(): void {
    $result = RuleResult::fail('rule.failed', 'The rule failed.');

    $error = $result->getError();
    self::assertFalse($result->isValid());
    self::assertNotNull($error);
    self::assertSame('rule.failed', $error->getCode());
    self::assertSame('The rule failed.', $error->getMessage());
  }
  

  public function testFailFactoryRejectsEmptyCode(): void {
    $this->expectException(InvalidArgumentException::class);

    RuleResult::fail('', 'The rule failed.');
  }

  public function testFailFactoryRejectsEmptyMessage(): void {
    $this->expectException(InvalidArgumentException::class);

    RuleResult::fail('rule.failed', '');
  }

  public function testValidRuleResultCannotContainAnError(): void {
    $this->expectException(InvalidArgumentException::class);

    new RuleResult(true, new Error('unexpected', 'Unexpected error.'));
  }

  public function testInvalidRuleResultMustContainAnError(): void {
    $this->expectException(InvalidArgumentException::class);

    new RuleResult(false);
  }

}