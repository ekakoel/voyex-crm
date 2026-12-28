<?php

namespace App\Support;

use ErrorException;
use Illuminate\Cache\FileStore;

class ResilientFileStore extends FileStore
{
    private const MAX_WRITE_ATTEMPTS = 3;

    private const RETRY_DELAY_MICROSECONDS = 25000;

    public function put($key, $value, $seconds)
    {
        $attempt = 0;

        while (true) {
            try {
                return parent::put($key, $value, $seconds);
            } catch (ErrorException $exception) {
                if (! $this->isTransientWriteFailure($exception)) {
                    throw $exception;
                }

                $attempt++;

                if ($attempt >= self::MAX_WRITE_ATTEMPTS) {
                    report($exception);

                    return false;
                }

                usleep(self::RETRY_DELAY_MICROSECONDS * $attempt);
            }
        }
    }

    private function isTransientWriteFailure(ErrorException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        foreach ([
            'permission denied',
            'access is denied',
            'resource temporarily unavailable',
            'being used by another process',
            'sharing violation',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }
}
