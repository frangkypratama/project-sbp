<?php

namespace Tests;

use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Collection;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;
use Symfony\Component\Process\Process;

abstract class DuskTestCase extends BaseTestCase
{
    private const SERVER_HOST = '127.0.0.1';

    private const SERVER_PORT = 8100;

    /** Server PHP bawaan yang melayani aplikasi selama test browser berjalan. */
    private static ?Process $server = null;

    /**
     * Prepare for Dusk test execution.
     */
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! static::runningInSail()) {
            static::startChromeDriver(['--port=9515']);
        }

        static::startAppServer();
    }

    /**
     * Jalankan aplikasi di port khusus dengan database file khusus (database/dusk.sqlite).
     * Variabel env diteruskan eksplisit supaya server tidak pernah menyentuh database development.
     */
    private static function startAppServer(): void
    {
        if (self::$server !== null) {
            return;
        }

        $basePath = dirname(__DIR__);
        $database = $basePath.'/database/dusk.sqlite';
        if (! file_exists($database)) {
            touch($database);
        }

        if (@fsockopen(self::SERVER_HOST, self::SERVER_PORT)) {
            throw new RuntimeException('Port '.self::SERVER_PORT.' sudah dipakai; hentikan prosesnya agar test browser tidak mengenai server lain.');
        }

        self::$server = new Process(
            [PHP_BINARY, '-S', self::SERVER_HOST.':'.self::SERVER_PORT, '-t', $basePath.'/public', $basePath.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
            // server.php memuat index.php dari getcwd(), jadi harus berjalan dari folder public (seperti artisan serve).
            $basePath.'/public',
            [
                'APP_ENV' => 'local',
                'APP_URL' => 'http://'.self::SERVER_HOST.':'.self::SERVER_PORT,
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => $database,
                'SESSION_DRIVER' => 'file',
                'CACHE_STORE' => 'array',
                'QUEUE_CONNECTION' => 'sync',
                'PHP_CLI_SERVER_WORKERS' => '4',
            ],
        );
        self::$server->start();
        register_shutdown_function(fn () => self::$server?->stop());

        for ($i = 0; $i < 50; $i++) {
            if (@fsockopen(self::SERVER_HOST, self::SERVER_PORT)) {
                return;
            }
            usleep(100_000);
        }

        throw new RuntimeException('Server aplikasi untuk Dusk gagal berjalan: '.self::$server->getErrorOutput());
    }

    /**
     * Selalu arahkan browser ke server Dusk sendiri. APP_URL dari .env (mis. URL Codespace)
     * bisa bocor ke proses test lewat $_SERVER, jadi nilainya tidak dipercaya di sini.
     */
    protected function baseUrl()
    {
        return 'http://'.self::SERVER_HOST.':'.self::SERVER_PORT;
    }

    /**
     * Create the RemoteWebDriver instance.
     */
    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions)->addArguments(collect([
            $this->shouldStartMaximized() ? '--start-maximized' : '--window-size=1920,1080',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
        ])->unless($this->hasHeadlessDisabled(), function (Collection $items) {
            return $items->merge([
                '--disable-gpu',
                '--headless=new',
            ]);
        })->all());

        return RemoteWebDriver::create(
            $_ENV['DUSK_DRIVER_URL'] ?? env('DUSK_DRIVER_URL') ?? 'http://localhost:9515',
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY, $options
            )
        );
    }
}
