# Changelog

All notable changes to `arillo/silverstripe-utils` are documented here.

## 0.2.0 - 2026-07-15

### Added

- `Arillo\Utils\TemplateSanitiser` — neutralises SilverStripe template syntax in
  author-/user-editable content before rendering, mitigating the template-injection
  RCE class (CVE-2026-54718) reachable via `SSViewer::fromString()`. Provides
  `sanitise(string)` and a drop-in `fromString(?string $template, $data)` renderer.
- Dev tooling: `require-dev` (phpunit, php_codesniffer), a `phpunit.xml.dist`, and a
  `SapphireTest` suite covering the modern `<%t` and legacy `<% _t()` vectors,
  `$Var` preservation, idempotence, and null safety.
