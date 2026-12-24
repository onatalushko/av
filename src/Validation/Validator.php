<?php

declare(strict_types=1);

namespace App\Validation;

use App\Entity\Document;
use App\Tenant\TenantRuleProvider;

class Validator {

  public function __construct(private TenantRuleProvider $ruleProvider) {}

  public function validate(Document $document): Result {
    $errors = [];
    $rules = $this->ruleProvider->getRulesForTenant($document->getTenantId());

    foreach ($rules as $rule) {
      $ruleResult = $rule->validate($document);
      if (!$ruleResult->isValid()) {
        $error = $ruleResult->getError();
        if ($error !== null) {
          $errors[] = $error;
        }
      }
    }

    return new Result($errors);
  }

}