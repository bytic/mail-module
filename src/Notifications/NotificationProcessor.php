<?php

declare(strict_types=1);

namespace Nip\MailModule\Notifications;

use Nip\Database\Result;
use Nip\MailModule\Utility\MailModuleModels;
use RuntimeException;

class NotificationProcessor
{
    /**
     * @return array{links: int, activities: int}
     */
    public function process(array $events): array
    {
        $counts = ['links' => 0, 'activities' => 0];
        foreach ($events as $event) {
            $email = MailModuleModels::emails()->findOne($event['id_email']);
            if (!$email) {
                continue;
            }
            if ($event['event'] === 'click') {
                $query = MailModuleModels::links()->getNew()->incrementQueryFromNotification($event);
                $result = $query->execute();
                if ($result === false || ($result instanceof Result && !$result->isValid())) {
                    throw new RuntimeException('Unable to save email click.');
                }
                ++$counts['links'];
                continue;
            }
            $activity = MailModuleModels::activities()->getNew();
            $activity->id_email = $email->id;
            foreach (['smtp_id', 'category', 'email', 'event', 'timestamp', 'values'] as $field) {
                $activity->{$field} = $event[$field];
            }
            if ($activity->insert() === false) {
                throw new RuntimeException('Unable to save email activity.');
            }
            ++$counts['activities'];
        }

        return $counts;
    }
}
