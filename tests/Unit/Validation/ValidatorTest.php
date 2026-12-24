<?php

declare(strict_types=1);

namespace App\Tests\Unit\Validation;

use App\Entity\Document;
use App\Rule\MaxDocumentSizeRule;
use App\Rule\ProhibitedWordsRule;
use App\Rule\RequiredMetadataFieldsRule;
use App\Rule\ValidationRule;
use App\Tenant\MemoryTenantRuleProvider;
use App\Tenant\TenantRuleProvider;
use App\Tenant\TenantRuleSet;
use App\Tenant\UnknownTenantException;
use App\Validation\Error;
use App\Validation\RuleResult;
use App\Validation\Result;
use App\Validation\Validator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase {

  public function testAggregatesErrorsAndExposesMessages(): void {
    $tenant = new TenantRuleSet(
      'tenant-1',
      new MaxDocumentSizeRule(3),
      new RequiredMetadataFieldsRule(['title']),
      new ProhibitedWordsRule(['blocked']),
    );
    $validator = new Validator(new MemoryTenantRuleProvider($tenant));

    $result = $validator->validate(new Document('doc-1', 'tenant-1', 'blocked text'));

    self::assertFalse($result->isValid());
    self::assertCount(3, $result->getErrors());
    self::assertCount(3, $result->getMessages());
    self::assertSame(['document.too_large', 'metadata.required', 'content.prohibited_word'], array_map(
      static fn (Error $error): string => $error->getCode(),
      $result->getErrors(),
    ));
  }

  public function testValidDocumentPassAndTenantRulesAreIsolated(): void {
    $tenantA = new TenantRuleSet('tenant-1', new RequiredMetadataFieldsRule(['title']));
    $tenantB = new TenantRuleSet('tenant-2', new ProhibitedWordsRule(['blocked']));
    $provider = new MemoryTenantRuleProvider($tenantA, $tenantB);
    $validator = new Validator($provider);

    self::assertCount(1, $provider->getRulesForTenant('tenant-1'));
    self::assertSame([], $validator->validate(new Document('doc-1', 'tenant-1', 'clean', ['title' => 'ok']))->getErrors());
    self::assertTrue($validator->validate(new Document('doc-2', 'tenant-2', 'clean'))->isValid());
  }

  public function testUnknownTenantFailsExplicitly(): void {
    $validator = new Validator(new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', new ProhibitedWordsRule(['blocked'])),
    ));

    $this->expectException(UnknownTenantException::class);
    $validator->validate(new Document('doc-1', 'tenant-2', 'clean'));
  }

  public function testDuplicateTenantIdsAreRejected(): void {
    $this->expectException(InvalidArgumentException::class);

    new MemoryTenantRuleProvider(
      new TenantRuleSet('duplicate', new ProhibitedWordsRule(['one'])),
      new TenantRuleSet('duplicate', new ProhibitedWordsRule(['two'])),
    );
  }

  public function testCustomRuleCanBeComposedWithoutChangingValidator(): void {
    $customRule = new class implements ValidationRule {
      public function validate(Document $document): RuleResult {
        return str_starts_with($document->getContent(), 'draft:')
          ? new RuleResult(false, new Error(
            'content.draft',
            'Draft documents are not accepted. Draft content requires approval.',
          ))
          : new RuleResult(true);
      }
    };
    $validator = new Validator(new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', $customRule),
    ));

    $result = $validator->validate(new Document('doc-1', 'tenant-1', 'draft: unapproved'));

    self::assertFalse($result->isValid());
    self::assertSame(['Draft documents are not accepted. Draft content requires approval.'], $result->getMessages());
    self::assertSame('content.draft', $result->getErrors()[0]->getCode());
  }

  public function testValidatorPreservesTheRuleErrorObject(): void {
    $error = new Error('custom.failed', 'Custom validation failed.');
    $customRule = new class($error) implements ValidationRule {
      public function __construct(private readonly Error $error) {}

      public function validate(Document $document): RuleResult {
        return new RuleResult(false, $this->error);
      }
    };
    $validator = new Validator(new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', $customRule),
    ));

    $result = $validator->validate(new Document('doc-1', 'tenant-1', 'content'));

    self::assertSame($error, $result->getErrors()[0]);
  }

  public function testCustomProviderReceivesTenantIdAndItsRulesAreApplied(): void {
    $provider = new class implements TenantRuleProvider {
      public ?string $requestedTenantId = null;

      public function getRulesForTenant(string $tenantId): array {
        $this->requestedTenantId = $tenantId;

        return [new ProhibitedWordsRule(['blocked'])];
      }
    };

    $result = (new Validator($provider))->validate(new Document('doc-1', 'tenant-1', 'blocked content'));

    self::assertSame('tenant-1', $provider->requestedTenantId);
    self::assertFalse($result->isValid());
    self::assertSame(['Document content contains prohibited text "blocked".'], $result->getMessages());
  }

  public function testEmptyRuleListFromCustomProviderAllowsDocument(): void {
    $provider = new class implements TenantRuleProvider {
      public function getRulesForTenant(string $tenantId): array {
        return [];
      }
    };

    $result = (new Validator($provider))->validate(new Document('doc-1', 'tenant-1', 'content'));

    self::assertTrue($result->isValid());
    self::assertSame([], $result->getErrors());
    self::assertSame([], $result->getMessages());
  }

}