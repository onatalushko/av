# Multi-tenant document validation

PHP 8.1+ component that validates documents against rule sets configured per tenant.

## Design

Tenant lookup and validation are separate concerns. Validator asks a TenantRuleProvider for the rules of the document's tenant and then only runs them; it does not know where tenant configuration comes from. The included MemoryTenantRuleProvider is enough for the example and tests, while a real application could load rules from a database or config file by implementing the same interface, without touching the validator.

An unknown tenant throws UnknownTenantException instead of returning an empty rule list. In a multi-tenant system a missing or misspelled tenant ID is a configuration error, and silently validating with no rules would let every document pass. Failing loudly makes that mistake visible.

Every rule runs and every failure is collected into Result, rather than stopping at the first error, so the caller can show all problems at once. Each rule implements ValidationRule and returns a RuleResult, so adding a policy means writing one new class and adding it to a tenant's rule set; Validator does not change.

In a real system tenants would add, remove or clear rules, but that belongs in the storage behind a TenantRuleProvider (e.g. a database or admin UI), not in TenantRuleSet. The rule set stays immutable, so it cannot change behind a provider that already holds it, and it can never become empty and let documents pass without checks.

## Known limitations
Prohibited words are matched as substrings (ban matches banana).

Case-insensitive matching works for ASCII only; non-ASCII text (e.g. Cyrillic) is compared case-sensitively.

## Run

```bash
composer install
composer test
composer analyse
php examples/integration.php
```
