<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications\Adapters;

use InvalidArgumentException;
use Nip\MailModule\Notifications\Notification;

class SendGridAdapter implements NotificationAdapter
{
    public function parse(string $body): array
    {
        $notifications = json_decode($body, true);
        if (!is_array($notifications) || !$notifications || array_keys($notifications) !== range(0, count($notifications) - 1)) {
            throw new InvalidArgumentException('Expected a non-empty SendGrid event array.');
        }

        $events = [];
        foreach ($notifications as $notification) {
            if (!is_array($notification) || !isset($notification['event']) || !is_string($notification['event'])) {
                throw new InvalidArgumentException('Invalid SendGrid event.');
            }
            if (empty($notification['id_email'])) {
                continue;
            }
            if ((!is_string($notification['id_email']) && !is_int($notification['id_email']))
                || !preg_match('/^[1-9][0-9]*$/D', (string) $notification['id_email'])) {
                throw new InvalidArgumentException('Invalid SendGrid email ID.');
            }
            if (empty($notification['email']) || !is_string($notification['email'])
                || !isset($notification['timestamp']) || !is_numeric($notification['timestamp'])) {
                throw new InvalidArgumentException('SendGrid event requires an email and timestamp.');
            }
            $category = $notification['category'] ?? null;
            if (is_array($category)) {
                foreach ($category as $value) {
                    if (!is_string($value)) {
                        throw new InvalidArgumentException('Invalid SendGrid category.');
                    }
                }
                $category = implode(', ', $category);
            } elseif ($category !== null && !is_string($category)) {
                throw new InvalidArgumentException('Invalid SendGrid category.');
            }
            if ($category !== null) {
                preg_match('/^.{0,255}/us', $category, $summary);
                $category = $summary[0];
            }
            foreach (['smtp-id', 'ip', 'useragent'] as $field) {
                if (isset($notification[$field]) && !is_string($notification[$field])) {
                    throw new InvalidArgumentException('Invalid SendGrid ' . $field . '.');
                }
            }
            $event = new Notification(
                (string) $notification['id_email'],
                $notification['email'],
                $notification['event'],
                gmdate('Y-m-d H:i:s', (int) $notification['timestamp']),
                $notification['smtp-id'] ?? null,
                $category,
                $notification
            );
            if ($event->event === 'click') {
                if (empty($notification['url']) || !is_string($notification['url'])) {
                    throw new InvalidArgumentException('SendGrid click requires a URL.');
                }
                $event->url = $notification['url'];
                $event->ip = $notification['ip'] ?? null;
                $event->userAgent = $notification['useragent'] ?? null;
            }
            $events[] = $event;
        }

        return $events;
    }
}
