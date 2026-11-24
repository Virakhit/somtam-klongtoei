<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

class Dev extends Command
{
    protected $signature = 'dev
        {--ip= : IPv4 address of a connected network interface}
        {--port= : Laravel port (default: first free from 8000)}
        {--vite-port= : Vite port (default: first free from 5173)}
        {--no-queue : Skip the Laravel queue listener}
        {--no-logs : Skip Laravel Pail}';

    protected $description = 'Run Laravel and Vite on the local network';

    private bool $stopping = false;

    /** @var array<string, Process> */
    private array $processes = [];

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('The dev launcher requires APP_ENV=local or testing.');

            return self::FAILURE;
        }

        $runDirectory = null;

        try {
            $ip = $this->lanAddress($this->option('ip'));
            $listeners = $this->windowsListeningPorts();
            $appPortOption = $this->requestedPort('port');
            $vitePortOption = $this->requestedPort('vite-port');
            if ($appPortOption !== null && $appPortOption === $vitePortOption) {
                throw new RuntimeException('Laravel and Vite must use different ports.');
            }

            $appPort = $this->choosePort($appPortOption, 8000, $listeners, $vitePortOption);
            $vitePort = $this->choosePort($vitePortOption, 5173, $listeners, $appPort);
            $origin = "http://{$ip}:{$appPort}";
            $viteOrigin = "http://{$ip}:{$vitePort}";
            $vite = base_path('node_modules/vite/bin/vite.js');
            $node = (new ExecutableFinder)->find('node');

            if ($node === null || ! is_file($vite)) {
                throw new RuntimeException('Install Node.js and run npm install before starting dev.');
            }

            $runDirectory = storage_path('framework/cache/lan-dev-'.bin2hex(random_bytes(8)));
            if (! mkdir($runDirectory)) {
                $runDirectory = null;
                throw new RuntimeException('Could not prepare an isolated dev runtime directory.');
            }

            $hotFile = $runDirectory.'/hot';
            $environment = [
                'APP_URL' => $origin,
                'APP_CONFIG_CACHE' => $runDirectory.'/config.php',
                'SOMTAM_DEV_ORIGIN' => $origin,
                'SOMTAM_DEV_HOT_FILE' => $hotFile,
                'SOMTAM_DEV_VITE_ORIGIN' => $viteOrigin,
                'SOMTAM_DEV_VITE_CACHE' => $runDirectory.'/vite',
            ];

            $stop = function (): void {
                $this->stopping = true;
            };

            if (function_exists('sapi_windows_set_ctrl_handler')) {
                sapi_windows_set_ctrl_handler($stop);
            } elseif (extension_loaded('pcntl')) {
                $this->trap([SIGINT, SIGTERM], $stop);
            }

            $this->start('Vite', [$node, $vite], base_path(), $environment);
            $this->waitUntilReady('Vite', function () use ($hotFile, $viteOrigin): bool {
                clearstatcache(true, $hotFile);

                return is_file($hotFile) && trim(file_get_contents($hotFile)) === $viteOrigin;
            });

            // The same router as artisan serve. Launch PHP directly to keep the child's environment.
            $router = base_path('server.php');
            if (! is_file($router)) {
                $router = base_path('vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');
            }
            $this->start('Laravel', [PHP_BINARY, '-S', "0.0.0.0:{$appPort}", $router], public_path(), $environment);
            $this->waitUntilReady('Laravel', fn () => $this->canConnect($ip, $appPort));

            if (! $this->option('no-queue')) {
                $this->start('Queue', [PHP_BINARY, 'artisan', 'queue:listen', '--tries=1', '--timeout=0'], base_path(), $environment);
            }

            if (! $this->option('no-logs')) {
                if (extension_loaded('pcntl')) {
                    $this->start('Pail', [PHP_BINARY, 'artisan', 'pail', '--timeout=0'], base_path(), $environment);
                } else {
                    $this->line('Pail skipped because this PHP build has no pcntl. HTTP server output remains available.');
                }
            }

            $this->components->info("LAN login: {$origin}/login");
            $this->line("Local login: http://127.0.0.1:{$appPort}/login");
            $this->line("Vite and HMR: {$viteOrigin}");
            $this->line('Press Ctrl+C to stop.');

            while (! $this->stopping) {
                foreach ($this->processes as $name => $process) {
                    if (! $process->isRunning() && ! $this->stopping) {
                        throw new RuntimeException("{$name} stopped (exit {$process->getExitCode()}).");
                    }
                }
                usleep(100_000);
            }

            return self::SUCCESS;
        } catch (RuntimeException $exception) {
            if ($this->stopping) {
                return self::SUCCESS;
            }

            $this->error($exception->getMessage());

            return self::FAILURE;
        } finally {
            foreach (array_reverse($this->processes) as $process) {
                $process->stop(1);
            }

            if (isset($stop) && function_exists('sapi_windows_set_ctrl_handler')) {
                sapi_windows_set_ctrl_handler($stop, false);
            }

            if ($runDirectory !== null) {
                File::deleteDirectory($runDirectory);
            }
        }
    }

    private function lanAddress(?string $requested): string
    {
        $addresses = [];
        foreach (net_get_interfaces() ?: [] as $interface) {
            if (! ($interface['up'] ?? false)) {
                continue;
            }

            foreach ($interface['unicast'] ?? [] as $endpoint) {
                $address = $endpoint['address'] ?? '';
                if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) &&
                    ! str_starts_with($address, '127.') && ! str_starts_with($address, '169.254.') && $address !== '0.0.0.0') {
                    $addresses[$address] = true;
                }
            }
        }

        if ($requested !== null) {
            if (isset($addresses[$requested])) {
                return $requested;
            }

            throw new RuntimeException('--ip must be an IPv4 address assigned to an active LAN interface on this machine.');
        }

        // A UDP connect picks a source address from the routing table without sending a packet.
        $socket = @stream_socket_client('udp://192.0.2.1:9', $errno, $error, 1);
        if ($socket !== false) {
            $local = explode(':', (string) stream_socket_get_name($socket, false), 2)[0];
            fclose($socket);

            if (isset($addresses[$local])) {
                return $local;
            }
        }

        if (count($addresses) === 1) {
            return array_key_first($addresses);
        }

        $candidates = $addresses === [] ? 'No active LAN IPv4 address found.' : 'Choose a LAN address with --ip. Available: '.implode(', ', array_keys($addresses));

        throw new RuntimeException($candidates);
    }

    private function requestedPort(string $option): ?int
    {
        $value = $this->option($option);
        if ($value === null) {
            return null;
        }

        $port = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
        if ($port === false) {
            throw new RuntimeException("--{$option} must be an integer between 1 and 65535.");
        }

        return $port;
    }

    /** @return array<int, true> */
    private function windowsListeningPorts(): array
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return [];
        }

        // On Windows a socket bind can succeed even with an existing listener on that port.
        $probe = new Process(['powershell.exe', '-NoProfile', '-NonInteractive', '-Command',
            '[Console]::OutputEncoding = [Text.Encoding]::UTF8; Get-NetTCPConnection -ErrorAction Stop | Where-Object State -eq Listen | Select-Object -ExpandProperty LocalPort'],
            timeout: 12);
        $probe->mustRun();

        return array_fill_keys(array_map('intval', preg_split('/\s+/', trim($probe->getOutput()), flags: PREG_SPLIT_NO_EMPTY)), true);
    }

    /** @param array<int, true> $listeners */
    private function choosePort(?int $requested, int $default, array $listeners, ?int $reserved): int
    {
        $first = $requested ?? $default;
        $last = $requested ?? $default + 99;

        for ($port = $first; $port <= $last; $port++) {
            if ($port === $reserved || isset($listeners[$port])) {
                continue;
            }

            $socket = @stream_socket_server("tcp://0.0.0.0:{$port}", $errno, $error);
            if ($socket !== false) {
                fclose($socket);

                return $port;
            }
        }

        throw new RuntimeException($requested !== null
            ? "Port {$requested} is already in use or unavailable. Choose another port."
            : "No free port found between {$first} and {$last}. Choose a port explicitly.");
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     */
    private function start(string $name, array $command, string $directory, array $environment): void
    {
        $process = new Process($command, $directory, $environment, timeout: null);
        $process->start(fn (string $type, string $buffer) => $this->output->write($buffer, false, OutputInterface::OUTPUT_RAW));
        $this->processes[$name] = $process;
    }

    private function waitUntilReady(string $name, callable $ready): void
    {
        $deadline = microtime(true) + 25;
        do {
            if ($this->stopping || ! $this->processes[$name]->isRunning()) {
                throw new RuntimeException("{$name} stopped before it was ready.");
            }

            if ($ready()) {
                return;
            }

            usleep(100_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException("Timed out waiting for {$name} to start.");
    }

    private function canConnect(string $ip, int $port): bool
    {
        $socket = @stream_socket_client("tcp://{$ip}:{$port}", $errno, $error, 0.2);
        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }
}
