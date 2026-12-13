<?php

declare(strict_types=1);

namespace Nip\MailModule\Models\EmailLinks;

use Nip\Database\Query\Insert;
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
        return $this->incrementQueryFromNotification([
            'id_email' => $notification['id_email'],
            'email' => $notification['email'],
            'smtp_id' => $notification['smtp-id'] ?? null,
            'category' => $notification['category'] ?? null,
            'url' => $notification['url'],
            'ip' => $notification['ip'] ?? null,
            'useragent' => $notification['useragent'] ?? null,
        ]);
    }

    public function incrementQueryFromNotification(array $notification)
    {
        $cols = ['hash', 'id_email', 'email', 'smtp-id', 'category', 'url', 'ip', 'useragent', 'clicks'];
        /** @var Insert $query */
        $query = $this->getManager()->newQuery('insert');
        $query->setCols($cols);

        $notification['hash'] = EmailLinkHash::generate(
            $notification['id_email'],
            $notification['email'],
            $notification['url']
        );
        $values = [
            'hash' => $notification['hash'],
            'id_email' => $notification['id_email'],
            'email' => $notification['email'],
            'smtp-id' => $notification['smtp_id'] ?? null,
            'category' => $notification['category'] ?? null,
            'url' => $notification['url'],
            'ip' => $notification['ip'] ?? null,
            'useragent' => $notification['useragent'] ?? null,
            'clicks' => 1,
        ];
        $query->data($values);
        $onDuplicate = ['clicks' => ['`clicks`+1', false]];
        $query->onDuplicate($onDuplicate);

        return $query;
    }
}
