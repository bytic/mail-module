<?php

declare(strict_types=1);

namespace Nip\MailModule\Tests\Notifications;

use Nip\MailModule\Tests\AbstractTest;
use Nip\MailModule\Utility\EmailLinkHash;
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
        $adapter->execute('CREATE TABLE "' . $table . '" (
            id INTEGER PRIMARY KEY, id_email INTEGER, email TEXT, url TEXT, clicks INTEGER NOT NULL
        )');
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

    public function testRehashesExistingClicksBeforeAddingUniqueIndex(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('PDO SQLite is required for the migration test.');
        }

        require_once dirname(__DIR__, 3) . '/migrations/20261213000000_email_links_click_hash.php';

        $adapter = new SQLiteAdapter(['memory' => true]);
        $adapter->connect();
        $table = MailModuleModels::linksTable();
        $adapter->execute('CREATE TABLE "' . $table . '" (
            id INTEGER PRIMARY KEY, id_email INTEGER, email TEXT, url TEXT, clicks INTEGER NOT NULL, hash TEXT
        )');
        $url = 'https://example.com/';
        $legacyHash = sha1('71a@example.com' . $url);
        foreach ([[1, 7, '1a@example.com', 5], [2, 71, 'a@example.com', 9]] as $row) {
            $adapter->execute(
                'INSERT INTO "' . $table . '" (id, id_email, email, clicks, url, hash) VALUES (?, ?, ?, ?, ?, ?)',
                array_merge($row, [$url, $legacyHash])
            );
        }

        $migration = new \EmailLinksClickHash('test', 20261213000000);
        $migration->setAdapter($adapter);
        $migration->change();
        $migration->change();

        $rows = $adapter->fetchAll('SELECT * FROM "' . $table . '" ORDER BY id');
        self::assertCount(2, $rows);
        self::assertSame(5, (int) $rows[0]['clicks']);
        self::assertSame(9, (int) $rows[1]['clicks']);
        self::assertSame(EmailLinkHash::generate('7', '1a@example.com', $url), $rows[0]['hash']);
        self::assertSame(EmailLinkHash::generate('71', 'a@example.com', $url), $rows[1]['hash']);
        self::assertNotSame($rows[0]['hash'], $rows[1]['hash']);
        self::assertTrue($adapter->hasIndexByName($table, 'email_links_hash_unique'));
    }
}
