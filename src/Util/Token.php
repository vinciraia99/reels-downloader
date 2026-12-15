<?php

namespace Instagram\Util;

use Exception;

final class Token
{
    private const PARAM_REGEX = '/\("([a-zA-Z]+)",[0-9]+,"([a-zA-Z]+)",([0-9]+),([0-9]+),[0-9]+\)/';
    const URL_TOKEN_REGEX = '/https:\/\/d\.rapidcdn\.app\/v2\?token=[^&\'" <>\s\\\\]+/';
    const TOKEN_REGEX = '/token=([^&]+)/';

    /**
     * Token of the last media found in the response (single download).
     *
     * @return string|false
     */
    public static function extract(string $string)
    {
        $decoded = self::decode($string);
        if ($decoded === null) {
            $result = self::extractDownloadUrl($string);

            return $result != null ? $result : false;
        }

        $tokens = self::extractAll($decoded);

        return empty($tokens) ? false : $tokens[count($tokens) - 1];
    }

    /**
     * All the download tokens found in the response, in order (one per album item).
     *
     * @return string[]
     */
    public static function extractAll(string $string): array
    {
        $decoded = self::decode($string) ?? $string;

        preg_match_all(self::URL_TOKEN_REGEX, $decoded, $urlMatches);

        $tokens = [];
        foreach ($urlMatches[0] as $url) {
            if (preg_match(self::TOKEN_REGEX, $url, $tokenMatches) && !in_array($tokenMatches[1], $tokens, true)) {
                $tokens[] = $tokenMatches[1];
            }
        }

        return $tokens;
    }

    /**
     * Why a response contains no download token.
     */
    public static function failureReason(string $string): string
    {
        $decoded = self::decode($string) ?? $string;
        if (preg_match('/getElementById\("alert"\)\.innerHTML\s*=\s*"([^"]*)"/', $decoded, $matches)) {
            return $matches[1];
        }
        if (strpos($decoded, 'download-items') !== false) {
            return 'post found but the download link is empty';
        }

        return 'unexpected response: ' . substr(preg_replace('/\s+/', ' ', strip_tags($decoded)), 0, 150);
    }

    /**
     * Media type of a token ("video" or "image"), read from the filename inside the JWT payload.
     */
    public static function mediaType(string $token): string
    {
        $parts = explode('.', $token);
        if (count($parts) >= 2) {
            $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
            $name = strtolower($payload['filename'] ?? $payload['url'] ?? '');
            $name = strtok($name, '?');
            if (preg_match('/\.(jpe?g|png|webp|heic)$/', $name)) {
                return 'image';
            }
        }

        return 'video';
    }

    /**
     * Decodes the packed javascript returned by snapinsta. Returns null if the string is not packed.
     */
    private static function decode(string $string): ?string
    {
        if (!preg_match(self::PARAM_REGEX, $string, $matches)) {
            return null;
        }
        array_shift($matches);

        /* @var array{0:string,1:string,2:int,3:int} $matches */
        [$h, $n, $t, $e] = $matches;

        $r = '';
        for ($i = 0, $len = strlen($h); $i < $len; ++$i) {
            $s = '';
            while ($h[$i] !== $n[$e]) {
                $s .= $h[$i];
                ++$i;
            }
            for ($j = 0; $j < strlen($n); ++$j) {
                $s = str_replace($n[$j], (string) $j, $s);
            }
            $r .= chr((int) ((int) base_convert($s, $e, 10) - $t));
        }

        return $r;
    }

    private static function extractDownloadUrl($text)
    {
        $data = json_decode($text, true);
        try {
            if ($data && isset($data["data"][0]["downloadUrl"])) {
                return str_replace('\/', '/', $data["data"][0]["downloadUrl"]);
            }

            return null;
        } catch (Exception $e) {
            return null;
        }
    }
}
