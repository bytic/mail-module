<?php

declare(strict_types=1);

namespace Nip\MailModule\Models\EmailActivities;

use Nip\MailModule\Notifications\Notification;
use Nip\Records\Traits\AbstractTrait\RecordTrait as AbstractRecordTrait;

/**
 * Trait ActivityTrait.
 *
 * @property string $values
 */
trait EmailActivityTrait
{
    use AbstractRecordTrait;

    /**
     * @param bool|array $data
     */
    public function writeDBData($data = [])
    {
        $this->values = (isset($data['values'])) ? unserialize($data['values']) : [];

        return parent::writeDBData($data);
    }

    public function initFromSendGrid($notification)
    {
        foreach (['smtp-id', 'category', 'email', 'event', 'timestamp'] as $type) {
            $varName = 'smtp-id' == $type ? 'smtp_id' : $type;
            $this->{$varName} = $notification[$type] ?? '';
            unset($notification[$type]);
        }

        $extraValues = [];
        foreach ($notification as $type => $value) {
            $extraValues[$type] = $value;
        }
        $this->values = $extraValues;
    }

    public function initFromNotification(Notification $notification): void
    {
        $this->id_email = $notification->emailId;
        $this->smtp_id = $notification->smtpId;
        $this->category = $notification->category;
        $this->email = $notification->email;
        $this->event = $notification->event;
        $this->timestamp = $notification->timestamp;
        $this->values = $notification->values;
    }

    /**
     * @return string
     */
    public function getExtraInfo()
    {
        $return = [];
        foreach ($this->values as $type => $value) {
            if (is_array($value) || is_object($value)) {
                $value = json_encode($value, JSON_UNESCAPED_SLASHES);
            }
            $return[] = '<strong>' . htmlspecialchars((string) $type, ENT_QUOTES, 'UTF-8')
                . '</strong> : ' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        }

        return implode('<br />', $return);
    }

    /**
     * @return bool|\Nip\Database\Result
     */
    public function insert()
    {
        $values = $this->values;
        $this->values = serialize($this->values);

        try {
            return parent::insert();
        } finally {
            $this->values = $values;
        }
    }

    /**
     * @return bool|\Nip\Database\Result
     */
    public function update()
    {
        $values = $this->values;
        $this->values = serialize($this->values);
        $return = parent::update();
        $this->values = $values;

        return $return;
    }
}
