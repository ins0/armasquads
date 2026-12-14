<?php

declare(strict_types=1);

namespace Armasquads\Tests\Repository;

use Armasquads\Repository\UserRepository;
use PDO;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;

/**
 * Runs against SQLite with the columns the queries use, the production database is MariaDB.
 */
#[RequiresPhpExtension('pdo_sqlite')]
final class UserRepositoryTest extends TestCase
{
    private const int LEAVING = 1;
    private const int STAYING = 2;

    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $this->db->exec('CREATE TABLE ben_benutzer_91c48c (BEN_ID INTEGER PRIMARY KEY, BEN_Username TEXT)');
        $this->db->exec('CREATE TABLE auth_user_role (user_id INTEGER, role_id INTEGER)');
        $this->db->exec('CREATE TABLE api_keys_s83dks (KEY_ID INTEGER PRIMARY KEY, BEN_ID INTEGER)');
        $this->db->exec('CREATE TABLE sqa_squads_6d4c2s (SQA_ID INTEGER PRIMARY KEY, BEN_ID INTEGER, SQA_Logo TEXT)');
        $this->db->exec('CREATE TABLE sqa_squad_member_4de785 (SQA_ID INTEGER, MEM_UID TEXT)');
        $this->db->exec('CREATE TABLE sqa_squad_editor (SQA_ID INTEGER, BEN_ID INTEGER)');

        $this->db->exec("INSERT INTO ben_benutzer_91c48c VALUES (1, 'leaving'), (2, 'staying')");
        $this->db->exec('INSERT INTO auth_user_role VALUES (1, 2), (2, 2)');
        $this->db->exec('INSERT INTO api_keys_s83dks VALUES (1, 1), (2, 2)');
        // squads 10 to 12 belong to the leaving account, squad 20 to the staying one
        $this->db->exec("INSERT INTO sqa_squads_6d4c2s VALUES (10, 1, 'aaa'), (11, 1, NULL), (12, 1, ''), (20, 2, 'bbb')");
        $this->db->exec("INSERT INTO sqa_squad_member_4de785 VALUES (10, 'a'), (10, 'b'), (11, 'c'), (20, 'd')");
        // the staying account edits squad 10, the leaving account edits squad 20
        $this->db->exec('INSERT INTO sqa_squad_editor VALUES (10, 2), (20, 1), (20, 3)');
    }

    public function testDeleteRemovesTheAccountWithEverythingItOwns(): void
    {
        $logos = (new UserRepository($this->db))->delete(self::LEAVING);

        self::assertSame(['aaa'], $logos, 'logos of the deleted squads, without squads that have none');
        self::assertSame([self::STAYING], $this->column('SELECT BEN_ID FROM ben_benutzer_91c48c'));
        self::assertSame([self::STAYING], $this->column('SELECT user_id FROM auth_user_role'));
        self::assertSame([self::STAYING], $this->column('SELECT BEN_ID FROM api_keys_s83dks'));
        self::assertSame([20], $this->column('SELECT SQA_ID FROM sqa_squads_6d4c2s'));
        self::assertSame([20], $this->column('SELECT SQA_ID FROM sqa_squad_member_4de785'));
    }

    public function testDeleteRemovesEditorsOfTheDeletedSquadsAndTheEditorRightsOfTheAccount(): void
    {
        (new UserRepository($this->db))->delete(self::LEAVING);

        self::assertSame(
            [['SQA_ID' => 20, 'BEN_ID' => 3]],
            $this->db->query('SELECT SQA_ID, BEN_ID FROM sqa_squad_editor')->fetchAll(),
        );
    }

    public function testDeleteOfAnAccountWithoutSquadsKeepsAllSquads(): void
    {
        $this->db->exec("INSERT INTO ben_benutzer_91c48c VALUES (4, 'empty')");

        self::assertSame([], (new UserRepository($this->db))->delete(4));
        self::assertSame([self::LEAVING, self::STAYING], $this->column('SELECT BEN_ID FROM ben_benutzer_91c48c ORDER BY BEN_ID'));
        self::assertSame([10, 11, 12, 20], $this->column('SELECT SQA_ID FROM sqa_squads_6d4c2s ORDER BY SQA_ID'));
        self::assertSame(4, (int) $this->db->query('SELECT COUNT(*) FROM sqa_squad_member_4de785')->fetchColumn());
        self::assertSame(3, (int) $this->db->query('SELECT COUNT(*) FROM sqa_squad_editor')->fetchColumn());
    }

    /**
     * @return list<int>
     */
    private function column(string $sql): array
    {
        return array_map(intval(...), $this->db->query($sql)->fetchAll(PDO::FETCH_COLUMN));
    }
}
