<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications;

final class Notification
{
    /**
     * @param string $timestamp UTC timestamp in Y-m-d H:i:s format.
     * @param array<string, mixed> $values Provider-specific metadata.
     */
    public function __construct(
        public string $emailId,
        public string $email,
        public string $event,
        public string $timestamp,
        public ?string $smtpId = null,
        public ?string $category = null,
        public array $values = [],
        public ?string $url = null,
        public ?string $ip = null,
        public ?string $userAgent = null
    ) {
    }
}
