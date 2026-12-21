# Contributing to php-india-fiscal-calendar

Thank you for considering a contribution. This project is maintained by
Noor Infotech & Software Solutions, and contributions that make Indian
fiscal-date handling more correct are welcome.

## How to contribute

1. Fork the repository and create a branch for your change.
2. Make the change, with tests for any new or changed behaviour.
3. Run the test suite: `composer test` (or `vendor/bin/phpunit`).
4. Open a pull request against `main`, describing what changed and why.

## Rules for this project

- **Date helpers only.** No tax calculation, no filing due dates, no
  eligibility rules. Due dates change by notification; a library that
  hard-codes them will eventually mislead someone. Docs must never imply
  otherwise.
- **Zero runtime dependencies.** Framework adapters belong in separate
  packages, never in `require`.
- **Strict date parsing.** ISO `YYYY-MM-DD` strings only; ambiguous or
  impossible dates are rejected, never guessed or rolled over.
- **Immutable value objects.** New types follow the existing pattern:
  private constructor, named static factories, `readonly`, typed
  exceptions for invalid input.
- **No real business data.** Examples and tests must use fictional
  dates, names and invoice numbers.
