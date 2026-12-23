<?php

declare(strict_types=1);

namespace Lsr\Core\Requests;

/**
 * The files of an application that may be sent to any visitor.
 *
 * Public are only the asset folders and a few well-known files in the application root. Everything else under ROOT
 * (configuration, logs, sources, dot files) is private, however its path is spelled.
 */
final class StaticFile
{
    /** Uploaded content: media only, nothing a browser runs as a script or a page of the site itself */
    private const MEDIA = [
        'avif' => 'image/avif',
        'gif' => 'image/gif',
        'ico' => 'image/x-icon',
        'jpeg' => 'image/jpeg',
        'jpg' => 'image/jpeg',
        'm4a' => 'audio/mp4',
        'mp3' => 'audio/mpeg',
        'mp4' => 'video/mp4',
        'ogg' => 'audio/ogg',
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'svg' => 'image/svg+xml',
        'wav' => 'audio/wav',
        'webm' => 'video/webm',
        'webp' => 'image/webp',
    ];

    /** Built and hand written browser assets */
    private const ASSETS = self::MEDIA + [
        'css' => 'text/css',
        'eot' => 'application/vnd.ms-fontobject',
        'js' => 'text/javascript',
        'json' => 'application/json',
        'map' => 'application/json',
        'mjs' => 'text/javascript',
        'otf' => 'font/otf',
        'ttf' => 'font/ttf',
        'txt' => 'text/plain',
        'wasm' => 'application/wasm',
        'webmanifest' => 'application/manifest+json',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'xml' => 'text/xml',
    ];

    /** Public folders under ROOT and the file types each of them may serve */
    private const FOLDERS = [
        'assets' => self::ASSETS,
        'build/assets' => self::ASSETS,
        'dist' => self::ASSETS,
        'public' => self::ASSETS,
        'upload' => self::MEDIA,
    ];

    /** Files browsers and crawlers expect in the root of a site */
    private const ROOT_FILES = [
        'ads.txt',
        'android-chrome-192x192.png',
        'android-chrome-512x512.png',
        'apple-touch-icon-precomposed.png',
        'apple-touch-icon.png',
        'browserconfig.xml',
        'favicon-16x16.png',
        'favicon-32x32.png',
        'favicon.ico',
        'favicon.svg',
        'humans.txt',
        'manifest.json',
        'manifest.webmanifest',
        'robots.txt',
        'service-worker.js',
        'site.webmanifest',
        'sitemap.xml',
        'sw.js',
    ];

    /**
     * Resolve a URI path to a public file
     *
     * @param  string  $uriPath  Percent-encoded path of the request URI
     *
     * @return non-empty-string|null Real path of the file, null when the path does not name a public file
     */
    public static function find(string $uriPath): ?string {
        if ( ! defined('ROOT') || ! str_starts_with($uriPath, '/')) {
            return null;
        }

        $relative = urldecode(substr($uriPath, 1));
        if ($relative === '' || strpbrk($relative, "\0\\") !== false || ! self::hasPlainSegments($relative)) {
            return null;
        }

        $isRootFile = in_array($relative, self::ROOT_FILES, true);
        if ( ! $isRootFile && ! self::isAllowedIn($relative, $relative)) {
            return null;
        }

        // The same string older lsr/core versions read after asking isStaticFile()
        $file = realpath(urldecode(ROOT . substr($uriPath, 1)));
        $root = realpath(ROOT);
        if ($file === false || $root === false || ! is_file($file)) {
            return null;
        }

        if ($isRootFile && $file === $root . DIRECTORY_SEPARATOR . $relative) {
            return $file;
        }

        // Symlinks are resolved by now: the target has to be a public file too
        foreach (array_keys(self::FOLDERS) as $folder) {
            $base = realpath(ROOT . $folder);
            if ($base === false || str_starts_with($root . DIRECTORY_SEPARATOR, $base . DIRECTORY_SEPARATOR)) {
                continue;
            }
            if ( ! str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
                continue;
            }
            $inside = str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($base) + 1));
            if (self::hasPlainSegments($inside) && self::isAllowedIn($folder . '/' . $inside, $inside)) {
                return $file;
            }
        }

        return null;
    }

    /**
     * MIME type of a public file type, decided by the extension and never by the content
     *
     * @return non-empty-string|null
     */
    public static function mimeType(string $file): ?string {
        return self::ASSETS[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
    }

    /**
     * Response headers for a file returned by find()
     *
     * @return array<non-empty-string, non-empty-string>
     */
    public static function headers(string $file): array {
        $mime = self::mimeType($file) ?? 'application/octet-stream';
        $headers = [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ];
        // SVG and XML can carry scripts, which must not run with the origin of the site
        if ($mime === 'image/svg+xml' || $mime === 'text/xml') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }
        return $headers;
    }

    /**
     * No empty, dot or hidden segment and no trailing dot or space, which some file systems ignore
     */
    private static function hasPlainSegments(string $path): bool {
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment[0] === '.' || str_ends_with($segment, '.') || str_ends_with($segment, ' ')) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param  string  $path  Path relative to ROOT
     * @param  string  $name  Path carrying the file extension
     */
    private static function isAllowedIn(string $path, string $name): bool {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        foreach (self::FOLDERS as $folder => $types) {
            if (str_starts_with($path, $folder . '/')) {
                return isset($types[$extension]);
            }
        }
        return false;
    }
}
