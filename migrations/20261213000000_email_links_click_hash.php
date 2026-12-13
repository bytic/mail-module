<?php

declare(strict_types=1);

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
        if (!$table->hasIndexByName('email_links_hash_unique')) {
            $table->addIndex(['hash'], ['unique' => true, 'name' => 'email_links_hash_unique']);
        }
        $table->changeColumn('clicks', 'integer');
        $table->update();
    }
}
