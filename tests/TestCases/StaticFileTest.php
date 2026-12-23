<?php

declare(strict_types=1);

namespace TestCases;

use Generator;
use Lsr\Core\Requests\Request;
use Lsr\Core\Requests\StaticFile;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Only public assets of the application may be sent as static files.
 *
 * The fixtures live under ROOT (the package directory); only what the test created is removed again.
 */
class StaticFileTest extends TestCase
{
    private const FILES = [
        // Private files of an application
        '.env',
        'sf-config/config.neon',
        'sf-config/config.ini',
        'logs/sf-test.log',
        'sf-database.sql',
        'sf-composer.lock',
        'sf-templates/page.latte',
        'sf-private.txt',
        // Public assets
        'assets/sf/style.css',
        'assets/sf/upper.CSS',
        'assets/sf/a b.css',
        'dist/sf/app.js',
        'dist/sf/app.js.map',
        'build/assets/sf/app.js',
        'upload/sf/photo.JPG',
        'upload/sf/logo.svg',
        'upload/sf/document.pdf',
        'robots.txt',
        'favicon.ico',
        'service-worker.js',
        // Files in public folders which must stay private
        'assets/.env',
        'assets/sf/.htpasswd',
        'assets/.sf-hidden/style.css',
        'assets/sf/script.php',
        'assets/sf/script.PHP',
        'assets/sf/script.phtml',
        'assets/sf/script.phar',
        'assets/sf/config.neon',
        'assets/sf/dump.sql',
        'assets/sf/page.latte',
        'assets/sf/style.scss',
        'assets/sf/README',
        'assets/sf/trailing.css.',
        'assets/sf/trailing.css ',
        'assets/sf/back\\slash.css',
        'upload/sf/page.html',
        'upload/sf/page.htm',
        'upload/sf/page.xhtml',
        'upload/sf/script.js',
        'upload/sf/style.css',
        'upload/sf/data.json',
    ];

    /** Link => target, both relative to ROOT */
    private const LINKS = [
        'assets/sf/to-private.txt' => 'sf-private.txt',
        'assets/sf/to-env.css' => '.env',
        'assets/sf/to-folder' => 'sf-config',
        'assets/sf/to-php.css' => 'assets/sf/script.php',
        'assets/sf/to-dist.js' => 'dist/sf/app.js',
    ];

    /** @var list<string> */
    private static array $created = [];

    private static string $outside = '';

    public static function setUpBeforeClass(): void {
        self::$outside = sys_get_temp_dir() . '/lsr-static-' . bin2hex(random_bytes(6));
        mkdir(self::$outside . '/shared', 0777, true);
        file_put_contents(self::$outside . '/secret.txt', 'secret');
        file_put_contents(self::$outside . '/shared/shared.jpg', 'image');
        mkdir(self::$outside . '/public/sf', 0777, true);
        file_put_contents(self::$outside . '/public/sf/font.woff2', 'font');

        foreach (self::FILES as $file) {
            self::createParents($file);
            if ( ! file_exists(ROOT . $file)) {
                file_put_contents(ROOT . $file, '<html><script>alert(1)</script></html>');
                self::$created[] = $file;
            }
        }
        foreach (self::LINKS as $link => $target) {
            self::link(ROOT . $target, $link);
        }
        self::link(self::$outside . '/secret.txt', 'assets/sf/out.txt');
        self::link(self::$outside . '/shared', 'upload/sf-shared');
        // A whole public folder may live elsewhere
        self::link(self::$outside . '/public', 'public');
    }

    public static function tearDownAfterClass(): void {
        foreach (array_reverse(self::$created) as $path) {
            $full = ROOT . $path;
            if (is_dir($full) && ! is_link($full)) {
                rmdir($full);
            } else {
                unlink($full);
            }
        }
        self::$created = [];
        unlink(self::$outside . '/secret.txt');
        unlink(self::$outside . '/shared/shared.jpg');
        rmdir(self::$outside . '/shared');
        unlink(self::$outside . '/public/sf/font.woff2');
        rmdir(self::$outside . '/public/sf');
        rmdir(self::$outside . '/public');
        rmdir(self::$outside);
    }

    private static function createParents(string $file): void {
        $path = '';
        foreach (array_slice(explode('/', $file), 0, -1) as $segment) {
            $path .= ($path === '' ? '' : '/') . $segment;
            if ( ! is_dir(ROOT . $path)) {
                mkdir(ROOT . $path);
                self::$created[] = $path;
            }
        }
    }

    private static function link(string $target, string $link): void {
        self::createParents($link);
        symlink($target, ROOT . $link);
        self::$created[] = $link;
    }

    public static function publicPaths(): Generator {
        yield 'asset' => ['/assets/sf/style.css'];
        yield 'upper case extension' => ['/assets/sf/upper.CSS'];
        yield 'encoded space' => ['/assets/sf/a%20b.css'];
        yield 'built asset' => ['/dist/sf/app.js'];
        yield 'source map' => ['/dist/sf/app.js.map'];
        yield 'public folder' => ['/public/sf/font.woff2'];
        yield 'vite asset' => ['/build/assets/sf/app.js'];
        yield 'uploaded photo' => ['/upload/sf/photo.JPG'];
        yield 'uploaded svg' => ['/upload/sf/logo.svg'];
        yield 'uploaded pdf' => ['/upload/sf/document.pdf'];
        yield 'robots' => ['/robots.txt'];
        yield 'favicon' => ['/favicon.ico'];
        yield 'service worker' => ['/service-worker.js'];
        yield 'symlink between public folders' => ['/assets/sf/to-dist.js'];
    }

    public static function privatePaths(): Generator {
        yield 'empty path' => [''];
        yield 'root' => ['/'];
        yield 'folder' => ['/assets/sf'];
        yield 'dot file in root' => ['/.env'];
        yield 'dot file in upper case' => ['/.ENV'];
        yield 'config' => ['/sf-config/config.neon'];
        yield 'ini' => ['/sf-config/config.ini'];
        yield 'log' => ['/logs/sf-test.log'];
        yield 'sql dump' => ['/sf-database.sql'];
        yield 'lock file' => ['/sf-composer.lock'];
        yield 'composer.json' => ['/composer.json'];
        yield 'template' => ['/sf-templates/page.latte'];
        yield 'text file in root' => ['/sf-private.txt'];
        yield 'dot file in public folder' => ['/assets/.env'];
        yield 'dot file in public sub folder' => ['/assets/sf/.htpasswd'];
        yield 'dot folder' => ['/assets/.sf-hidden/style.css'];
        yield 'encoded dot folder' => ['/assets/%2esf-hidden/style.css'];
        yield 'dot dot' => ['/assets/../composer.json'];
        yield 'dot dot from a deeper folder' => ['/assets/sf/../../.env'];
        yield 'encoded dot dot' => ['/assets/%2e%2e/composer.json'];
        yield 'encoded dot dot in upper case' => ['/assets/%2E%2E/composer.json'];
        yield 'half encoded dot dot' => ['/assets/.%2e/composer.json'];
        yield 'double encoded dot dot' => ['/assets/%252e%252e/composer.json'];
        yield 'encoded slash' => ['/assets/..%2fcomposer.json'];
        yield 'dot segment' => ['/assets/./sf/style.css'];
        yield 'double slash' => ['/assets//sf/style.css'];
        yield 'public folder and back' => ['/dist/../assets/sf/style.css'];
        yield 'backslash' => ['/assets/sf/back%5Cslash.css'];
        yield 'backslash dot dot' => ['/assets/..%5ccomposer.json'];
        yield 'nul byte' => ['/assets/sf/style.css%00.php'];
        yield 'folder in upper case' => ['/ASSETS/sf/style.css'];
        yield 'php' => ['/assets/sf/script.php'];
        yield 'php in upper case' => ['/assets/sf/script.PHP'];
        yield 'phtml' => ['/assets/sf/script.phtml'];
        yield 'phar' => ['/assets/sf/script.phar'];
        yield 'config in public folder' => ['/assets/sf/config.neon'];
        yield 'sql in public folder' => ['/assets/sf/dump.sql'];
        yield 'template in public folder' => ['/assets/sf/page.latte'];
        yield 'style source' => ['/assets/sf/style.scss'];
        yield 'no extension' => ['/assets/sf/README'];
        yield 'trailing dot' => ['/assets/sf/trailing.css.'];
        yield 'trailing space' => ['/assets/sf/trailing.css%20'];
        yield 'trailing slash' => ['/assets/sf/style.css/'];
        yield 'uploaded html' => ['/upload/sf/page.html'];
        yield 'uploaded htm' => ['/upload/sf/page.htm'];
        yield 'uploaded xhtml' => ['/upload/sf/page.xhtml'];
        yield 'uploaded script' => ['/upload/sf/script.js'];
        yield 'uploaded style' => ['/upload/sf/style.css'];
        yield 'uploaded json' => ['/upload/sf/data.json'];
        yield 'symlink to a private file' => ['/assets/sf/to-private.txt'];
        yield 'symlink to a dot file' => ['/assets/sf/to-env.css'];
        yield 'symlinked private folder' => ['/assets/sf/to-folder/config.neon'];
        yield 'symlink to php' => ['/assets/sf/to-php.css'];
        yield 'symlink out of the application' => ['/assets/sf/out.txt'];
        yield 'symlinked sub folder out of the application' => ['/upload/sf-shared/shared.jpg'];
    }

    #[DataProvider('publicPaths')]
    public function test_public_assets_are_static_files(string $path): void {
        self::assertTrue($this->request($path)->isStaticFile());
    }

    #[DataProvider('privatePaths')]
    public function test_other_files_are_not_static_files(string $path): void {
        self::assertFalse($this->request($path)->isStaticFile());
    }

    public function test_a_public_folder_linked_to_the_application_root_opens_nothing(): void {
        unlink(ROOT . 'public');
        symlink(ROOT, ROOT . 'public');
        try {
            self::assertFalse($this->request('/public/composer.json')->isStaticFile());
            self::assertFalse($this->request('/public/sf-private.txt')->isStaticFile());
        } finally {
            unlink(ROOT . 'public');
            symlink(self::$outside . '/public', ROOT . 'public');
        }
    }

    public static function queryPaths(): Generator {
        yield 'dot file' => [['p' => '/.env']];
        yield 'without slash' => [['p' => '.env']];
        yield 'public asset' => [['p' => '/assets/sf/style.css']];
        yield 'array' => [['p' => ['.env']]];
        yield 'encoded dot dot' => [['p' => 'x%2e%2e/secret.txt']];
    }

    /**
     * @param  array<string, string|list<string>>  $query
     */
    #[DataProvider('queryPaths')]
    public function test_the_query_never_names_a_file(array $query): void {
        foreach (['/index.php', '/index.php/x', '/x.php', '/'] as $path) {
            self::assertFalse($this->request($path)->withQueryParams($query)->isStaticFile(), $path);
        }
    }

    public function test_the_mime_type_follows_the_extension_and_not_the_content(): void {
        self::assertSame('image/jpeg', $this->request('/upload/sf/photo.JPG')->getStaticFileMime());
        self::assertSame('image/svg+xml', $this->request('/upload/sf/logo.svg')->getStaticFileMime());
        self::assertSame('text/plain', $this->request('/robots.txt')->getStaticFileMime());
        self::assertSame('text/css', $this->request('/assets/sf/upper.CSS')->getStaticFileMime());
    }

    public function test_scripts_in_images_are_sandboxed(): void {
        $svg = StaticFile::headers(ROOT . 'upload/sf/logo.svg');
        self::assertSame('nosniff', $svg['X-Content-Type-Options']);
        self::assertStringContainsString('sandbox', $svg['Content-Security-Policy']);

        $photo = StaticFile::headers(ROOT . 'upload/sf/photo.JPG');
        self::assertArrayNotHasKey('Content-Security-Policy', $photo);
    }

    public function test_the_static_file_path_is_resolved(): void {
        self::assertSame(
            realpath(ROOT . 'dist/sf/app.js'),
            $this->request('/assets/sf/to-dist.js')->getStaticFilePath(),
        );
        self::assertNull($this->request('/composer.json')->getStaticFilePath());
    }

    public function test_nothing_is_static_without_a_root(): void {
        $code = 'require $argv[1]; var_export((new Lsr\Core\Requests\Request('
            . 'new Nyholm\Psr7\ServerRequest("GET", "http://localhost/composer.json")))->isStaticFile());';
        $command = [PHP_BINARY, '-r', $code, '--', dirname(__DIR__, 2) . '/vendor/autoload.php'];
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2));
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        proc_close($process);

        self::assertSame('false', $output, (string) $errors);
    }

    private function request(string $path): Request {
        return new Request(new ServerRequest('GET', 'http://localhost' . $path));
    }
}
