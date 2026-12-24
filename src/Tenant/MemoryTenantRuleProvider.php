<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Rule\ValidationRule;
use InvalidArgumentException;

final class MemoryTenantRuleProvider implements TenantRuleProvider {

  /** @var array<string, TenantRuleSet> */
  private readonly array $ruleSets;

  public function __construct(TenantRuleSet ...$ruleSets) {
    $map = [];
    foreach ($ruleSets as $ruleSet) {
      $tenantId = $ruleSet->getTenantId();
      if (isset($map[$tenantId])) {
        throw new InvalidArgumentException(sprintf('Tenant "%s" is configured more than once.', $tenantId));
      }

      $map[$tenantId] = $ruleSet;
    }

    $this->ruleSets = $map;
  }

  /** @return ValidationRule[] */
  public function getRulesForTenant(string $tenantId): array {
    if (!isset($this->ruleSets[$tenantId])) {
      throw new UnknownTenantException($tenantId);
    }

    return $this->ruleSets[$tenantId]->getRules();
  }
}