# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `FinancialYear` value object (1 April–31 March): `fromDate()`,
  `fromStartYear()`, `current()`, labels (`2026-27`, `FY26-27`,
  `FY 2026-27`), `monthIndex()` (April = 1), `contains()`, `next()` /
  `previous()`, assessment year (`AY 2027-28`) and invoice segment
  (`26-27`).
- `Quarter` value object (Q1 Apr–Jun … Q4 Jan–Mar) with months,
  month labels and next/previous across financial years.
- `GstPeriod`: monthly period with GST portal code (`MMYYYY`) and
  quarterly (QRMP) period aligned with financial-year quarters.
  Period identification only — no due dates.
- `AcademicYear` with configurable start month (default April;
  June-start sessions supported).
- Strict ISO date-string parsing: ambiguous and impossible dates are
  rejected. Typed exceptions: `InvalidDate`, `InvalidYear`,
  `InvalidStartMonth`, `InvalidQuarter`.
- Zero runtime dependencies.
