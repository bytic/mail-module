<?php

declare(strict_types=1);

namespace Nip\MailModule\Models\EmailActivities;

use Nip\Database\Query\AbstractQuery;
use Nip\Database\Result;
use Nip\MailModule\Utility\MailModuleModels;
use Nip\MailModule\Utility\PackageConfig;
use Nip\Records\AbstractModels\Record;
use Nip\Records\Traits\AbstractTrait\RecordsTrait;
use RuntimeException;

/**
 * Trait ActivitiesTrait.
 */
trait EmailActivitiesTrait
{
    use RecordsTrait;

    protected function performInsert(AbstractQuery $query, Record $record)
    {
        $result = $query->execute();
        if ($result === false || ($result instanceof Result && !$result->isValid())) {
            throw new RuntimeException('Unable to save email activity.');
        }

        if ($this->getPrimaryKey() == 'id') {
            $record->id = $this->getDB()->lastInsertID();
        }
        $record->syncOriginal();

        return $result;
    }

    protected function initRelations()
    {
        $this->belongsTo('Email');
    }

    protected function generateTable(): string
    {
        return PackageConfig::tableName(MailModuleModels::ACTIVITIES, EmailActivities::TABLE);
    }
}
