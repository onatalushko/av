<?php

declare(strict_types=1);

namespace App\Rule;

use App\Entity\Document;
use App\Validation\RuleResult;
use InvalidArgumentException;

final class RequiredMetadataFieldsRule implements ValidationRule {

  public const ERROR_CODE = 'metadata.required';
  public const ERROR_MESSAGE = 'Missing or empty required metadata: %s.';

  /** @var string[] */
  private readonly array $fields;

  /** @param string[] $fields */
  public function __construct(array $fields) {
    if (array_values($fields) !== $fields || $fields === []) {
      throw new InvalidArgumentException('Required metadata fields must be a non-empty list.');
    }

    $ret = [];
    foreach ($fields as $field) {
      // @phpstan-ignore function.alreadyNarrowedType (PHP does not check array item types at runtime)
      if (!is_string($field) || trim($field) === '') {
        throw new InvalidArgumentException('Required metadata field names must be non-empty strings.');
      }
      if (!in_array($field, $ret, true)) {
        $ret[] = $field;
      }
    }

    $this->fields = $ret;
  }

  /**
   * {@inheritdoc }
   */
  public function validate(Document $document): RuleResult {
    $missing = [];
    foreach ($this->fields as $field) {
      $value = $document->getMetadataItem($field);
      if ($value === null || $value === '') {
        $missing[] = $field;
      }
    }

    if ($missing === []) {
      return RuleResult::ok();
    }

    return RuleResult::fail(self::ERROR_CODE,
      sprintf(self::ERROR_MESSAGE, '"' . implode('", "', $missing) . '"'),
    );
  }
}