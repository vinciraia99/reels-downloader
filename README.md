# Instagram Reels Downloader

A PHP library that resolves the download URLs of Instagram reels, posts and carousels.

## Requirements

- PHP 8.0 or later
- The `dom` extension

## Installation

```bash
composer require vinciraia99/instagramreels:dev-main
```

## Usage

```php
<?php

use Instagram\Driver\SnaptikDriver;
use Instagram\VideoDownloader;

require __DIR__ . '/vendor/autoload.php';

$driver = new SnaptikDriver();
$instagram = new VideoDownloader($driver);

// Download URL of a single media (the last one, for carousels). Returns false on failure.
$url = $instagram->get('https://www.instagram.com/reel/<code>/');

// Every media of the post, in order. Returns an empty array on failure.
// [['url' => '...', 'type' => 'video'|'image'], ...]
$items = $instagram->getAll('https://www.instagram.com/p/<code>/');
```

### Error handling

When no media is found, the reason is available in `$lastError`, which is `null` after a successful request:

```php
if ($url === false) {
    echo $driver->lastError; // e.g. "snapinsta: post found but the download link is empty"
}
```

Network errors are reported as exceptions by the underlying Symfony HTTP client.

## Drivers

`SnaptikDriver` uses snapinsta.ai. Custom drivers can be added by implementing `Instagram\Driver\DriverInterface`.

## Limitations

- For some public posts snapinsta.ai returns no download link. Retrying does not usually help.
- Private posts are not supported.
- The library depends on a third-party service, which may change or become unavailable without notice.

## License

This project is licensed under the [PolyForm Noncommercial License 1.0.0](LICENSE). Commercial use is not permitted.

Portions derived from [gingteam/tiktok-downloader](https://github.com/gingteam/tiktok-downloader) remain under the MIT License. See [NOTICE](NOTICE).
