<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Entity\Document;
use App\Rule\MaxDocumentSizeRule;
use App\Rule\RequiredMetadataFieldsRule;
use App\Tenant\MemoryTenantRuleProvider;
use App\Tenant\TenantRuleSet;
use App\Validation\Error;
use App\Validation\Validator;
use PHPUnit\Framework\TestCase;

final class TenantValidationIntegrationTest extends TestCase {

  public function testIntegrationExampleRunsSuccessfullyAndShowsBothOutcomes(): void {
    $projectRoot = dirname(__DIR__, 2);
    $process = proc_open(
      [PHP_BINARY, $projectRoot . '/examples/integration.php'],
      [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
      $pipes,
      $projectRoot,
    );

    self::assertIsResource($process);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);

    self::assertSame(0, $exitCode, $stderr);
    self::assertSame('', $stderr);
    self::assertStringContainsString('Tenant tenant-1 has 3 applicable rules.', $stdout);
    self::assertStringContainsString('Tenant tenant-2 has 2 applicable rules.', $stdout);
    self::assertStringContainsString('Document doc-1 passed validation.', $stdout);
    self::assertStringContainsString('Document doc-2 failed validation:', $stdout);
    self::assertStringContainsString('Missing or empty required metadata: "author".', $stdout);
    self::assertStringContainsString('Document content contains prohibited text "confidential".', $stdout);
    self::assertStringContainsString('Document doc-3 passed validation.', $stdout);
    self::assertStringContainsString('Document doc-4 failed validation:', $stdout);
    self::assertStringContainsString('Missing or empty required metadata: "reference".', $stdout);
  }

  public function testTenantSpecificRulesAreAppliedWithoutCrossTenantLeakage(): void {
    $provider = new MemoryTenantRuleProvider(
      new TenantRuleSet('tenant-1', new MaxDocumentSizeRule(5)),
      new TenantRuleSet('tenant-2', new RequiredMetadataFieldsRule(['title'])),
    );
    $validator = new Validator($provider);

    $sizeTenantWithoutMetadata = $validator->validate(
      new Document('doc-1', 'tenant-1', 'short'),
    );
    $metadataTenantOverSizeLimit = $validator->validate(
      new Document('doc-2', 'tenant-2', 'long content', ['title' => 'Report']),
    );
    $sizeViolation = $validator->validate(
      new Document('doc-3', 'tenant-1', 'too long'),
    );
    $metadataViolation = $validator->validate(
      new Document('doc-4', 'tenant-2', 'short'),
    );

    self::assertTrue($sizeTenantWithoutMetadata->isValid());
    self::assertTrue($metadataTenantOverSizeLimit->isValid());
    self::assertSame(['document.too_large'], array_map(
      static fn (Error $error): string => $error->getCode(),
      $sizeViolation->getErrors(),
    ));
    self::assertSame(['metadata.required'], array_map(
      static fn (Error $error): string => $error->getCode(),
      $metadataViolation->getErrors(),
    ));
  }
}