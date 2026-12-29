<?php

declare(strict_types=1);

namespace Touch\Console\Config;

/**
 * Hides the secrets of a config before it is printed. When in doubt it hides: a value hidden by mistake is only a
 * nuisance, a secret on a screen or in a log is not.
 *
 * @internal
 */
final class SecretHider
{
    private const string HIDDEN = '********';

    /** A key with one of these in its name holds a secret, and so does everything under it. */
    private const string SECRET_NAME = '/pass(word|wd)|secret|token|key|credential|dsn/i';

    /**
     * The password of a URL such as redis://user:password@host. It goes up to the last "@" before a space, because a
     * password may have "/" or "@" in it: a URL with a port and an "@" further on is hidden more than needed.
     */
    private const string URL_PASSWORD = '~(://[^\s:/@]*:)[^\s]*@~';

    /** @param string $name the key of the value, or the whole dot path to it */
    public static function hide(mixed $value, string $name = ''): mixed
    {
        if (preg_match(self::SECRET_NAME, $name) === 1) {
            return self::HIDDEN;
        }
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = self::hide($item, (string) $key);
            }
            return $value;
        }
        if (is_string($value)) {
            return preg_replace(self::URL_PASSWORD, '$1' . self::HIDDEN . '@', $value);
        }
        return $value;
    }
}
