<?php

declare(strict_types=1);

namespace TestCases;

use Generator;
use PHPUnit\Framework\TestCase;

/**
 * Only public assets of the application are sent, whether the URI path or the `p` parameter names them.
 */
class StaticFileTest extends TestCase
{

	private const FILES = [
		'.env',
		'config/config.neon',
		'private/config.neon',
		'logs/app.log',
		'dump.sql',
		'composer.lock',
		'composer.json',
		'templates/page.latte',
		'assets/sf/style.css',
		'assets/sf/upper.CSS',
		'assets/sf/a b.css',
		'dist/sf/app.js',
		'public/sf/font.woff2',
		'upload/sf/photo.JPG',
		'upload/sf/logo.svg',
		'robots.txt',
		'favicon.ico',
		'assets/.env',
		'assets/.hidden/style.css',
		'assets/sf/script.php',
		'assets/sf/script.PHP',
		'assets/sf/script.phtml',
		'assets/sf/script.phar',
		'assets/sf/config.neon',
		'assets/sf/trailing.css.',
		'assets/sf/trailing.css ',
		'assets/sf/back\\slash.css',
		'upload/sf/page.html',
		'upload/sf/script.js',
	];

	/** Link => target, both relative to the application root */
	private const LINKS = [
		'assets/sf/to-env.css' => '.env',
		'assets/sf/to-folder' => 'config',
		'assets/sf/to-dist.js' => 'dist/sf/app.js',
	];

	private static string $base;

	private static string $root;

	public static function setUpBeforeClass(): void {
		self::$base = sys_get_temp_dir().'/lsr-static-'.bin2hex(random_bytes(6));
		self::$root = self::$base.'/app/';
		foreach (self::FILES as $file) {
			self::put(self::$root.$file, 'FILE:'.$file);
		}
		self::put(self::$base.'/outside.txt', 'FILE:outside');
		self::put(self::$base.'/shared/shared.jpg', 'FILE:shared');
		foreach (self::LINKS as $link => $target) {
			symlink(self::$root.$target, self::$root.$link);
		}
		symlink(self::$base.'/outside.txt', self::$root.'assets/sf/out.txt');
		symlink(self::$base.'/shared', self::$root.'upload/sf-shared');
	}

	public static function tearDownAfterClass(): void {
		self::remove(self::$base);
	}

	private static function put(string $file, string $content): void {
		if (!is_dir(dirname($file))) {
			mkdir(dirname($file), 0777, true);
		}
		file_put_contents($file, $content);
	}

	private static function remove(string $path): void {
		if (is_dir($path) && !is_link($path)) {
			foreach (array_diff(scandir($path), ['.', '..']) as $entry) {
				self::remove($path.'/'.$entry);
			}
			rmdir($path);
			return;
		}
		unlink($path);
	}

	public function publicPaths(): Generator {
		yield 'asset' => ['/assets/sf/style.css', 'assets/sf/style.css'];
		yield 'upper case extension' => ['/assets/sf/upper.CSS', 'assets/sf/upper.CSS'];
		yield 'encoded space' => ['/assets/sf/a%20b.css', 'assets/sf/a b.css'];
		yield 'built asset' => ['/dist/sf/app.js', 'dist/sf/app.js'];
		yield 'public folder' => ['/public/sf/font.woff2', 'public/sf/font.woff2'];
		yield 'uploaded photo' => ['/upload/sf/photo.JPG', 'upload/sf/photo.JPG'];
		yield 'uploaded svg' => ['/upload/sf/logo.svg', 'upload/sf/logo.svg'];
		yield 'robots' => ['/robots.txt', 'robots.txt'];
		yield 'favicon' => ['/favicon.ico', 'favicon.ico'];
		yield 'symlink between public folders' => ['/assets/sf/to-dist.js', 'dist/sf/app.js'];
	}

	public function privatePaths(): Generator {
		yield 'root' => ['/'];
		yield 'dot file' => ['/.env'];
		yield 'dot file in upper case' => ['/.ENV'];
		yield 'config' => ['/config/config.neon'];
		yield 'private config' => ['/private/config.neon'];
		yield 'log' => ['/logs/app.log'];
		yield 'sql dump' => ['/dump.sql'];
		yield 'lock file' => ['/composer.lock'];
		yield 'composer.json' => ['/composer.json'];
		yield 'template' => ['/templates/page.latte'];
		yield 'dot file in public folder' => ['/assets/.env'];
		yield 'dot folder' => ['/assets/.hidden/style.css'];
		yield 'dot dot' => ['/assets/../composer.json'];
		yield 'encoded dot dot' => ['/assets/%2e%2e/private/config.neon'];
		yield 'half encoded dot dot' => ['/assets/.%2e/composer.json'];
		yield 'double encoded dot dot' => ['/assets/%252e%252e/composer.json'];
		yield 'out of the application' => ['/assets/%2e%2e/%2e%2e/outside.txt'];
		yield 'encoded slash' => ['/assets/..%2fcomposer.json'];
		yield 'double slash' => ['/assets//sf/style.css'];
		yield 'authority form' => ['//assets/.env'];
		yield 'backslash' => ['/assets/sf/back%5Cslash.css'];
		yield 'nul byte' => ['/assets/sf/style.css%00.php'];
		yield 'folder in upper case' => ['/ASSETS/sf/style.css'];
		yield 'php in upper case' => ['/assets/sf/script.PHP'];
		yield 'phtml' => ['/assets/sf/script.phtml'];
		yield 'phar' => ['/assets/sf/script.phar'];
		yield 'config in public folder' => ['/assets/sf/config.neon'];
		yield 'trailing dot' => ['/assets/sf/trailing.css.'];
		yield 'trailing space' => ['/assets/sf/trailing.css%20'];
		yield 'trailing slash' => ['/assets/sf/style.css/'];
		yield 'uploaded html' => ['/upload/sf/page.html'];
		yield 'uploaded script' => ['/upload/sf/script.js'];
		yield 'symlink to a dot file' => ['/assets/sf/to-env.css'];
		yield 'symlinked private folder' => ['/assets/sf/to-folder/config.neon'];
		yield 'symlink out of the application' => ['/assets/sf/out.txt'];
		yield 'symlinked sub folder out of the application' => ['/upload/sf-shared/shared.jpg'];
	}

	/**
	 * @dataProvider publicPaths
	 */
	public function testPublicAssetsAreSent(string $path, string $file): void {
		self::assertSame('FILE:'.$file, $this->request($path));
	}

	/**
	 * @dataProvider privatePaths
	 */
	public function testOtherFilesAreNotSent(string $path): void {
		self::assertStringStartsWith('ROUTED:', $this->request($path));
	}

	public function queries(): Generator {
		foreach (['/index.php', '/x.php', '/index.php/x.php', '/x.ph%70'] as $path) {
			yield $path.' dot file' => [$path, '/.env'];
			yield $path.' without slash' => [$path, 'x.env'];
			yield $path.' private config' => [$path, '/private/config.neon'];
			yield $path.' dot dot' => [$path, '/assets/../private/config.neon'];
			yield $path.' encoded dot dot' => [$path, 'x%2e%2e/outside.txt'];
			yield $path.' dot dot out of the application' => [$path, '/../outside.txt'];
			yield $path.' array' => [$path, ['.env']];
		}
	}

	/**
	 * @dataProvider queries
	 *
	 * @param string|list<string> $p
	 */
	public function testTheQueryNeverNamesAPrivateFile(string $path, string|array $p): void {
		self::assertStringStartsWith('ROUTED:', $this->request($path, ['p' => $p]));
	}

	public function testTheQueryStillNamesTheRoute(): void {
		self::assertSame('ROUTED:poukazky/thank-you', $this->request('/index.php', ['p' => '/poukazky/thank-you']));
		self::assertSame('ROUTED:poukazky/pdf', $this->request('/index.php', ['p' => ['poukazky', 'pdf']]));
	}

	/**
	 * @param array<string, mixed> $get
	 */
	private function request(string $path, array $get = []): string {
		$command = [
			PHP_BINARY,
			'-d',
			'display_errors=0',
			dirname(__DIR__).'/fixtures/request.php',
			self::$root,
			$path,
			json_encode((object) $get, JSON_THROW_ON_ERROR),
		];
		$process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
		self::assertIsResource($process);
		$output = stream_get_contents($pipes[1]);
		$errors = stream_get_contents($pipes[2]);
		proc_close($process);
		self::assertNotSame('', $output, (string) $errors);
		return $output;
	}

}
