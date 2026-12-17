<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\Notifications;

use Mockery;
use Nip\Database\Query\Insert;
use Nip\Database\Result;
use Nip\MailModule\Models\EmailActivities\EmailActivities;
use Nip\MailModule\Models\EmailActivities\EmailActivity;
use Nip\MailModule\Models\EmailLinks\EmailLink;
use Nip\MailModule\Models\EmailLinks\EmailLinks;
use Nip\MailModule\Models\Emails\Emails;
use Nip\MailModule\Notifications\Notification;
use Nip\MailModule\Notifications\NotificationProcessor;
use Nip\MailModule\Tests\AbstractTest;
use Nip\MailModule\Utility\MailModuleModels;
use ReflectionProperty;
use RuntimeException;

class NotificationProcessorTest extends AbstractTest
{
    private $modelsProperty;
    private $originalModels;

    protected function setUp(): void
    {
        parent::setUp();
        $this->modelsProperty = new ReflectionProperty(MailModuleModels::class, 'models');
        if (PHP_VERSION_ID < 80100) {
            $this->modelsProperty->setAccessible(true);
        }
        $this->originalModels = $this->modelsProperty->getValue();
    }

    protected function tearDown(): void
    {
        $this->modelsProperty->setValue(null, $this->originalModels);
        Mockery::close();
        parent::tearDown();
    }

    public function testRecordsActivitiesAndClickCounts(): void
    {
        $emails = Mockery::mock(Emails::class);
        $emails->shouldReceive('findOne')->with('7')->twice()->andReturn((object) ['id' => 7]);
        $emails->shouldReceive('findOne')->with('8')->once()->andReturn(null);

        $activity = Mockery::mock(EmailActivity::class)->makePartial();
        $activity->shouldReceive('insert')->once()->andReturn(true);
        $activities = Mockery::mock(EmailActivities::class);
        $activities->shouldReceive('getNew')->once()->andReturn($activity);

        $query = Mockery::mock(Insert::class);
        $query->shouldReceive('setCols')->once();
        $query->shouldReceive('data')->once()->with(Mockery::on(function ($values) {
            return $values['id_email'] === '7'
                && $values['hash'] === sha1(serialize(['7', 'a@example.com', 'https://example.com/']))
                && $values['clicks'] === 1;
        }));
        $query->shouldReceive('onDuplicate')->once()->with(['clicks' => ['`clicks`+1', false]]);
        $query->shouldReceive('execute')->once()->andReturn(true);
        $links = Mockery::mock(EmailLinks::class);
        $links->shouldReceive('newQuery')->with('insert')->once()->andReturn($query);
        $link = Mockery::mock(EmailLink::class)->makePartial();
        $link->shouldReceive('getManager')->once()->andReturn($links);
        $links->shouldReceive('getNew')->once()->andReturn($link);

        $this->setModels($emails, $activities, $links);
        $event = new Notification(
            '7', 'a@example.com', 'delivered', '2024-01-02 03:04:05',
            'smtp-1', 'news', ['extra' => 'value']
        );
        $click = clone $event;
        $click->event = 'click';
        $click->url = 'https://example.com/';
        $unknown = clone $event;
        $unknown->emailId = '8';

        self::assertSame(['links' => 1, 'activities' => 1], (new NotificationProcessor())->process([$event, $click, $unknown]));
        self::assertSame('7', $activity->id_email);
        self::assertSame('delivered', $activity->event);
        self::assertSame(['extra' => 'value'], $activity->values);
    }

    public function testFailedActivityInsertIsNotAcknowledged(): void
    {
        $emails = Mockery::mock(Emails::class);
        $emails->shouldReceive('findOne')->once()->andReturn((object) ['id' => 7]);
        $activity = Mockery::mock(EmailActivity::class)->makePartial();
        $activity->shouldReceive('insert')->once()->andReturn(false);
        $activities = Mockery::mock(EmailActivities::class);
        $activities->shouldReceive('getNew')->once()->andReturn($activity);
        $this->setModels($emails, $activities, Mockery::mock(EmailLinks::class));

        $this->expectException(RuntimeException::class);
        (new NotificationProcessor())->process([
            new Notification('7', 'a@example.com', 'delivered', '2024-01-02 03:04:05'),
        ]);
    }

    public function testFailedClickQueryIsNotAcknowledged(): void
    {
        $emails = Mockery::mock(Emails::class);
        $emails->shouldReceive('findOne')->once()->andReturn((object) ['id' => 7]);
        $result = Mockery::mock(Result::class);
        $result->shouldReceive('isValid')->once()->andReturn(false);
        $query = Mockery::mock(Insert::class);
        $query->shouldReceive('setCols', 'data', 'onDuplicate')->once();
        $query->shouldReceive('execute')->once()->andReturn($result);
        $links = Mockery::mock(EmailLinks::class);
        $links->shouldReceive('newQuery')->once()->andReturn($query);
        $link = Mockery::mock(EmailLink::class)->makePartial();
        $link->shouldReceive('getManager')->once()->andReturn($links);
        $links->shouldReceive('getNew')->once()->andReturn($link);
        $this->setModels($emails, Mockery::mock(EmailActivities::class), $links);

        $this->expectException(RuntimeException::class);
        (new NotificationProcessor())->process([
            new Notification('7', 'a@example.com', 'click', '2024-01-02 03:04:05', url: 'https://example.com/'),
        ]);
    }

    public function testNestedActivityDetailsAreDisplayedSafely(): void
    {
        $activity = new EmailActivity();
        $activity->values = ['details' => ['link' => '<script>']];
        self::assertSame(
            '<strong>details</strong> : {&quot;link&quot;:&quot;&lt;script&gt;&quot;}',
            $activity->getExtraInfo()
        );
    }

    public function testLegacySendGridClickHelperUsesGenericNotification(): void
    {
        $link = Mockery::mock(EmailLink::class)->makePartial();
        $query = Mockery::mock(Insert::class);
        $link->shouldReceive('incrementQueryFromNotification')->once()
            ->with(Mockery::on(function ($notification) {
                return $notification instanceof Notification
                    && $notification->emailId === '7'
                    && $notification->event === 'click'
                    && $notification->category === 'news, updates'
                    && $notification->url === 'https://example.com/';
            }))->andReturn($query);

        self::assertSame($query, $link->incrementQueryFromSendGrid([
            'id_email' => 7,
            'email' => 'a@example.com',
            'category' => ['news', 'updates'],
            'url' => 'https://example.com/',
        ]));
    }

    private function setModels($emails, $activities, $links): void
    {
        $this->modelsProperty->setValue(null, [
            MailModuleModels::class . '::emails' => $emails,
            MailModuleModels::class . '::activities' => $activities,
            MailModuleModels::class . '::links' => $links,
        ]);
    }
}
