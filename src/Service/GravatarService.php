<?php

namespace App\Service;

/**
 * Builds Gravatar URLs (https://docs.gravatar.com/api/avatars/images/).
 *
 * Replaces ornicar/gravatar-bundle: same URLs, same defaults.
 */
class GravatarService
{
    /** @var int */
    private $size;

    /** @var string */
    private $rating;

    /** @var null|string */
    private $default;

    public function __construct(int $size = 80, string $rating = 'g', ?string $default = null)
    {
        $this->size = $size;
        $this->rating = $rating;
        $this->default = $default;
    }

    /**
     * @param null|int    $size    pixels (default: the configured size)
     * @param null|string $rating  g, pg, r or x (default: the configured rating)
     * @param null|string $default image used when the email has no gravatar (default: the configured one)
     */
    public function getUrl(?string $email, ?int $size = null, ?string $rating = null, ?string $default = null): string
    {
        $hash = md5(strtolower(trim((string) $email)));

        $query = array_filter([
            's' => $size ?: $this->size,
            'r' => $rating ?: $this->rating,
            'd' => $default ?: $this->default,
        ]);

        return 'https://secure.gravatar.com/avatar/' . $hash . '?' . http_build_query($query);
    }
}
