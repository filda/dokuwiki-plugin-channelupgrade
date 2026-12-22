<?php

namespace dokuwiki\plugin\channelupgrade;

/**
 * Whether the installed third-party extensions work with the release to install
 *
 * A DokuWiki NG release carries data/extensions.json, the extensions its tests ran with and
 * their result (ok or broken). For other releases the plugin repository of dokuwiki.org tells
 * which release dates an extension is marked compatible with.
 */
class Compatibility
{
    public const LIST_FILE = 'data/extensions.json';
    public const REPOSITORY_API = 'https://www.dokuwiki.org/lib/plugins/pluginrepo/api.php';

    /**
     * The installed plugins and templates that the new release does not bring itself
     *
     * @param string $root installation directory
     * @param string $release directory of the unpacked release
     * @param string $self this plugin's name, which is skipped
     * @return string[] extension ids: the plugin name, or template:<name>
     */
    public static function installed($root, $release, $self)
    {
        $ids = [];
        foreach (['lib/plugins/' => '', 'lib/tpl/' => 'template:'] as $dir => $prefix) {
            foreach (glob(rtrim($root, '/') . '/' . $dir . '*', GLOB_ONLYDIR) ?: [] as $path) {
                $name = basename($path);
                if ($prefix === '' && $name === $self) {
                    continue;
                }
                if (!is_dir(rtrim($release, '/') . '/' . $dir . $name)) {
                    $ids[] = $prefix . $name;
                }
            }
        }
        sort($ids);
        return $ids;
    }

    /**
     * The extensions that the upgrade deletes, because the installed release brought them and the
     * new one does not
     *
     * @param string[] $ids extensions that the new release does not bring
     * @param string[] $deletions files and directories the upgrade deletes, relative to the installation
     * @param string $root installation directory
     * @return string[] the ids that lose their info file
     */
    public static function removed(array $ids, array $deletions, $root)
    {
        $deletions = array_flip($deletions);
        return array_values(array_filter($ids, static function ($id) use ($deletions, $root) {
            $path = strpos($id, 'template:') === 0
                ? 'lib/tpl/' . substr($id, strlen('template:')) . '/template.info.txt'
                : 'lib/plugins/' . $id . '/plugin.info.txt';
            if (!is_file(rtrim($root, '/') . '/' . $path)) {
                return false;
            }
            while ($path !== '.') {
                if (isset($deletions[$path]) || isset($deletions[$path . '/'])) {
                    return true;
                }
                $path = dirname($path);
            }
            return false;
        }));
    }

    /**
     * Rate the extensions by the tested list of a DokuWiki NG release
     *
     * @param string[] $ids
     * @param array $list decoded extensions.json: entries with type, name, status and note
     * @return array[] by id: status (ok, broken or untested) and note
     */
    public static function fromList(array $ids, array $list)
    {
        $tested = [];
        foreach ($list as $entry) {
            $id = (($entry['type'] ?? '') === 'template' ? 'template:' : '') . ($entry['name'] ?? '');
            $tested[$id] = ['status' => $entry['status'] ?? 'untested', 'note' => $entry['note'] ?? ''];
        }
        $result = [];
        foreach ($ids as $id) {
            $result[$id] = $tested[$id] ?? ['status' => 'untested', 'note' => ''];
        }
        return $result;
    }

    /**
     * Rate the extensions by the plugin repository
     *
     * @param string[] $ids
     * @param array $answer decoded API answer: entries with plugin and compatible (date => info)
     * @param string $date release date of the new release, YYYY-MM-DD
     * @return array[] by id: status (ok, incompatible or unknown) and note
     */
    public static function fromRepository(array $ids, array $answer, $date)
    {
        $known = [];
        foreach ($answer as $entry) {
            if (isset($entry['plugin'])) {
                $known[$entry['plugin']] = array_keys(array_filter(
                    (array)($entry['compatible'] ?? []),
                    static function ($info) {
                        return !empty($info['isCompatible']);
                    }
                ));
            }
        }
        $result = [];
        foreach ($ids as $id) {
            if (!isset($known[$id])) {
                $result[$id] = ['status' => 'unknown', 'note' => ''];
            } elseif (in_array($date, $known[$id], true)) {
                $result[$id] = ['status' => 'ok', 'note' => ''];
            } else {
                $result[$id] = ['status' => 'incompatible', 'note' => implode(', ', $known[$id])];
            }
        }
        return $result;
    }

    /**
     * The API request for the given extensions
     *
     * @param string[] $ids
     * @return string
     */
    public static function repositoryUrl(array $ids)
    {
        $query = 'fmt=json';
        foreach ($ids as $id) {
            $query .= '&ext[]=' . rawurlencode($id);
        }
        return self::REPOSITORY_API . '?' . $query;
    }
}
