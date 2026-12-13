<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\EmailLinks;

use Nip\MailModule\Utility\EmailLinkHash;
use PHPUnit\Framework\TestCase;

class EmailLinkHashTest extends TestCase
{
    public function testIdentityBoundariesCannotCollide(): void
    {
        self::assertNotSame(
            EmailLinkHash::generate('7', '1a@example.com', 'https://example.com/'),
            EmailLinkHash::generate('71', 'a@example.com', 'https://example.com/')
        );
        self::assertNotSame(
            EmailLinkHash::generate('7', 'a@example.com', 'https://example.com/'),
            EmailLinkHash::generate('7', 'a@example.comhttps', '://example.com/')
        );
    }

    public function testIntegerAndStringIdsProduceTheSameHash(): void
    {
        self::assertSame(
            EmailLinkHash::generate(7, 'a@example.com', 'https://example.com/'),
            EmailLinkHash::generate('7', 'a@example.com', 'https://example.com/')
        );
    }
}
