<?php

declare(strict_types=1);

namespace App\Rule;

use App\Entity\Document;
use App\Validation\RuleResult;

interface ValidationRule {

  /**
   * Validates the given document and returns the rule evaluation result.
   *
   * @param Document $document
   *   Document to validate.
   *
   * @return RuleResult
   *   Result of the validation.
   */
  public function validate(Document $document): RuleResult;

}