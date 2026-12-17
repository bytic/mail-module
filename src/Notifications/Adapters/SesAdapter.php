<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications\Adapters;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use InvalidArgumentException;
use Nip\MailModule\Notifications\Notification;

class SesAdapter implements NotificationAdapter
{
    public function parse(string $body): array
    {
        $envelope = json_decode($body, true);
        if (!is_array($envelope) || ($envelope['Type'] ?? null) !== 'Notification'
            || !isset($envelope['Message']) || !is_string($envelope['Message'])) {
            throw new InvalidArgumentException('Expected an SNS notification envelope.');
        }
        $message = json_decode($envelope['Message'], true);
        if (!is_array($message) || empty($message['eventType']) || !is_string($message['eventType'])
            || !isset($message['mail']) || !is_array($message['mail'])) {
            throw new InvalidArgumentException('Invalid SES event.');
        }
        $mail = $message['mail'];
        $id = $mail['tags']['id_email'][0] ?? null;
        if (empty($id)) {
            return [];
        }
        if ((!is_string($id) && !is_int($id)) || !preg_match('/^[1-9][0-9]*$/D', (string) $id)) {
            throw new InvalidArgumentException('Invalid SES email ID.');
        }
        $type = strtolower($message['eventType']);
        $event = ['delivery' => 'delivered', 'complaint' => 'spamreport', 'reject' => 'dropped'][$type] ?? $type;
        $details = $message[lcfirst($message['eventType'])] ?? [];
        if (!is_array($details)) {
            throw new InvalidArgumentException('Invalid SES event details.');
        }
        $timestamp = $details['timestamp'] ?? $mail['timestamp'] ?? null;
        if (!is_string($timestamp) || $timestamp === '') {
            throw new InvalidArgumentException('SES event requires a timestamp.');
        }
        try {
            $timestamp = (new DateTimeImmutable($timestamp))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        } catch (Exception $exception) {
            throw new InvalidArgumentException('Invalid SES timestamp.', 0, $exception);
        }

        $recipients = $details['recipients'] ?? null;
        if ($type === 'bounce' || $type === 'complaint' || $type === 'deliverydelay') {
            $key = ['bounce' => 'bouncedRecipients', 'complaint' => 'complainedRecipients', 'deliverydelay' => 'delayedRecipients'][$type];
            $recipientDetails = $details[$key] ?? [];
            if (!is_array($recipientDetails)) {
                throw new InvalidArgumentException('Invalid SES recipients.');
            }
            $recipients = [];
            foreach ($recipientDetails as $recipient) {
                if (!is_array($recipient) || empty($recipient['emailAddress']) || !is_string($recipient['emailAddress'])) {
                    throw new InvalidArgumentException('Invalid SES recipient.');
                }
                $recipients[] = $recipient['emailAddress'];
            }
        }
        $recipients = $recipients ?? $mail['destination'] ?? [];
        if (!is_array($recipients) || !$recipients || (in_array($type, ['click', 'open'], true) && count($recipients) !== 1)) {
            throw new InvalidArgumentException('SES event has missing or ambiguous recipients.');
        }
        if ($type === 'click' && (empty($details['link']) || !is_string($details['link']))) {
            throw new InvalidArgumentException('SES click requires a URL.');
        }
        $category = $mail['tags']['category'][0] ?? null;
        if ($category !== null && !is_string($category)) {
            throw new InvalidArgumentException('Invalid SES category.');
        }
        foreach (['messageId' => $mail, 'ipAddress' => $details, 'userAgent' => $details] as $field => $data) {
            if (isset($data[$field]) && !is_string($data[$field])) {
                throw new InvalidArgumentException('Invalid SES ' . $field . '.');
            }
        }
        $events = [];
        foreach ($recipients as $recipient) {
            if (!is_string($recipient) || $recipient === '') {
                throw new InvalidArgumentException('Invalid SES recipient.');
            }
            $normalized = new Notification(
                (string) $id,
                $recipient,
                $event,
                $timestamp,
                $mail['messageId'] ?? null,
                $category,
                $message
            );
            if ($type === 'click') {
                $normalized->url = $details['link'];
                $normalized->ip = $details['ipAddress'] ?? null;
                $normalized->userAgent = $details['userAgent'] ?? null;
            }
            $events[] = $normalized;
        }

        return $events;
    }
}
