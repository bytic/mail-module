<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications\Adapters;

use Nip\MailModule\Notifications\Notification;

interface NotificationAdapter
{
    /**
     * Parse the raw request body into provider-independent notifications.
     *
     * @return list<Notification>
     */
    public function parse(string $body): array;
}
