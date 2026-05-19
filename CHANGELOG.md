# Changelog

All notable changes to `twomey/wp-shared` are documented in this file.
Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/);
versioning follows [Semantic Versioning](https://semver.org/).

## [0.1.0] - 2026-05-19

### Added
- `Twomey\Shared\Security\Crypto` — libsodium `secretbox` encrypt/decrypt with
  per-site key in `wp_options` (autoload=false). Sourced from FluentCart
  plugins spec §0.3.
- `Twomey\Shared\Support\Logger` — rotating transient ring buffer + optional
  file sink. Built-in redaction for `client_secret`, `access_token`,
  `refresh_token`, `api_token`, `Bearer …`, `Basic …`.
- Composer PSR-4 autoload (`Twomey\Shared\`).
- PHPUnit dev dependency for forthcoming unit tests.
