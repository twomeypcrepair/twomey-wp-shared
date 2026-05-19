# twomey/wp-shared

Shared utility library for the Twomey WordPress portfolio. Provides
`Crypto` (libsodium symmetric encryption) and `Logger` (rotating transient
buffer + file sink, with built-in secret-pattern redaction).

Published publicly under GPL-2.0-or-later because it's generic
infrastructure — no Twomey-specific business logic. Twomey portfolio
plugins consume it via Composer VCS:

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/twomeypcrepair/twomey-wp-shared" }
    ],
    "require": {
        "twomey/wp-shared": "^0.1"
    }
}
```

## Contents

| Class | Purpose |
|---|---|
| `Twomey\Shared\Security\Crypto` | libsodium `secretbox` encrypt/decrypt for plugin-scoped secrets at rest. Per-site key persisted in `wp_options` (autoload=false) under `twomey_crypto_key`. |
| `Twomey\Shared\Support\Logger` | Rotating transient ring buffer (last 200 entries) + optional file sink. Redacts bearer tokens, client secrets, refresh tokens before write. |

## Why a shared library

Every Twomey portfolio plugin that talks to a third-party API needs
the same two primitives:

1. Encrypted at-rest storage for API credentials.
2. A diagnostics log that doesn't leak the credentials.

Duplicating this code per plugin invites drift between copies and
multiplies the security review surface. Centralizing it here gives one
audited implementation that every consumer plugin inherits at the version
they pin.

## Requirements

- PHP **8.1+**
- ext-sodium

## Versioning

Semver. Breaking changes cascade to every consumer plugin, so this
library bumps slowly and deliberately. See `CHANGELOG.md`.

## License

GPL v2 or later. Same terms as the WordPress core it integrates with.

## Authorship

Maintained by [Twomey PC Repair LLC](https://twomeypcrepair.com) for the
[twomey-* WordPress plugin portfolio](https://github.com/twomeypcrepair).
Contributions accepted via PR; for issues that affect a specific
consumer plugin, please file in that plugin's repo instead.
