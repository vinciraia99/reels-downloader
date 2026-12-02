<?php

namespace Instagram;

use Instagram\Driver\DriverInterface;

/**
 * @template T
 */
class VideoDownloader
{
    /**
     * @var DriverInterface<T>
     */
    private DriverInterface $driver;

    /**
     * @param DriverInterface<T> $driver
     */
    public function __construct(DriverInterface $driver)
    {
        $this->driver = $driver;
    }

    /**
     * @param DriverInterface<T> $driver
     *
     * @return VideoDownloader<T>
     */
    public function setDriver(DriverInterface $driver): self
    {
        $this->driver = $driver;

        return $this;
    }

    /**
     * @return T
     */
    public function get(string $url)
    {
        return $this->driver->handle($url);
    }

    /**
     * All the media of a post (albums/carousels), in order.
     *
     * @return array<int, array{url: string, type: string}>
     */
    public function getAll(string $url): array
    {
        if (method_exists($this->driver, 'handleAll')) {
            return $this->driver->handleAll($url);
        }

        $single = $this->driver->handle($url);

        return $single ? [['url' => $single, 'type' => 'video']] : [];
    }
}
