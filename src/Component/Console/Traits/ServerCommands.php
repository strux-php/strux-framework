<?php

declare(strict_types=1);

namespace Strux\Component\Console\Traits;

use Exception;

trait ServerCommands
{
    private function linkStorage(): void
    {
        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 4);
        
        $publicDir = $this->container->has(\Strux\Component\Config\DirectoryInterface::class) 
            ? $this->container->get(\Strux\Component\Config\DirectoryInterface::class)->get('public')
            : \Strux\Component\Config\DirectoryResolver::getDefaults($rootPath)['public'];

        $publicPath = $publicDir . '/storage';
        $storagePath = $rootPath . '/storage/app/web';

        if (file_exists($publicPath) || is_link($publicPath)) {
            echo "The [" . basename($publicDir) . "/storage] link already exists.\n";
            return;
        }
        if (!is_dir($storagePath)) {
            mkdir($storagePath, 0755, true);
        }
        try {
            symlink($storagePath, $publicPath);
            echo "The [" . basename($publicDir) . "/storage] directory has been linked.\n";
        } catch (Exception $e) {
            echo "Error creating symlink: " . $e->getMessage() . "\n";
        }
    }

    private function unlinkStorage(): void
    {
        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 4);
        
        $publicDir = $this->container->has(\Strux\Component\Config\DirectoryInterface::class) 
            ? $this->container->get(\Strux\Component\Config\DirectoryInterface::class)->get('public')
            : \Strux\Component\Config\DirectoryResolver::getDefaults($rootPath)['public'];

        $publicPath = $publicDir . '/storage';

        if (!file_exists($publicPath) && !is_link($publicPath)) {
            echo "The [" . basename($publicDir) . "/storage] link does not exist.\n";
            return;
        }

        try {
            if (is_link($publicPath)) {
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    rmdir($publicPath);
                } else {
                    unlink($publicPath);
                }
            } else {
                echo "Error: [" . basename($publicDir) . "/storage] is a directory, not a symlink. Manual removal required.\n";
                return;
            }

            echo "The [" . basename($publicDir) . "/storage] link has been removed.\n";
        } catch (Exception $e) {
            echo "Error removing symlink: " . $e->getMessage() . "\n";
        }
    }

    public function runServer($port = null, array $options = []): void
    {
        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : (property_exists($this, 'rootPath') ? $this->rootPath : dirname(__DIR__, 4));

        $publicDir = $this->container->has(\Strux\Component\Config\DirectoryInterface::class)
            ? $this->container->get(\Strux\Component\Config\DirectoryInterface::class)->get('public')
            : \Strux\Component\Config\DirectoryResolver::getDefaults($rootPath)['public'];

        // Normalize arguments/options
        $opts = is_array($port) ? $port : (is_array($options) ? $options : []);
        $argPort = (!is_array($port) && $port !== null && $port !== '') ? (int)$port : null;

        $envAppUrl = function_exists('env') ? env('APP_URL') : ($_ENV['APP_URL'] ?? null);
        $urlPort = $envAppUrl ? parse_url($envAppUrl, PHP_URL_PORT) : null;
        $urlHost = $envAppUrl ? parse_url($envAppUrl, PHP_URL_HOST) : null;

        // Port resolution: --port= / -p= > positional port argument > env('PORT') > APP_URL port > 8000
        $cliPort = $opts['port'] ?? $opts['p'] ?? null;
        if ($cliPort === true) {
            $cliPort = $argPort;
        }

        $resolvedPort = $cliPort
            ?? $argPort
            ?? (function_exists('env') ? env('PORT') : ($_ENV['PORT'] ?? null))
            ?? $urlPort
            ?? 8000;

        // Host resolution: --host= / -h= > APP_URL host > 127.0.0.1
        $cliHost = $opts['host'] ?? $opts['h'] ?? null;
        $resolvedHost = ($cliHost && $cliHost !== true) ? $cliHost : ($urlHost ?: '127.0.0.1');

        echo "\033[32m[Strux]\033[0m Development server started: \033[36mhttp://{$resolvedHost}:{$resolvedPort}\033[0m\n";
        echo "\033[32m[Strux]\033[0m Document root: {$publicDir}\n";
        echo "\033[33mPress Ctrl+C to stop the server\033[0m\n\n";

        passthru("php -S {$resolvedHost}:{$resolvedPort} -t " . escapeshellarg($publicDir));
    }
}