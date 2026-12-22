<?php

namespace dokuwiki\plugin\channelupgrade;

use dokuwiki\plugin\channelupgrade\HTTP\DokuHTTPClient;

/**
 * A release channel: the GitHub releases of a repository
 *
 * Type github offers only releases, type github-pre also pre-releases. A release must carry
 * a dokuwiki-*.tgz asset with the DokuWiki directory structure, VERSION and data/deleted.files.
 */
class Channel
{
    public const TYPES = ['github', 'github-pre'];
    public const CACHE_TIME = 600;

    /** @var string */
    public $name;
    /** @var string */
    public $type;
    /** @var string owner/repository */
    public $repo;

    /**
     * @param string $name
     * @param string $type one of TYPES
     * @param string $repo owner/repository
     */
    public function __construct($name, $type, $repo)
    {
        $this->name = $name;
        $this->type = $type;
        $this->repo = $repo;
    }

    /**
     * Parse the channels setting: one channel per line as "name type owner/repository"
     *
     * Empty lines and lines starting with # are skipped, invalid lines too.
     *
     * @param string $setting
     * @return Channel[] by name
     */
    public static function parseList($setting)
    {
        $channels = [];
        foreach (preg_split('/\R/', (string)$setting) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $parts = preg_split('/\s+/', $line);
            if (
                count($parts) !== 3 ||
                !in_array($parts[1], self::TYPES, true) ||
                !preg_match('/^[\w.-]+\/[\w.-]+$/', $parts[2])
            ) {
                continue;
            }
            $channels[$parts[0]] = new Channel($parts[0], $parts[1], $parts[2]);
        }
        return $channels;
    }

    /**
     * The releases of this channel that have a tgz archive, newest first
     *
     * The API answer is cached for CACHE_TIME seconds, because anonymous requests to the GitHub
     * API are limited to 60 an hour.
     *
     * @param DokuHTTPClient $http
     * @param string $cachedir where to keep the API answer
     * @return array[]|null each with tag, name, tgz (download URL) and published; null on failure
     */
    public function releases(DokuHTTPClient $http, $cachedir)
    {
        $cache = rtrim($cachedir, '/') . '/channelupgrade-' . md5($this->repo) . '.json';
        if (is_file($cache) && filemtime($cache) > time() - self::CACHE_TIME) {
            $releases = json_decode((string)file_get_contents($cache), true);
            if (is_array($releases)) {
                return $this->filterReleases($releases);
            }
        }
        $json = $this->apiGet($http, "https://api.github.com/repos/{$this->repo}/releases?per_page=100");
        $releases = json_decode((string)$json, true);
        if (!is_array($releases)) {
            $http->error = $http->error ?: 'Unexpected answer of the GitHub API: ' . substr((string)$json, 0, 100);
            return null;
        }
        io_mkdir_p(dirname($cache));
        file_put_contents($cache, $json);
        return $this->filterReleases($releases);
    }

    /**
     * GET from the GitHub API, with the token from the environment variable GITHUB_TOKEN if set
     *
     * Anonymous requests are limited to 60 an hour for each IP address, which shared hosts such
     * as CI runners use up. The token goes only to the API, through a copy of the client.
     *
     * @param DokuHTTPClient $http
     * @param string $url
     * @return string|false the body, false on failure with $http->error set
     */
    protected function apiGet(DokuHTTPClient $http, $url)
    {
        $api = clone $http;
        // the client fails to decompress some gzip answers of the API
        unset($api->headers['Accept-encoding']);
        $api->headers['Accept'] = 'application/vnd.github+json';
        $token = getenv('GITHUB_TOKEN');
        if ($token) {
            $api->headers['Authorization'] = 'Bearer ' . $token;
        }
        $body = $api->get($url);
        $http->status = $api->status;
        $http->error = $api->error ?: ($body === false ? 'HTTP status ' . $api->status : '');
        return $body;
    }

    /**
     * Keep the suitable releases of a GitHub releases API answer
     *
     * @param array $releases as returned by the API, newest first
     * @return array[] each with tag, name, tgz (download URL) and published
     */
    public function filterReleases(array $releases)
    {
        $suitable = [];
        foreach ($releases as $release) {
            if (!empty($release['draft'])) {
                continue;
            }
            if (!empty($release['prerelease']) && $this->type !== 'github-pre') {
                continue;
            }
            foreach ($release['assets'] ?? [] as $asset) {
                if (preg_match('/^dokuwiki-.*\.tgz$/', $asset['name'] ?? '')) {
                    $suitable[] = [
                        'tag' => $release['tag_name'],
                        'name' => $release['name'] ?: $release['tag_name'],
                        'tgz' => $asset['browser_download_url'],
                        'published' => $release['published_at'] ?? '',
                    ];
                    break;
                }
            }
        }
        return $suitable;
    }

    /**
     * URL of a file of the repository at the given tag
     *
     * @param string $tag
     * @param string $file
     * @return string
     */
    public function rawUrl($tag, $file)
    {
        return "https://raw.githubusercontent.com/{$this->repo}/" . rawurlencode($tag) . "/$file";
    }
}
