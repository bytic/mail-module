<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\Notifications;

use Nip\MailModule\Tests\AbstractTest;
use Nip\MailModule\Utility\MailModuleModels;
use PDO;
use Phinx\Db\Adapter\SQLiteAdapter;

class EmailLinksMigrationTest extends AbstractTest
{
    public function testAddsUniqueClickHashAndPreservesExistingRows(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('PDO SQLite is required for the migration test.');
        }

        require_once dirname(__DIR__, 3) . '/migrations/20261213000000_email_links_click_hash.php';

        $adapter = new SQLiteAdapter(['memory' => true]);
        $adapter->connect();
        $table = MailModuleModels::linksTable();
        $adapter->execute('CREATE TABLE "' . $table . '" (id INTEGER PRIMARY KEY, clicks INTEGER NOT NULL)');
        $adapter->execute('INSERT INTO "' . $table . '" (id, clicks) VALUES (1, 5)');

        $migration = new \EmailLinksClickHash('test', 20261213000000);
        $migration->setAdapter($adapter);
        $migration->change();
        $migration->change();

        self::assertTrue($adapter->hasColumn($table, 'hash'));
        self::assertTrue($adapter->hasIndexByName($table, 'email_links_hash_unique'));
        $row = $adapter->fetchRow('SELECT clicks, hash FROM "' . $table . '" WHERE id = 1');
        self::assertSame(5, (int) $row['clicks']);
        self::assertNull($row['hash']);

        $adapter->execute('INSERT INTO "' . $table . '" (id, clicks, hash) VALUES (2, 500, \'click-hash\')');
        $row = $adapter->fetchRow('SELECT clicks FROM "' . $table . '" WHERE id = 2');
        self::assertSame(500, (int) $row['clicks']);
    }
}
