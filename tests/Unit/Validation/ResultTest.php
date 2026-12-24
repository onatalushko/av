<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validation;

use App\Validation\Error;
use App\Validation\Result;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ResultTest extends TestCase {

  public function testEmptyErrorsProduceAValidResult(): void {
    $result = new Result([]);

    self::assertTrue($result->isValid());
    self::assertSame([], $result->getErrors());
    self::assertSame([], $result->getMessages());
  }

  public function testErrorsAndMessagesRemainConsistentAndOrdered(): void {
    $errors = [
      new Error('first', 'First error.'),
      new Error('second', 'Second error.'),
    ];
    $result = new Result($errors);

    self::assertFalse($result->isValid());
    self::assertSame($errors, $result->getErrors());
    self::assertSame(['First error.', 'Second error.'], $result->getMessages());
  }

}