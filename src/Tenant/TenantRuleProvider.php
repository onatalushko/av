<?php

declare(strict_types=1);

namespace App\Tenant;

use App\Rule\ValidationRule;

interface TenantRuleProvider {

  /** @return ValidationRule[] */
  public function getRulesForTenant(string $tenantId): array;
}