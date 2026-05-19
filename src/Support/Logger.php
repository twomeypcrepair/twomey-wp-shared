<?php
declare(strict_types=1);

namespace Twomey\Shared\Support;

/**
 * Rotating transient ring buffer + optional file sink for plugin diagnostics.
 *
 * Per spec §0.2 #9, every Twomey plugin writes through this Logger. The
 * transient ring keeps the most recent N entries (default 200) for the
 * admin Diagnostics tab; the file sink (off by default) writes to
 * wp-content/uploads/twomey-{slug}-logs/ with a .htaccess deny.
 *
 * Sensitive values (client_secret, access_token, refresh_token, bearer
 * tokens) are redacted before write — never logged in plaintext.
 */
final class Logger
{
    public const LEVEL_DEBUG = 'debug';
    public const LEVEL_INFO  = 'info';
    public const LEVEL_WARN  = 'warn';
    public const LEVEL_ERROR = 'error';

    private const REDACTION_PATTERNS = [
        '/("client_secret"\s*:\s*")[^"]+(")/i'   => '$1***REDACTED***$2',
        '/("access_token"\s*:\s*")[^"]+(")/i'    => '$1***REDACTED***$2',
        '/("refresh_token"\s*:\s*")[^"]+(")/i'   => '$1***REDACTED***$2',
        '/("api_token"\s*:\s*")[^"]+(")/i'       => '$1***REDACTED***$2',
        '/(Bearer\s+)[A-Za-z0-9._\-]+/i'         => '$1***REDACTED***',
        '/(Basic\s+)[A-Za-z0-9+\/=]+/i'          => '$1***REDACTED***',
    ];

    public function __construct(
        private readonly string $namespace,
        private readonly int $maxEntries = 200,
        private readonly bool $fileSinkEnabled = false,
        private readonly string $fileSlug = ''
    ) {}

    public function debug(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_DEBUG, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_INFO, $message, $context);
    }

    public function warn(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_WARN, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write(self::LEVEL_ERROR, $message, $context);
    }

    public function entries(): array
    {
        if (! \function_exists('get_transient')) {
            return [];
        }

        $ring = \get_transient($this->transientKey());

        return \is_array($ring) ? $ring : [];
    }

    public function clear(): void
    {
        if (\function_exists('delete_transient')) {
            \delete_transient($this->transientKey());
        }
    }

    private function write(string $level, string $message, array $context): void
    {
        $entry = [
            'ts'      => \time(),
            'level'   => $level,
            'message' => $message,
            'context' => $this->redact($context),
        ];

        $ring = $this->entries();
        $ring[] = $entry;
        if (\count($ring) > $this->maxEntries) {
            $ring = \array_slice($ring, -$this->maxEntries);
        }

        if (\function_exists('set_transient')) {
            \set_transient($this->transientKey(), $ring, DAY_IN_SECONDS);
        }

        if ($this->fileSinkEnabled && $this->fileSlug !== '') {
            $this->writeFile($entry);
        }
    }

    private function redact(array $context): array
    {
        $json = \wp_json_encode($context);
        if ($json === false) {
            return [];
        }

        foreach (self::REDACTION_PATTERNS as $pattern => $replacement) {
            $json = \preg_replace($pattern, $replacement, $json) ?? $json;
        }

        $decoded = \json_decode($json, true);

        return \is_array($decoded) ? $decoded : [];
    }

    private function transientKey(): string
    {
        return $this->namespace . '_log_ring';
    }

    private function writeFile(array $entry): void
    {
        if (! \function_exists('wp_upload_dir')) {
            return;
        }

        $uploads = \wp_upload_dir();
        if (empty($uploads['basedir'])) {
            return;
        }

        $dir = \trailingslashit($uploads['basedir']) . 'twomey-' . $this->fileSlug . '-logs';
        if (! \is_dir($dir)) {
            \wp_mkdir_p($dir);
            @\file_put_contents($dir . '/.htaccess', "Order deny,allow\nDeny from all\n");
            @\file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n");
        }

        $line = \sprintf(
            "[%s] %s %s %s\n",
            \gmdate('c', $entry['ts']),
            \strtoupper($entry['level']),
            $entry['message'],
            \wp_json_encode($entry['context'])
        );

        @\file_put_contents($dir . '/' . \gmdate('Y-m-d') . '.log', $line, FILE_APPEND);
    }
}
