<?php

namespace App\Services;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

class ShellService extends Service
{
    /**
     * Execute a shell command after validating the configured secret.
     *
     * @return array{
     *     status: int,
     *     body: array{
     *         resultCode: int,
     *         output: array<int, string>
     *     }
     * }
     */
    public function execute(string $secret, string $command): array
    {
        $shellSecret = $this->getShellSecret();

        if ($shellSecret && hash_equals($shellSecret, $secret)) {
        } else {
            throw new AccessDeniedHttpException;
        }

        try {
            $process = Process::fromShellCommandline($command);
            $process->setTimeout(300);
            $process->run();
        } catch (ProcessTimedOutException) {
            return [
                'status' => 408,
                'body' => [
                    'resultCode' => -1,
                    'output' => ['Process timed out after 60 seconds.'],
                ],
            ];
        }

        $combinedOutput = trim($process->getOutput() . $process->getErrorOutput());

        return [
            'status' => 200,
            'body' => [
                'resultCode' => (int) $process->getExitCode(),
                'output' => $combinedOutput === ''
                    ? []
                    : preg_split('/\r\n|\r|\n/', $combinedOutput),
            ],
        ];
    }

    protected function getShellSecret(): string
    {
        $shellSecret = (string) config('app.shell_secret');
        if (!$shellSecret) {
            throw new AccessDeniedHttpException;
        }

        return $shellSecret;
    }
}
