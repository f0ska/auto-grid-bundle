<?php
/*
 * This file is part of the F0ska/AutoGrid package.
 *
 * (c) Victor Shvets
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace F0ska\AutoGridBundle\Request;

/**
 * Text form of a grid request for the mode with a single URL parameter.
 *
 * @internal
 */
final class PayloadEncoder
{
    private const array BASE64_REPLACE = ['+' => '$', '/' => '!', '=' => ''];

    /**
     * @param array<string, mixed> $parameters
     */
    public function encode(string $gridId, string $action, array $parameters): string
    {
        return strtr(
            base64_encode(json_encode([$gridId, $action, $parameters], JSON_THROW_ON_ERROR)),
            self::BASE64_REPLACE
        );
    }

    /**
     * @return mixed The encoded value, null if the text is malformed.
     */
    public function decode(string $payload): mixed
    {
        return json_decode((string) base64_decode(strtr($payload, ['$' => '+', '!' => '/'])), true);
    }
}
