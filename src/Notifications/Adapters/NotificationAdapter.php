<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications\Adapters;

interface NotificationAdapter
{
    /**
     * Return normalized events with id_email, email, event, timestamp, smtp_id,
     * category, values and, for clicks, url, ip and useragent.
     *
     * @return array<array<string, mixed>>
     */
    public function parse(string $body): array;
}
