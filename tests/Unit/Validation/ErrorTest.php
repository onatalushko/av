<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validation;

use App\Validation\Error;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ErrorTest extends TestCase {

  public function testErrorExposesItsCodeAndMessage(): void {
    $error = new Error('document.invalid', 'Document is invalid.');

    self::assertSame('document.invalid', $error->getCode());
    self::assertSame('Document is invalid.', $error->getMessage());
  }


  public function testEmptyCodeIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new Error('', 'Message');
  }

  public function testEmptyMessageIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new Error('code', '');
  }
}