<?php

namespace dokuwiki\plugin\channelupgrade\test;

use dokuwiki\plugin\channelupgrade\Channel;
use dokuwiki\plugin\channelupgrade\HTTP\DokuHTTPClient;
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
            'pre-releases included' => [$releases, 'github-pre', ['dev2026-12-21-535bba1', 'release-2026-07-14d']],
            'releases only' => [$releases, 'github', ['release-2026-07-14d']],
            'no archive' => [[['tag_name' => 'x', 'name' => 'x', 'assets' => []]], 'github', []],
        ];
    }

    /**
     * @dataProvider provideReleases
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('provideReleases')]
    public function testFilterReleases(array $releases, string $type, array $tags): void
    {
        $suitable = (new Channel('test', $type, 'owner/repo'))->filterReleases($releases);

        $this->assertSame($tags, array_column($suitable, 'tag'));
        if ($tags) {
            $this->assertStringEndsWith('.tgz', $suitable[0]['tgz']);
        }
    }

    public function testReleasesAreCached(): void
    {
        $http = new class extends DokuHTTPClient {
            /** @var int static, because the channel sends API requests through a copy */
            public static $calls = 0;

            public function get($url, $sloppy304 = false)
            {
                self::$calls++;
                return json_encode([['tag_name' => 'v1', 'name' => 'v1', 'assets' => [
                    ['name' => 'dokuwiki-v1.tgz', 'browser_download_url' => 'https://x/v1.tgz'],
                ]]]);
            }
        };
        $channel = new Channel('test', 'github', 'owner/cached');
        global $conf;
        $cachedir = $conf['tmpdir'] . '/channelcache';

        $first = $channel->releases($http, $cachedir);
        $second = $channel->releases($http, $cachedir);

        $this->assertSame(1, $http::$calls);
        $this->assertSame($first, $second);
        $this->assertSame('v1', $second[0]['tag']);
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
