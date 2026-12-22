<?php

namespace dokuwiki\plugin\channelupgrade\test;

use dokuwiki\plugin\channelupgrade\DistFiles;
use DokuWikiTest;

/**
 * @group plugin_channelupgrade
 * @group plugins
 */
class DistFilesTest extends DokuWikiTest
{
    /** @var string */
    protected $root;

    public function setUp(): void
    {
        parent::setUp();
        global $conf;
        $this->root = $conf['tmpdir'] . '/distfiles/';
        io_rmdir($this->root, true);
        foreach (
            [
                'doku.php' => 'doku',
                'inc/old.php' => 'old',
                'inc/changed.php' => 'original',
                'lib/data/x.txt' => 'nested data dir is listed',
                'data/pages/start.txt' => 'page',
                'conf/local.php' => 'conf',
            ] as $path => $content
        ) {
            io_saveFile($this->root . $path, $content);
        }
    }

    public function tearDown(): void
    {
        io_rmdir($this->root, true);
        parent::tearDown();
    }

    public function testCreateAndParse(): void
    {
        $list = DistFiles::create($this->root, "dev2026-12-21 535bba1\n");

        $this->assertStringStartsWith("# dev2026-12-21 535bba1\n" . hash('sha256', 'doku') . "  doku.php\n", $list);
        $parsed = DistFiles::parse($list);
        $this->assertSame('dev2026-12-21 535bba1', $parsed['version']);
        $this->assertSame(
            ['doku.php', 'inc/changed.php', 'inc/old.php', 'lib/data/x.txt'],
            array_keys($parsed['files'])
        );
    }

    public function testCreateMatchesTheCoreOfDokuWikiNg(): void
    {
        if (!class_exists(\dokuwiki\DistFiles::class)) {
            $this->markTestSkipped('only DokuWiki NG has the list in its core');
        }
        io_saveFile($this->root . '.git/HEAD', 'ref');

        $this->assertSame(
            \dokuwiki\DistFiles::create($this->root, "dev2026-12-21 535bba1\n"),
            DistFiles::create($this->root, "dev2026-12-21 535bba1\n")
        );
    }

    public function testObsoleteKeepsChangedFilesAndNeverTouchesDataOrConf(): void
    {
        $current = DistFiles::parse(DistFiles::create($this->root, 'old'))['files'];
        $current['data/pages/start.txt'] = hash('sha256', 'page');
        $current['conf/local.php'] = hash('sha256', 'conf');
        $current['inc/gone.php'] = hash('sha256', 'already deleted');
        $current['../outside.php'] = hash('sha256', 'outside');
        io_saveFile($this->root . 'lib/plugins/channelupgrade/admin.php', 'plugin');
        $current['lib/plugins/channelupgrade/admin.php'] = hash('sha256', 'plugin');
        $target = ['doku.php' => hash('sha256', 'doku'), 'lib/data/x.txt' => hash('sha256', 'x')];
        io_saveFile($this->root . 'inc/changed.php', 'edited by hand');

        $plan = DistFiles::obsolete($current, $target, $this->root, 'lib/plugins/channelupgrade');

        $this->assertSame(['inc/old.php'], $plan['delete']);
        $this->assertSame(['inc/changed.php'], $plan['modified']);
    }

    public function testOutsideExtensions(): void
    {
        $this->assertSame(
            ['inc/old.php', 'lib/plugins/base.php', 'lib/images/old.png'],
            DistFiles::outsideExtensions([
                'inc/old.php',
                'lib/plugins/authldap/auth.php',
                'lib/plugins/base.php',
                'lib/tpl/default/',
                'lib/images/old.png',
            ])
        );
    }
}
