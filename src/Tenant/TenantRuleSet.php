<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Rule\ValidationRule;
use InvalidArgumentException;

/**
 * Validation rules configured for one tenant.
 */
final class TenantRuleSet {

  /** @var ValidationRule[] */
  private readonly array $rules;

  public function __construct(
    private readonly string $tenantId,
    ValidationRule ...$rules,
  ) {
    if ($tenantId === '') {
      throw new InvalidArgumentException('Tenant ID must not be empty.');
    }

    if ($rules === []) {
      throw new InvalidArgumentException('A tenant must have at least one validation rule.');
    }

    $this->rules = array_values($rules);
  }

  public function getTenantId(): string {
    return $this->tenantId;
  }

  /** @return ValidationRule[] */
  public function getRules(): array {
    return $this->rules;
  }

}