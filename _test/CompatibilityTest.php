<?php

namespace dokuwiki\plugin\channelupgrade\test;

use dokuwiki\plugin\channelupgrade\Compatibility;
use DokuWikiTest;

/**
 * @group plugin_channelupgrade
 * @group plugins
 */
class CompatibilityTest extends DokuWikiTest
{
    public function testInstalledSkipsBundledExtensionsAndItself(): void
    {
        global $conf;
        $base = $conf['tmpdir'] . '/compat/';
        io_rmdir($base, true);
        foreach (
            ['wiki/lib/plugins/config', 'wiki/lib/plugins/struct', 'wiki/lib/plugins/channelupgrade',
                'wiki/lib/tpl/dokuwiki', 'wiki/lib/tpl/bootstrap3', 'release/lib/plugins/config',
                'release/lib/tpl/dokuwiki'] as $dir
        ) {
            io_mkdir_p($base . $dir);
        }

        $ids = Compatibility::installed($base . 'wiki', $base . 'release', 'channelupgrade');

        $this->assertSame(['struct', 'template:bootstrap3'], $ids);
        io_rmdir($base, true);
    }

    public function testRemovedOnlyWhenTheInfoFileIsDeleted(): void
    {
        global $conf;
        $root = $conf['tmpdir'] . '/removed/';
        io_rmdir($root, true);
        foreach (['bundled', 'directory', 'thirdparty', 'untouched'] as $name) {
            io_saveFile($root . "lib/plugins/$name/plugin.info.txt", "base $name");
        }
        io_saveFile($root . 'lib/tpl/bundled/template.info.txt', 'base bundled');
        io_mkdir_p($root . 'lib/plugins/leftover/lang');
        $deletions = [
            'lib/plugins/leftover/plugin.info.txt',
            'lib/plugins/bundled/plugin.info.txt',
            'lib/plugins/bundled/auth.php',
            'lib/plugins/directory/',
            'lib/plugins/thirdparty/lang/ca-va/',
            'lib/tpl/bundled/template.info.txt',
        ];

        $removed = Compatibility::removed(
            ['bundled', 'directory', 'leftover', 'thirdparty', 'untouched', 'template:bundled'],
            $deletions,
            $root
        );

        $this->assertSame(['bundled', 'directory', 'template:bundled'], $removed);
        io_rmdir($root, true);
    }

    public function testFromList(): void
    {
        $list = [
            ['type' => 'plugin', 'name' => 'struct', 'status' => 'ok'],
            ['type' => 'plugin', 'name' => 'old', 'status' => 'broken', 'note' => 'strftime'],
            ['type' => 'template', 'name' => 'bootstrap3', 'status' => 'ok'],
        ];

        $result = Compatibility::fromList(['old', 'private', 'struct', 'template:bootstrap3'], $list);

        $this->assertSame(['status' => 'broken', 'note' => 'strftime'], $result['old']);
        $this->assertSame('untested', $result['private']['status']);
        $this->assertSame('ok', $result['struct']['status']);
        $this->assertSame('ok', $result['template:bootstrap3']['status']);
    }

    public function testFromRepository(): void
    {
        $answer = [
            ['plugin' => 'struct', 'compatible' => [
                '2026-07-14' => ['isCompatible' => true],
                '2025-05-14' => ['isCompatible' => true],
            ]],
            ['plugin' => 'old', 'compatible' => [
                '2024-02-06' => ['isCompatible' => true],
                '2026-07-14' => ['isCompatible' => false],
            ]],
        ];

        $result = Compatibility::fromRepository(['old', 'private', 'struct'], $answer, '2026-07-14');

        $this->assertSame(['status' => 'incompatible', 'note' => '2024-02-06'], $result['old']);
        $this->assertSame('unknown', $result['private']['status']);
        $this->assertSame('ok', $result['struct']['status']);
    }

    public function testRepositoryUrl(): void
    {
        $this->assertSame(
            Compatibility::REPOSITORY_API . '?fmt=json&ext[]=struct&ext[]=template%3Abootstrap3',
            Compatibility::repositoryUrl(['struct', 'template:bootstrap3'])
        );
    }
}
