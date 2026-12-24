<?php

declare(strict_types=1);

namespace App\Validation;

use InvalidArgumentException;

final class Result {
  /** @var Error[] */
  private readonly array $errors;

  /** @param Error[] $errors */
  public function __construct(array $errors) {
    if (array_values($errors) !== $errors) {
      throw new InvalidArgumentException('Validation errors must be a list.');
    }

    foreach ($errors as $error) {
      // @phpstan-ignore instanceof.alwaysTrue (PHP does not check array item types at runtime)
      if (!$error instanceof Error) {
        throw new InvalidArgumentException('Every validation error must be an Error instance.');
      }
    }

    $this->errors = $errors;
  }

  /** @return Error[] */
  public function getErrors(): array {
    return $this->errors;
  }

  public function isValid(): bool {
    return $this->errors === [];
  }

  /** @return string[] */
  public function getMessages(): array {
    return array_map(static fn (Error $error): string => $error->getMessage(), $this->errors);
  }

}
