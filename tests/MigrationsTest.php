<?php

declare(strict_types=1);

namespace Zana\Maker\Tests;

use Doctrine\DBAL\DriverManager;
use Doctrine\Migrations\AbstractMigration;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Zana\Database\ConnectionFactory;
use Zana\Database\Migration\MigrationRepository;
use Zana\Database\Migration\Migrator;
use Zana\Maker\Generator;

/**
 * FE-84: the migrations make:repository, make:crud and make:plan write are Doctrine classes (ADR-035), and an
 * earlier one, of either kind, is kept.
 */
final class MigrationsTest extends TestCase
{
    private string $base = '';

    private Generator $generator;

    /** A module of this test's own: the generated classes of two tests must not share a name in one process. */
    private string $module = '';

    protected function setUp(): void
    {
        $this->base = str_replace('\\', '/', sys_get_temp_dir()) . '/zana-maker-mig-' . bin2hex(random_bytes(4));
        mkdir("{$this->base}/config", 0777, true);
        file_put_contents("{$this->base}/config/modules.php", "<?php\n\nreturn [\n];\n");
        $this->generator = new Generator($this->base);
        $this->module = 'Lib' . bin2hex(random_bytes(4));
        $this->generator->write($this->generator->planModule($this->module));
    }

    #[After]
    public function remove(): void
    {
        $remove = static function (string $path) use (&$remove): void {
            foreach (glob("{$path}/{,.}[!.]*", GLOB_BRACE) ?: [] as $item) {
                is_dir($item) ? $remove($item) : unlink($item);
            }
            @rmdir($path);
        };
        $remove($this->base);
    }

    public function testTheGeneratedMigrationsRunAndTakeDifferentNamesInOneSecond(): void
    {
        $this->generator->write($this->generator->planEntity($this->module, 'Book'));
        $repository = $this->generator->planRepository($this->module, 'Book');
        $this->generator->write($repository);
        $crud = $this->generator->planCrud($this->module, 'Article', ['en', 'fr']);
        $this->generator->write($crud);

        $migrations = glob("{$this->base}/modules/{$this->module}/Infrastructure/Persistence/Migrations/*.php") ?: [];
        $this->assertCount(2, $migrations);
        foreach ($migrations as $file) {
            $this->assertMatchesRegularExpression('/^Version\d{14}\.php$/', basename($file));
        }

        $db = ConnectionFactory::create(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrator = new Migrator($db, new MigrationRepository($db), ["{$this->base}/modules/{$this->module}/Infrastructure/Persistence/Migrations"]);
        $this->assertCount(2, $migrator->migrate());
        foreach (['books', 'articles', 'articles_translations'] as $table) {
            $this->assertTrue($db->schema()->hasTable($table), $table);
        }
        $this->assertSame([], $migrator->irreversible(), 'a schema migration has its down()');

        // The tables are the ones the generated repositories use.
        $db->table('books')->insert(['id' => '0190a1b2-0000-7000-8000-000000000001', 'version' => 1]);
        $db->table('articles')->insert(['id' => '0190a1b2-0000-7000-8000-000000000002', 'created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00']);
        $db->table('articles_translations')->insert(['article_id' => '0190a1b2-0000-7000-8000-000000000002', 'locale' => 'en', 'title' => 'T', 'slug' => 't', 'body' => 'B']);
        $this->assertSame('draft', $db->table('articles')->value('status'));
        $db->table('articles')->where('id', '0190a1b2-0000-7000-8000-000000000002')->delete();
        $this->assertSame(0, $db->table('articles_translations')->count(), 'the translations go with their article');

        $this->assertCount(2, $migrator->reset());
        $this->assertFalse($db->schema()->hasTable('books'));
    }

    public function testAGeneratedMigrationIsTransactionalExceptOnMysqlAndMariadb(): void
    {
        $this->generator->write($this->generator->planEntity($this->module, 'Book'));
        $plan = $this->generator->planRepository($this->module, 'Book');
        $this->generator->write($plan);
        require_once "{$this->base}/{$plan[1]->relativePath}";
        $class = "Modules\\{$this->module}\\Infrastructure\\Persistence\\Migrations\\" . pathinfo($plan[1]->relativePath, PATHINFO_FILENAME);

        $on = static function (array $params) use ($class): bool {
            $migration = new $class(DriverManager::getConnection($params), new NullLogger());
            assert($migration instanceof AbstractMigration);

            return $migration->isTransactional();
        };

        $this->assertFalse($on(['driver' => 'pdo_mysql', 'serverVersion' => '8.4.0']));
        $this->assertFalse($on(['driver' => 'pdo_mysql', 'serverVersion' => '11.4.0-MariaDB']));
        $this->assertTrue($on(['driver' => 'pdo_pgsql', 'serverVersion' => '17.0']));
        $this->assertTrue($on(['driver' => 'pdo_sqlite', 'memory' => true]));
    }

    public function testAZanaMigrationFileWrittenBeforeIsKept(): void
    {
        $this->generator->write($this->generator->planEntity($this->module, 'Book'));
        $directory = "{$this->base}/modules/{$this->module}/Infrastructure/Persistence/Migrations";
        mkdir($directory, 0777, true);
        file_put_contents("{$directory}/2026_01_01_000000_create_books_table.php", '<?php // written by 2.37');

        $plan = $this->generator->planRepository($this->module, 'Book');

        $this->assertSame("modules/{$this->module}/Infrastructure/Persistence/Migrations/2026_01_01_000000_create_books_table.php", $plan[1]->relativePath);
        $this->assertStringContainsString('extends Migration {', $plan[1]->contents, 'it stays a Zana file, also with --force');
        $this->assertTrue($plan[1]->conflicts(), 'without --force, nothing is written');
    }

    public function testADoctrineMigrationWrittenBeforeIsKept(): void
    {
        $this->generator->write($this->generator->planEntity($this->module, 'Book'));
        $first = $this->generator->planRepository($this->module, 'Book');
        $this->generator->write($first);
        sleep(1);

        $again = $this->generator->planRepository($this->module, 'Book');

        $this->assertSame($first[1]->relativePath, $again[1]->relativePath, 'found by its description, not its name');
        $this->assertSame($first[1]->contents, $again[1]->contents);
        $this->assertCount(1, glob("{$this->base}/modules/{$this->module}/Infrastructure/Persistence/Migrations/*.php") ?: []);
    }

    public function testAnApplicationsOwnZanaStubStillGivesAZanaFile(): void
    {
        mkdir("{$this->base}/stubs");
        file_put_contents("{$this->base}/stubs/crud-migration.stub", "<?php\n// The application's own: {{ table }}\nreturn null;\n");

        $plan = $this->generator->planCrud($this->module, 'Article', ['en']);
        $migration = array_values(array_filter($plan, static fn ($file): bool => str_contains($file->relativePath, '/Migrations/')))[0];

        $this->assertMatchesRegularExpression('#/Migrations/\d{4}_\d{2}_\d{2}_\d{6}_create_articles_table\.php$#', $migration->relativePath);
        $this->assertSame("<?php\n// The application's own: articles\nreturn null;\n", $migration->contents);
    }
}
