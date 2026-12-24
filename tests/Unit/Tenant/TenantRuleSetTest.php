<?php

declare(strict_types=1);

namespace App\Tests\Unit\Tenant;

use App\Rule\MaxDocumentSizeRule;
use App\Rule\ProhibitedWordsRule;
use App\Tenant\TenantRuleSet;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use TypeError;

final class TenantRuleSetTest extends TestCase {

  public function testKeepsTenantIdAndRulesInOrder(): void {
    $first = new ProhibitedWordsRule(['blocked']);
    $second = new MaxDocumentSizeRule(10);
    $ruleSet = new TenantRuleSet('tenant-1', $first, $second);

    self::assertSame('tenant-1', $ruleSet->getTenantId());
    self::assertSame([$first, $second], $ruleSet->getRules());
  }

  public function testEmptyTenantIdIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new TenantRuleSet('', new ProhibitedWordsRule(['blocked']));
  }

  public function testTenantWithoutRulesIsRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new TenantRuleSet('tenant-1');
  }

}
