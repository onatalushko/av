<?php

declare(strict_types=1);

namespace App\Rule;

use App\Entity\Document;
use App\Validation\RuleResult;
use InvalidArgumentException;

final class MaxDocumentSizeRule implements ValidationRule {

  public const ERROR_CODE = 'document.too_large';
  public const ERROR_MESSAGE = 'Document size of %d characters exceeds the maximum of %d characters.';

  public function __construct(private readonly int $maximumCharacters) {
    if ($maximumCharacters < 1) {
      throw new InvalidArgumentException('Maximum document size must be greater than zero.');
    }
  }

  /**
   * {@inheritdoc }
   */
  public function validate(Document $document): RuleResult {
    $size = mb_strlen($document->getContent(), 'UTF-8');
    if ($size <= $this->maximumCharacters) {
      return RuleResult::ok();
    }

    return RuleResult::fail(self::ERROR_CODE,
      sprintf(self::ERROR_MESSAGE, $size, $this->maximumCharacters),
    );
  }

}