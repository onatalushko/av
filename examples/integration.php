<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Entity\Document;
use App\Rule\MaxDocumentSizeRule;
use App\Rule\ProhibitedWordsRule;
use App\Rule\RequiredMetadataFieldsRule;
use App\Tenant\MemoryTenantRuleProvider;
use App\Tenant\TenantRuleSet;
use App\Validation\Validator;

$provider = new MemoryTenantRuleProvider(
  new TenantRuleSet(
    'tenant-1',
    new MaxDocumentSizeRule(100),
    new RequiredMetadataFieldsRule(['title', 'author']),
    new ProhibitedWordsRule(['confidential']),
  ),
  new TenantRuleSet(
    'tenant-2',
    new MaxDocumentSizeRule(500),
    new RequiredMetadataFieldsRule(['reference']),
  ),
);
$validator = new Validator($provider);

$documents = [
  new Document('doc-1', 'tenant-1', 'Quarterly report', ['title' => 'Q1', 'author' => 'A. User']),
  new Document('doc-2', 'tenant-1', 'This is confidential', ['title' => 'Draft']),
  new Document('doc-3', 'tenant-2', 'This is confidential', ['reference' => 'R-42']),
  new Document('doc-4', 'tenant-2', 'Quarterly report', []),
];

foreach ($documents as $document) {
  $applicableRules = $provider->getRulesForTenant($document->getTenantId());
  printf("Tenant %s has %d applicable rules.\n", $document->getTenantId(), count($applicableRules));

  $result = $validator->validate($document);
  if ($result->isValid()) {
    printf("Document %s passed validation.\n", $document->getId());
    continue;
  }

  printf("Document %s failed validation:\n", $document->getId());
  foreach ($result->getMessages() as $message) {
    printf("- %s\n", $message);
  }
}