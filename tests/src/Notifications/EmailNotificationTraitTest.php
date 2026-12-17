<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\Notifications;

use Nip\MailModule\Controllers\Traits\EmailNotificationTrait;
use PHPUnit\Framework\TestCase;

class EmailNotificationTraitTest extends TestCase
{
    private $query;

    protected function setUp(): void
    {
        $this->query = $_GET;
    }

    protected function tearDown(): void
    {
        $_GET = $this->query;
    }

    public function testRejectsUnknownMailerAndInvalidSignature(): void
    {
        $controller = new TestEmailNotificationController();
        $_GET['mailer'] = 'unknown';
        $controller->emailNotification();
        self::assertSame(400, $controller->code);

        $_GET['mailer'] = 'sendgrid';
        $controller->emailNotification();
        self::assertSame(403, $controller->code);
    }

    public function testRejectsMalformedAuthenticatedPayload(): void
    {
        $controller = new TestEmailNotificationController();
        $controller->authenticated = true;
        $_GET['mailer'] = 'ses';
        $controller->emailNotification();
        self::assertSame(400, $controller->code);
    }

    public function testAcknowledgesAuthenticatedUntrackedEvents(): void
    {
        $controller = new TestEmailNotificationController();
        $controller->authenticated = true;
        $controller->body = '[{"event":"processed"}]';
        $_GET['mailer'] = 'SENDGRID';
        $controller->emailNotification();
        self::assertSame(200, $controller->code);
        self::assertSame('OK-[0][0]', $controller->message);
    }

    public function testRejectsArrayMailer(): void
    {
        $controller = new TestEmailNotificationController();
        $_GET['mailer'] = ['sendgrid'];
        $controller->emailNotification();
        self::assertSame(400, $controller->code);
    }
}

class TestEmailNotificationController
{
    use EmailNotificationTrait;

    public $authenticated = false;
    public $code;
    public $message;
    public $body = '{}';

    protected function authenticateEmailNotification(string $mailer, string $body): bool
    {
        return $this->authenticated;
    }

    protected function emailNotificationBody()
    {
        return $this->body;
    }

    protected function sendCode($code, $message)
    {
        $this->code = $code;
        $this->message = $message;
    }
}
