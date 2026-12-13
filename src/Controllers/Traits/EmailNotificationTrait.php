<?php

declare(strict_types=1);

namespace Nip\MailModule\Controllers\Traits;

use InvalidArgumentException;
use Nip\MailModule\Notifications\Adapters\NotificationAdapter;
use Nip\MailModule\Notifications\Adapters\SendGridAdapter;
use Nip\MailModule\Notifications\Adapters\SesAdapter;
use Nip\MailModule\Notifications\NotificationProcessor;

trait EmailNotificationTrait
{
    /**
     * Verify the provider's signature and, for SNS, the expected topic.
     */
    abstract protected function authenticateEmailNotification(string $mailer, string $body): bool;

    public function emailNotification()
    {
        $mailer = $_GET['mailer'] ?? '';
        if (!is_string($mailer)) {
            $this->sendCode(400, 'Invalid mailer');
            return;
        }
        $mailer = strtolower($mailer);
        $adapter = $this->emailNotificationAdapter($mailer);
        if ($adapter === null) {
            $this->sendCode(400, 'Unknown mailer');
            return;
        }
        $body = $this->emailNotificationBody();
        if ($body === false) {
            throw new \RuntimeException('Unable to read email notification.');
        }
        if (!$this->authenticateEmailNotification($mailer, $body)) {
            $this->sendCode(403, 'Invalid notification signature');
            return;
        }
        try {
            $events = $adapter->parse($body);
        } catch (InvalidArgumentException $exception) {
            $this->sendCode(400, 'Invalid notification');
            return;
        }
        $counts = (new NotificationProcessor())->process($events);
        $this->sendCode(200, 'OK-[' . $counts['links'] . '][' . $counts['activities'] . ']');
    }

    protected function emailNotificationBody()
    {
        return file_get_contents('php://input');
    }

    protected function emailNotificationAdapter(string $mailer): ?NotificationAdapter
    {
        switch ($mailer) {
            case 'sendgrid':
                return new SendGridAdapter();
            case 'ses':
                return new SesAdapter();
            default:
                return null;
        }
    }
}
