<?php

declare(strict_types=1);

namespace Nip\MailModule\Utility;

final class EmailLinkHash
{
    public static function generate($idEmail, ?string $email, ?string $url): string
    {
        return sha1(serialize([(string) $idEmail, (string) $email, (string) $url]));
    }
}
