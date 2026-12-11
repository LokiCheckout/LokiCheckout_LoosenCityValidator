# Fail closed in the loosened city validator

- Date: 2026-12-11
- Status: Accepted

## Context
`LokiCheckout\LoosenCityValidator\Validator\CityValidator` replaces the core `Magento\Customer\Model\Validator\City` via a global preference in `etc/di.xml`. It is used for every `customer_address` save (frontend, admin, REST, GraphQL, import).

Its `isValidCity()` method returned `true` whenever the anchored regex did not match, so any value up to 100 bytes passed validation, including HTML, template directives, newlines, spreadsheet formulas and invalid UTF-8. This removed the defense in depth that the core validator provides. At the same time the regex itself (`/^[\p{L}0-9\-\ \']+$/u`) was stricter than the core pattern, which the fail-open behavior hid. The length limit counted bytes instead of characters.

## Decision
- `isValidCity()` now returns `true` only when the regex fully matches (`preg_match(...) === 1`). A non-match or a PCRE error (such as invalid UTF-8) is invalid.
- The default regex is the core character set plus a slash, without tabs or newlines: `/^[\p{L}\p{M}\d \-\'’.,&()\/]+$/u`.
- The maximum length is checked with `mb_strlen()` in characters, matching core's `{1,100}`.
- The error message is translatable and lists the allowed characters.
- The preference stays global. The module's purpose is to loosen the core validation consistently in all areas, and scoping it per area or turning it into a plugin was not needed for this fix.

## Consequences
- Backward compatibility: city values containing characters outside the allowed set (for example `<`, `>`, `"`, `{`, `}`, `=`, `;`, tabs, newlines or invalid UTF-8) are now rejected, where they were wrongly accepted before.
- Behavior: city values with `.`, `,`, `&`, `(`, `)`, `’`, `/` or combining accents are now accepted; values up to 100 characters (not bytes) are accepted.
- Configuration, DB schema, DI, events, API: no changes; the `regex` and `maximumLength` constructor arguments remain configurable via DI.
- Dependencies: `ext-mbstring` is now required in `composer.json`.
- Translations: the error message changed and is now passed through `__()`.

## Upgrade notes
Existing addresses with now-invalid city values fail validation the next time they are saved and need to be corrected. Integrations that overrode the `regex` argument via DI must make sure their pattern is anchored (`^...$`), because a non-matching value is now rejected.
