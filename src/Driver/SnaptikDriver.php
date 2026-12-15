<?php

namespace Instagram\Driver;

use Instagram\Concern\Crawlable;
use Instagram\Util\Token;

/**
 * @implements DriverInterface<string|false>
 */
class SnaptikDriver implements DriverInterface
{
    use Crawlable;

    public const CDN_URL = 'https://d.rapidcdn.app/v2';

    /** Why the last request failed (null if it succeeded). */
    public ?string $lastError = null;

    /**
     * Download URL of a single media (the last one, for albums).
     */
    public function handle(string $url)
    {
        $content = $this->fetch($url);
        if ($content === null) {
            return false;
        }

        $token = Token::extract($content);
        if (!$token) {
            $this->lastError = 'snapinsta: ' . Token::failureReason($content);

            return false;
        }
        // extractDownloadUrl() already returns a full URL
        if (str_starts_with($token, 'http')) {
            return $token;
        }

        return $this->downloadUrl($token);
    }

    /**
     * All the media of a post (album/carousel), in order.
     *
     * @return array<int, array{url: string, type: string}>
     */
    public function handleAll(string $url): array
    {
        $content = $this->fetch($url);
        if ($content === null) {
            return [];
        }

        $items = [];
        foreach (Token::extractAll($content) as $token) {
            $items[] = ['url' => $this->downloadUrl($token), 'type' => Token::mediaType($token)];
        }

        if (!$items) {
            $this->lastError = 'snapinsta: ' . Token::failureReason($content);
        }

        return $items;
    }

    private function downloadUrl(string $token): string
    {
        return sprintf('%s/?token=%s&dl=1', self::CDN_URL, $token);
    }

    private function fetch(string $url): ?string
    {
        $this->lastError = null;
        $browser = $this->getBrowser();

        $crawler = $browser
            ->request('GET', 'https://snapinsta.ai')
            ->filter('form')
            ->first();

        if (!$crawler->count()) {
            $this->lastError = 'snapinsta: form not found (HTTP ' . $browser->getResponse()->getStatusCode() . ')';

            return null;
        }

        /** @var \DOMElement */
        $el = $crawler->getNode(0);
        $el->setAttribute('action', '/action2.php');
        $el->setAttribute('method', 'POST');

        $form = $crawler->form()->setValues(['url' => $url]);

        $browser->submit($form);

        /** @var \Symfony\Component\BrowserKit\Response */
        $response = $browser->getResponse();

        return $response->getContent();
    }
}
