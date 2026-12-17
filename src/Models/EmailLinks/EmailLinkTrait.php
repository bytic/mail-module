<?php

declare(strict_types=1);

namespace Nip\MailModule\Models\EmailLinks;

use Nip\Database\Query\Insert;
use Nip\MailModule\Notifications\Notification;
use Nip\MailModule\Utility\EmailLinkHash;
use Nip\Records\Traits\AbstractTrait\RecordTrait as AbstractRecordTrait;

/**
 * Trait LinkTrait.
 */
trait EmailLinkTrait
{
    use AbstractRecordTrait;

    /**
     * @return Insert
     */
    public function incrementQueryFromSendGrid($notification)
    {
        return $this->incrementQueryFromNotification(new Notification(
            (string) $notification['id_email'],
            $notification['email'],
            'click',
            isset($notification['timestamp']) ? gmdate('Y-m-d H:i:s', (int) $notification['timestamp']) : '',
            $notification['smtp-id'] ?? null,
            is_array($notification['category'] ?? null) ? implode(', ', $notification['category']) : ($notification['category'] ?? null),
            $notification,
            $notification['url'],
            $notification['ip'] ?? null,
            $notification['useragent'] ?? null
        ));
    }

    public function incrementQueryFromNotification(Notification $notification)
    {
        $cols = ['hash', 'id_email', 'email', 'smtp-id', 'category', 'url', 'ip', 'useragent', 'clicks'];
        /** @var Insert $query */
        $query = $this->getManager()->newQuery('insert');
        $query->setCols($cols);

        $values = [
            'hash' => EmailLinkHash::generate($notification->emailId, $notification->email, $notification->url),
            'id_email' => $notification->emailId,
            'email' => $notification->email,
            'smtp-id' => $notification->smtpId,
            'category' => $notification->category,
            'url' => $notification->url,
            'ip' => $notification->ip,
            'useragent' => $notification->userAgent,
            'clicks' => 1,
        ];
        $query->data($values);
        $onDuplicate = ['clicks' => ['`clicks`+1', false]];
        $query->onDuplicate($onDuplicate);

        return $query;
    }
}
