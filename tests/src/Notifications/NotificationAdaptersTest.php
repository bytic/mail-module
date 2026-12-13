<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\Notifications;

use InvalidArgumentException;
use Nip\MailModule\Notifications\Adapters\SendGridAdapter;
use Nip\MailModule\Notifications\Adapters\SesAdapter;
use PHPUnit\Framework\TestCase;

class NotificationAdaptersTest extends TestCase
{
    public function testSendGridBatchAndClick(): void
    {
        $events = (new SendGridAdapter())->parse(json_encode([
            ['id_email' => '7', 'email' => 'a@example.com', 'event' => 'delivered', 'timestamp' => 1700000000, 'category' => ['news']],
            ['id_email' => '7', 'email' => 'a@example.com', 'event' => 'click', 'timestamp' => 1700000001, 'url' => 'https://example.com/', 'smtp-id' => 'smtp-1'],
            ['event' => 'processed'],
        ]));

        self::assertCount(2, $events);
        self::assertSame('2023-11-14 22:13:20', $events[0]['timestamp']);
        self::assertSame('news', $events[0]['category']);
        self::assertSame('click', $events[1]['event']);
        self::assertSame('https://example.com/', $events[1]['url']);
        self::assertSame('smtp-1', $events[1]['smtp_id']);
    }

    public function testSesDeliveryExpandsRecipients(): void
    {
        $message = $this->sesMessage('Delivery', [
            'timestamp' => '2024-01-02T03:04:05.000Z',
            'recipients' => ['a@example.com', 'b@example.com'],
        ]);
        $events = (new SesAdapter())->parse($this->envelope($message));

        self::assertCount(2, $events);
        self::assertSame('delivered', $events[0]['event']);
        self::assertSame('2024-01-02 03:04:05', $events[0]['timestamp']);
        self::assertSame('7', $events[0]['id_email']);
        self::assertSame('b@example.com', $events[1]['email']);
    }

    public function testSesBounceUsesAffectedRecipients(): void
    {
        $message = $this->sesMessage('Bounce', [
            'timestamp' => '2024-01-02T04:04:05+01:00',
            'bouncedRecipients' => [['emailAddress' => 'b@example.com']],
        ]);
        $events = (new SesAdapter())->parse($this->envelope($message));

        self::assertCount(1, $events);
        self::assertSame('b@example.com', $events[0]['email']);
        self::assertSame('2024-01-02 03:04:05', $events[0]['timestamp']);
    }

    public function testSesClick(): void
    {
        $message = $this->sesMessage('Click', [
            'timestamp' => '2024-01-02T03:04:05Z',
            'link' => 'https://example.com/',
            'ipAddress' => '127.0.0.1',
            'userAgent' => 'client',
        ]);
        $events = (new SesAdapter())->parse($this->envelope($message));

        self::assertSame('click', $events[0]['event']);
        self::assertSame('https://example.com/', $events[0]['url']);
        self::assertSame('client', $events[0]['useragent']);
    }

    public function testSesRejectsAmbiguousClickRecipients(): void
    {
        $message = $this->sesMessage('Click', ['link' => 'https://example.com/']);
        $message['mail']['destination'][] = 'b@example.com';
        $this->expectException(InvalidArgumentException::class);
        (new SesAdapter())->parse($this->envelope($message));
    }

    public function testSesSkipsUntaggedMessages(): void
    {
        $message = $this->sesMessage('Delivery', []);
        unset($message['mail']['tags']);
        self::assertSame([], (new SesAdapter())->parse($this->envelope($message)));
    }

    public function testRejectsMalformedRequests(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SendGridAdapter())->parse('{"event":"click"}');
    }

    public function testRejectsSnsSubscriptionConfirmation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SesAdapter())->parse('{"Type":"SubscriptionConfirmation","Message":"{}"}');
    }

    private function sesMessage(string $type, array $details): array
    {
        return [
            'eventType' => $type,
            'mail' => [
                'messageId' => 'ses-1',
                'timestamp' => '2024-01-02T03:04:05Z',
                'destination' => ['a@example.com'],
                'tags' => ['id_email' => ['7'], 'category' => ['news']],
            ],
            lcfirst($type) => $details,
        ];
    }

    private function envelope(array $message): string
    {
        return json_encode(['Type' => 'Notification', 'Message' => json_encode($message)]);
    }
}
