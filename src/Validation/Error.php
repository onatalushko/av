<?php

declare(strict_types=1);

namespace App\Validation;

final class Error {

  protected string $message;

  protected string $code;

  public function __construct(
    string $code,
    string $message,
  ) {
    $this->code = $code;
    $this->message = $message;
    if ($code === '' || $message === '') {
      throw new \InvalidArgumentException('Validation error code and message must not be empty.');
    }
  }

  public function getMessage(): string {
    return $this->message;
  }

  public function getCode(): string {
    return $this->code;
  }

}