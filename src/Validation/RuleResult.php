<?php

declare(strict_types=1);

namespace App\Validation;

use InvalidArgumentException;

final class RuleResult {

  private bool $isValid;

  private ?Error $error;

  /**
   * Constructs a rule result with the specified validity state and error details.
   *
   * @param bool $isValid
   *   Whether the rule result is valid.
   * @param Error|null $error
   *   The error associated with an invalid result, or null for a valid result.
   *
   * @throws InvalidArgumentException
   *   Thrown when a valid result includes an error or an invalid result omits one.
   */
  public function __construct(bool $isValid, ?Error $error = null) {
    if ($isValid && $error !== null) {
      throw new InvalidArgumentException('A valid rule result must not contain an error.');
    }

    if (!$isValid && $error === null) {
      throw new InvalidArgumentException('An invalid rule result must contain an error.');
    }

    $this->isValid = $isValid;
    $this->error = $error;
  }

  public static function ok(): self {
    return new self(true);
  }

  /**
   * Creates a failed result with the specified error code and message.
   *
   * @param string $code
   *   The error code identifying the failure.
   * @param string $message
   *   The error message describing the failure.
   *
   * @return self
   *   A failed result instance containing the error details.
   */
  public static function fail(string $code, string $message): self {
    return new self(false, new Error($code, $message));
  }

  public function isValid(): bool {
    return $this->isValid;
  }

  /**
   * Returns the error associated with this result, if any.
   *
   * @return Error|null
   *   The error details, or null when no error is present.
   */
  public function getError(): ?Error {
    return $this->error;
  }

}