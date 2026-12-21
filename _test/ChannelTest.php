<?php

namespace dokuwiki\plugin\channelupgrade\test;

use dokuwiki\plugin\channelupgrade\Channel;
use DokuWikiTest;

/**
 * @group plugin_channelupgrade
 * @group plugins
 */
class ChannelTest extends DokuWikiTest
{
    public function testParseListSkipsCommentsAndInvalidLines(): void
    {
        $channels = Channel::parseList(
            "upstream github dokuwiki/dokuwiki\r\n\n# a comment\n" .
            "dwa-dev   github-pre  filda/dokuwiki\n" .
            "broken svn somewhere/else\nshort github\nbad github not-a-repo\n"
        );

        $this->assertSame(['upstream', 'dwa-dev'], array_keys($channels));
        $this->assertSame('github-pre', $channels['dwa-dev']->type);
        $this->assertSame('filda/dokuwiki', $channels['dwa-dev']->repo);
    }

    public function testDefaultChannelsAreValid(): void
    {
        $conf = [];
        include __DIR__ . '/../conf/default.php';

        $channels = Channel::parseList($conf['channels']);

        $this->assertArrayHasKey($conf['channel'], $channels);
        $this->assertCount(2, $channels);
    }

    /**
     * @return array[]
     */
    public static function provideReleases(): array
    {
        $releases = [
            ['tag_name' => 'draft', 'name' => '', 'draft' => true, 'prerelease' => false,
                'assets' => [['name' => 'dokuwiki-draft.tgz', 'browser_download_url' => 'https://x/draft.tgz']]],
            ['tag_name' => 'dev2026-12-21-535bba1', 'name' => 'dev2026-12-21 535bba1', 'prerelease' => true,
                'assets' => [
                    ['name' => 'dokuwiki-dev2026-12-21-535bba1.zip', 'browser_download_url' => 'https://x/dev.zip'],
                    ['name' => 'dokuwiki-dev2026-12-21-535bba1.tgz', 'browser_download_url' => 'https://x/dev.tgz'],
                ]],
            ['tag_name' => 'release-2026-07-14d', 'name' => 'DokuWiki 2026-07-14d "Mort" [57.4]', 'prerelease' => false,
                'assets' => [['name' => 'dokuwiki-2026-07-14d.tgz', 'browser_download_url' => 'https://x/stable.tgz']]],
        ];
        return [
            'pre-releases included' => [$releases, 'github-pre', 'dev2026-12-21-535bba1', 'https://x/dev.tgz'],
            'releases only' => [$releases, 'github', 'release-2026-07-14d', 'https://x/stable.tgz'],
            'no archive' => [[['tag_name' => 'x', 'name' => 'x', 'assets' => []]], 'github', null, null],
        ];
    }

    /**
     * @dataProvider provideReleases
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideReleases')]
    public function testPickRelease(array $releases, string $type, ?string $tag, ?string $tgz): void
    {
        $release = (new Channel('test', $type, 'owner/repo'))->pickRelease($releases);

        $this->assertSame($tag, $release['tag'] ?? null);
        $this->assertSame($tgz, $release['tgz'] ?? null);
    }

    public function testRawUrl(): void
    {
        $channel = new Channel('test', 'github', 'filda/dokuwiki');

        $this->assertSame(
            'https://raw.githubusercontent.com/filda/dokuwiki/dev2026-12-21-535bba1/VERSION',
            $channel->rawUrl('dev2026-12-21-535bba1', 'VERSION')
        );
    }
}
