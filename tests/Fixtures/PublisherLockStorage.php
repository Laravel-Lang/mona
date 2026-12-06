<?php

declare(strict_types=1);

namespace Tests\Fixtures;

class PublisherLockStorage
{
    public $context;

    public static ?string $failure = null;

    private bool $isPublicationLock;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        $this->isPublicationLock = str_ends_with($path, '/.mona-publisher.lock');

        return ! $this->isPublicationLock || self::$failure !== 'open';
    }

    public function stream_lock(int $operation): bool
    {
        return $operation !== LOCK_EX || ! $this->isPublicationLock || self::$failure !== 'lock';
    }

    public function stream_stat(): array|false
    {
        $stat = stat(__FILE__);

        if ($stat !== false && $this->isPublicationLock && self::$failure === 'replacement') {
            $stat['ino']++;
            $stat[1] = $stat['ino'];
        }

        return $stat;
    }

    public function url_stat(string $path, int $flags): array|false
    {
        return stat(str_ends_with($path, '.lock') ? __FILE__ : __DIR__);
    }
}
