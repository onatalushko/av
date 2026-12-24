<?php

declare(strict_types=1);

namespace App\Rule;

use App\Entity\Document;
use App\Validation\RuleResult;
use InvalidArgumentException;

/**
 * Validates document content against a configured list of prohibited words or phrases.
 *
 * @throws InvalidArgumentException
 *   If the prohibited words list is empty, not sequential, or contains an invalid entry.
 */
final class ProhibitedWordsRule implements ValidationRule {

  public const ERROR_CODE = 'content.prohibited_word';
  public const ERROR_MESSAGE = 'Document content contains prohibited text "%s".';

  /** @var string[] */
  private readonly array $words;

  /** @param string[] $words */
  public function __construct(array $words) {
    if (array_values($words) !== $words || $words === []) {
      throw new InvalidArgumentException('Prohibited words must be a non-empty list.');
    }

    $ret = [];
    foreach ($words as $word) {
      // @phpstan-ignore function.alreadyNarrowedType (PHP does not check array item types at runtime)
      if (!is_string($word) || trim($word) === '') {
        throw new InvalidArgumentException('Prohibited words must be non-empty strings.');
      }

      if (!in_array($word, $ret, true)) {
        $ret[] = $word;
      }
    }

    $this->words = $ret;
  }

  /**
   * {@inheritdoc }
   */
  public function validate(Document $document): RuleResult {
    $messages = [];
    $content = $document->getContent();
    foreach ($this->words as $word) {
      if (stripos($content, $word) === false) {
        continue;
      }

      $messages[] = sprintf(self::ERROR_MESSAGE, $word);
    }

    if ($messages === []) {
      return RuleResult::ok();
    }

    return RuleResult::fail(self::ERROR_CODE, implode(' ', $messages));
  }
}