<?php

declare(strict_types=1);

namespace App\Tenant;

use InvalidArgumentException;

final class UnknownTenantException extends InvalidArgumentException {

  public function __construct(string $tenantId) {
    parent::__construct(sprintf('No validation rules are configured for tenant "%s".', $tenantId));
  }
}