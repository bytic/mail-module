<?php

declare(strict_types=1);

use Nip\MailModule\Utility\EmailLinkHash;
use Nip\MailModule\Utility\MailModuleModels;
use Phinx\Migration\AbstractMigration;

final class EmailLinksClickHash extends AbstractMigration
{
    public function change(): void
    {
        $table = $this->table(MailModuleModels::linksTable());
        if (!$table->hasColumn('hash')) {
            $table->addColumn('hash', 'string', ['limit' => 40, 'null' => true]);
        }
        if ($table->hasIndexByName('email_links_hash_unique')) {
            $table->removeIndexByName('email_links_hash_unique');
        }
        $table->changeColumn('clicks', 'integer');
        $table->update();

        $tableName = $this->getAdapter()->quoteTableName(MailModuleModels::linksTable());
        $rows = $this->fetchAll('SELECT id, id_email, email, url FROM ' . $tableName . ' WHERE hash IS NOT NULL');
        foreach ($rows as $row) {
            $this->execute('UPDATE ' . $tableName . ' SET hash = ? WHERE id = ?', [
                EmailLinkHash::generate($row['id_email'], $row['email'], $row['url']),
                $row['id'],
            ]);
        }

        $table->addIndex(['hash'], ['unique' => true, 'name' => 'email_links_hash_unique']);
        $table->update();
    }
}
