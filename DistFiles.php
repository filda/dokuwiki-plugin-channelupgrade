<?php

namespace dokuwiki\plugin\channelupgrade;

/**
 * The list of the files an installation got from its release archive, data/dist-files.sha256
 *
 * Same format as DokuWiki NG writes on installation: a "# <version>" line, then one
 * "<sha256>  <path>" line per file, so that "sha256sum --check" verifies it. The top-level data/
 * and conf/ directories are not listed: an upgrade never deletes anything in them.
 */
class DistFiles
{
    public const FILE = 'data/dist-files.sha256';
    protected const SKIP = ['data', 'conf', '.git'];

    /**
     * List the files below the given directory
     *
     * @param string $root
     * @param string $version written into the first line
     * @return string
     */
    public static function create($root, $version)
    {
        $root = rtrim($root, '/\\') . '/';
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                static function (\SplFileInfo $file) use ($root) {
                    return !in_array(substr($file->getPathname(), strlen($root)), self::SKIP, true);
                }
            )
        );
        $files = [];
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if ($file->isFile()) {
                $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
                $files[$path] = hash_file('sha256', $file->getPathname());
            }
        }
        return self::format($version, $files);
    }

    /**
     * Write a list
     *
     * @param string $version
     * @param array $files path => sha256
     * @return string
     */
    public static function format($version, array $files)
    {
        ksort($files, SORT_STRING);
        $list = '# ' . trim(str_replace(["\n", "\r"], ' ', $version)) . "\n";
        foreach ($files as $path => $hash) {
            $list .= "$hash  $path\n";
        }
        return $list;
    }

    /**
     * Read a list
     *
     * @param string $list
     * @return array version (string) and files (path => sha256)
     */
    public static function parse($list)
    {
        $version = '';
        $files = [];
        foreach (preg_split('/\R/', (string)$list) as $line) {
            if ($version === '' && strpos($line, '# ') === 0) {
                $version = trim(substr($line, 2));
            } elseif (preg_match('/^([0-9a-f]{64})  (.+)$/', $line, $m)) {
                $files[$m[2]] = $m[1];
            }
        }
        return ['version' => $version, 'files' => $files];
    }

    /**
     * The files of the current installation that the target release no longer has
     *
     * A file whose content differs from the list was changed or replaced after the installation
     * and is only reported. Files below data/ and conf/ and below $keep are never deleted.
     *
     * @param array $current files of the installed release (path => sha256)
     * @param array $target files of the release to install (path => sha256)
     * @param string $root installation directory
     * @param string $keep a directory to keep, relative to $root, such as this plugin's
     * @return array delete (paths to delete) and modified (changed paths to keep)
     */
    public static function obsolete(array $current, array $target, $root, $keep = '')
    {
        $keep = trim($keep, '/') . '/';
        $root = rtrim($root, '/\\') . '/';
        $delete = [];
        $modified = [];
        foreach (array_diff_key($current, $target) as $path => $hash) {
            $path = (string)$path;
            if (
                in_array(explode('/', $path)[0], self::SKIP, true) ||
                strpos($path, '..') !== false ||
                ($keep !== '/' && strpos($path, $keep) === 0)
            ) {
                continue;
            }
            if (!is_file($root . $path)) {
                continue;
            }
            if (hash_file('sha256', $root . $path) === $hash) {
                $delete[] = $path;
            } else {
                $modified[] = $path;
            }
        }
        return ['delete' => $delete, 'modified' => $modified];
    }

    /**
     * The paths that do not belong to a plugin or template
     *
     * @param string[] $paths relative to the installation
     * @return string[]
     */
    public static function outsideExtensions(array $paths)
    {
        return array_values(preg_grep('#^lib/(plugins|tpl)/[^/]+/#', $paths, PREG_GREP_INVERT));
    }
}
