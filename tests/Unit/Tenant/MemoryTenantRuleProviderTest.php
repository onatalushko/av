<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Rule\ProhibitedWordsRule;
use App\Tenant\MemoryTenantRuleProvider;
use App\Tenant\TenantRuleSet;
use App\Tenant\UnknownTenantException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TypeError;

final class MemoryTenantRuleProviderTest extends TestCase {

  public function testReturnsRulesForTheRequestedTenant(): void {
    $ruleA = new ProhibitedWordsRule(['alpha']);
    $ruleB = new ProhibitedWordsRule(['beta']);
    $provider = new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', $ruleA),
      new TenantRuleSet('tenant-2', $ruleB),
    );

    self::assertSame([$ruleA], $provider->getRulesForTenant('tenant-1'));
    self::assertSame([$ruleB], $provider->getRulesForTenant('tenant-2'));
  }

  public function testUnknownTenantIsRejected(): void {
    $provider = new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', new ProhibitedWordsRule(['alpha'])),
    );

    $this->expectException(UnknownTenantException::class);
    $provider->getRulesForTenant('tenant-2');
  }

  public function testProviderWithoutTenantsRejectsEveryLookup(): void {
    $provider = new MemoryTenantRuleProvider();

    $this->expectException(UnknownTenantException::class);
    $provider->getRulesForTenant('tenant-1');
  }

  public function testDuplicateTenantIdsAreRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', new ProhibitedWordsRule(['alpha'])),
      new TenantRuleSet('tenant-1', new ProhibitedWordsRule(['beta'])),
    );
  }
}
