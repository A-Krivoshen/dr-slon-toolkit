<?php

declare(strict_types=1);

namespace DrSlon\Toolkit\Core;

final class Distribution
{
    public static function is_wordpress_org(): bool
    {
        return defined('DSTK_DISTRIBUTION') && DSTK_DISTRIBUTION === 'wordpress.org';
    }
}
