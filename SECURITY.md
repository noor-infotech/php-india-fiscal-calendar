# Security Policy

## Reporting a vulnerability

If you find a security issue in php-india-fiscal-calendar, please report
it privately instead of opening a public issue.

Email: **info@noorinfotech.co.in** with the subject
"Security: php-india-fiscal-calendar".

Please include:

- What the issue is and where it is (file and line, if you know it).
- A small reproduction, if you have one.
- What you think the impact is.

We will acknowledge your report, investigate, and fix it before
disclosing anything publicly.

## Scope

This library performs local calendar arithmetic only. It makes no
network calls and handles no credentials or personal data. Incorrect
period boundaries are correctness bugs — please report those as regular
issues with the date and the expected period, unless the incorrect
result could be triggered by untrusted input in a way that bypasses
validation.
