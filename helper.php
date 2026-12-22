<?php

/**
 * DokuWiki Plugin channelupgrade (Helper Component)
 *
 * @license GPL 2 http://www.gnu.org/licenses/gpl-2.0.html
 * @author  Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\plugin\channelupgrade\Channel;
use dokuwiki\plugin\channelupgrade\Compatibility;
use dokuwiki\plugin\channelupgrade\DistFiles;
use dokuwiki\plugin\channelupgrade\HTTP\DokuHTTPClient;
use splitbrain\PHPArchive\FileInfo;
use splitbrain\PHPArchive\Tar;

class helper_plugin_channelupgrade extends DokuWiki_Plugin
{
    /** @var string download URL for the new DokuWiki release */
    public $tgzurl;
    /** @var string full path to where the file will be downloaded to */
    public $tgzfile;
    /** @var string full path to where the file will be extracted to */
    public $tgzdir;
    /** @var string full path to the release chosen in the version check, kept between the steps */
    protected $statefile;
    /** @var Channel|null the channel to upgrade from */
    protected $channel;
    /** @var array[] the releases of the channel, newest first */
    public $releases = [];
    /** @var array|null the release chosen in the version check */
    public $release;
    /** @var bool the chosen release is older than the installed version */
    public $downgrade = false;
    /** @var bool the new release breaks an installed extension or removes one the wiki depends on */
    public $broken = false;
    /** @var string URL to the plugin.info.txt file of the upgrade plugin */
    public $pluginversion;

    /** @var admin_plugin_channelupgrade|cli_plugin_channelupgrade */
    protected $logger;

    public function __construct()
    {
        global $conf;

        $this->tgzfile = $conf['tmpdir'] . '/dokuwiki-channelupgrade.tgz';
        $this->tgzdir = $conf['tmpdir'] . '/dokuwiki-channelupgrade/';
        $this->statefile = $conf['tmpdir'] . '/dokuwiki-channelupgrade.json';
        $this->pluginversion =
            "https://raw.githubusercontent.com/filda/dokuwiki-plugin-channelupgrade/main/plugin.info.txt";
    }

    /**
     * @param admin_plugin_channelupgrade|cli_plugin_channelupgrade $logger Logger object
     * @return void
     */
    public function setLogger($logger)
    {
        $this->logger = $logger;
    }

    /**
     * The configured release channels
     *
     * @return Channel[] by name
     */
    public function getChannels()
    {
        return Channel::parseList($this->getConf('channels'));
    }

    /**
     * Choose the channel to upgrade from
     *
     * @param string $name empty for the preselected channel
     * @return bool false when there is no such channel
     */
    public function selectChannel($name)
    {
        if ($name === '') {
            $name = (string)$this->getConf('channel');
        }
        $channels = $this->getChannels();
        if (!isset($channels[$name])) {
            $this->log('error', $this->getLang('vs_nochannel'), hsc($name));
            return false;
        }
        $this->channel = $channels[$name];
        return true;
    }

    // region Steps

    /**
     * The channel to upgrade from
     *
     * @return Channel|null
     */
    public function getChannel()
    {
        return $this->channel;
    }

    /**
     * Whether the version check chose an older release and saved that
     *
     * @return bool
     */
    public function isDowngradePending()
    {
        $state = $this->loadState();
        return !empty($state['downgrade']);
    }

    /**
     * Whether the check step found extensions that are broken with the new release, or that the
     * wiki depends on and the upgrade removes
     *
     * @return bool
     */
    public function isBrokenPending()
    {
        $state = $this->loadState();
        return !empty($state['broken']);
    }

    /**
     * Check various versions
     *
     * An older release than the installed version is a downgrade: it does not fail the check but
     * sets $downgrade, and the caller must get it confirmed.
     *
     * @param string $tag the release to install, empty for the newest
     * @return bool
     */
    public function checkVersions($tag = '')
    {
        global $conf;

        $ok = true;

        // we need SSL - only newer HTTPClients check that themselves
        if (!in_array('ssl', stream_get_transports())) {
            $this->log('error', $this->getLang('vs_ssl'));
            $ok = false;
        }

        if (!$this->channel && !$this->selectChannel('')) {
            return false;
        }

        // get the available version: VERSION at the release tag, else the release name
        $http = new DokuHTTPClient();
        $this->releases = (array)$this->channel->releases($http, $conf['tmpdir']);
        if (!$this->releases) {
            $this->log('error', $this->getLang('vs_norelease'), hsc($this->channel->name), hsc($http->error));
            return false;
        }
        $release = $this->releases[0];
        if ($tag !== '') {
            $release = null;
            foreach ($this->releases as $candidate) {
                if ($candidate['tag'] === $tag) {
                    $release = $candidate;
                }
            }
            if (!$release) {
                $this->log('error', $this->getLang('vs_norelease_tag'), hsc($tag), hsc($this->channel->name));
                return false;
            }
        }
        $this->release = $release;
        $tgzversion = trim((string)$http->get($this->channel->rawUrl($release['tag'], 'VERSION')));
        if ($tgzversion === '' || $http->status != 200) {
            $tgzversion = $release['name'];
        }
        $this->log('notice', $this->getLang('vs_channel'), hsc($this->channel->name), hsc($release['name']));
        $this->tgzurl = $release['tgz'];
        $tgzversionnum = $this->dateFromVersion($tgzversion);
        if ($tgzversionnum === 0) {
            $this->log('error', $this->getLang('vs_tgzno'));
            $ok = false;
        } else {
            $this->log('notice', $this->getLang('vs_tgz'), $tgzversion);
        }

        // get the current version
        $versiondata = getVersionData();
        $version = trim($versiondata['date']);
        $versionnum = $this->dateFromVersion($version);
        $this->log('notice', $this->getLang('vs_local'), $version);

        // compare versions
        if (!$versionnum) {
            $this->log('warning', $this->getLang('vs_localno'));
            $ok = false;
        } elseif ($tgzversionnum) {
            if ($tgzversionnum < $versionnum) {
                $this->log('warning', $this->getLang('vs_older'), hsc($version), hsc($tgzversion));
                $this->downgrade = true;
            } elseif ($tgzversionnum == $versionnum && $tgzversion == $version) {
                $this->log('warning', $this->getLang('vs_same'));
                $ok = false;
            }
        }

        // check plugin version
        $pluginversion = $http->get($this->pluginversion);
        if ($pluginversion) {
            $plugininfo = linesToHash(explode("\n", $pluginversion));
            $myinfo = $this->getInfo();
            if ($plugininfo['date'] > $myinfo['date']) {
                $this->log('warning', $this->getLang('vs_plugin'), $plugininfo['date']);
                $ok = false;
            }
        }

        // check if PHP is up to date
        $json = $http->get($this->channel->rawUrl($release['tag'], 'composer.json'));
        $data = json_decode((string)$json, true);
        $minphp = $data['config']['platform']['php'] ?? '';
        if ($minphp && version_compare(phpversion(), $minphp, '<')) {
            $this->log('error', $this->getLang('vs_php'), $minphp, phpversion());
            $ok = false;
        }

        $this->saveState(['tgz' => $this->tgzurl, 'version' => $tgzversion, 'downgrade' => $this->downgrade]);
        return $ok;
    }

    /**
     * Download the tarball
     *
     * @return bool
     */
    public function downloadTarball()
    {
        if (!$this->tgzurl) {
            $this->tgzurl = $this->loadState()['tgz'] ?? '';
        }
        if (!$this->tgzurl) {
            $this->log('error', $this->getLang('dl_fail'));
            return false;
        }
        $this->log('notice', $this->getLang('dl_from'), $this->tgzurl);

        @set_time_limit(300);
        @ignore_user_abort();

        $http = new DokuHTTPClient();
        $http->timeout = 300;
        $data = $http->get($this->tgzurl);

        if (!$data) {
            $this->log('error', $http->error);
            $this->log('error', $this->getLang('dl_fail'));
            return false;
        }

        io_mkdir_p(dirname($this->tgzfile));
        if (!file_put_contents($this->tgzfile, $data)) {
            $this->log('error', $this->getLang('dl_fail'));
            return false;
        }

        $this->log('success', $this->getLang('dl_done'), filesize_h(strlen($data)));
        return true;
    }

    /**
     * Take a local archive instead of downloading a release, for testing a build before it is published
     *
     * @param string $file path to a dokuwiki-*.tgz
     * @return bool
     */
    public function useArchive($file)
    {
        $this->cleanUp();
        io_mkdir_p(dirname($this->tgzfile));
        if (!is_file($file) || !copy($file, $this->tgzfile)) {
            $this->log('error', $this->getLang('dl_noarchive'), hsc($file));
            return false;
        }
        $this->log('notice', $this->getLang('dl_archive'), hsc($file));
        return true;
    }

    /**
     * Unpack the tarball
     *
     * @return bool
     */
    public function extractTarball()
    {
        $this->log('notice', '<b>' . $this->getLang('pk_extract') . '</b>');

        @set_time_limit(300);
        @ignore_user_abort();

        try {
            $tar = new Tar();
            $tar->setCallback(function ($file) {
                /** @var FileInfo $file */
                $this->log('info', $file->getPath());
            });
            $tar->open($this->tgzfile);
            $tar->extract($this->tgzdir, 1);
            $tar->close();
        } catch (Exception $e) {
            $this->log('error', $e->getMessage());
            $this->log('error', $this->getLang('pk_fail'));
            return false;
        }

        $this->log('success', $this->getLang('pk_done'));

        $this->log(
            'notice',
            $this->getLang('pk_version'),
            hsc(file_get_contents($this->tgzdir . '/VERSION')),
            getVersion()
        );
        return true;
    }

    /**
     * Check permissions of files to change
     *
     * @return bool
     */
    public function checkPermissions()
    {
        $this->log('notice', $this->getLang('ck_start'));
        $ok = $this->traverseCheckAndCopy('', true);
        $this->planDeletion();
        $this->checkExtensions();
        if ($ok) {
            $this->log('success', '<b>' . $this->getLang('ck_done') . '</b>');
        } else {
            $this->log('error', '<b>' . $this->getLang('ck_fail') . '</b>');
        }
        return $ok;
    }

    /**
     * Copy over new files
     *
     * @return bool
     */
    public function copyFiles()
    {
        $this->log('notice', $this->getLang('cp_start'));
        $ok = $this->traverseCheckAndCopy('', false);
        if ($ok) {
            $this->log('success', '<b>' . $this->getLang('cp_done') . '</b>');
        } else {
            $this->log('error', '<b>' . $this->getLang('cp_fail') . '</b>');
        }
        return $ok;
    }

    /**
     * Delete outdated files
     */
    public function deleteObsoleteFiles()
    {
        global $conf;

        foreach ($this->loadState()['delete'] ?? [] as $line) {
            $this->deleteObsoleteFile($line);
        }

        // delete install
        @unlink(DOKU_INC . 'install.php');

        // the list of the installed files for the next upgrade, without the ones deleted above
        $version = trim((string)file_get_contents($this->tgzdir . 'VERSION'));
        $files = DistFiles::parse(DistFiles::create($this->tgzdir, $version))['files'];
        foreach (array_keys($files) as $path) {
            if (!is_file(DOKU_INC . $path)) {
                unset($files[$path]);
            }
        }
        file_put_contents(DOKU_INC . DistFiles::FILE, DistFiles::format($version, $files));

        // make sure update message will be gone
        @touch(DOKU_INC . 'doku.php');
        @unlink($conf['cachedir'] . '/messages.txt');

        // clear opcache
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $this->log('success', '<b>' . $this->getLang('finish') . '</b>');
        return true;
    }

    /**
     * Remove the downloaded and extracted files
     *
     * @return bool
     */
    public function cleanUp()
    {
        @unlink($this->tgzfile);
        @unlink($this->statefile);
        $this->recursiveDelete($this->tgzdir);
        return true;
    }

    // endregion

    /**
     * Decide which installed files to delete, because the new release no longer has them
     *
     * The list of installed files is only used when its version matches the installed VERSION, else
     * data/deleted.files alone decides. That one goes by the path, so with the list it does not
     * apply to plugins and templates: one that is not in the list was installed separately. Must run
     * before the copy, which overwrites VERSION.
     */
    protected function planDeletion()
    {
        $deprecated = $this->deprecatedFiles();
        $listfile = DOKU_INC . DistFiles::FILE;
        $current = DistFiles::parse(is_file($listfile) ? (string)file_get_contents($listfile) : '');
        $versiondata = getVersionData();
        if (!$current['files'] || $current['version'] !== trim((string)($versiondata['date'] ?? ''))) {
            $this->log('notice', $this->getLang('rm_nolist'));
            $delete = $deprecated;
        } else {
            $version = trim((string)file_get_contents($this->tgzdir . 'VERSION'));
            $target = DistFiles::parse(DistFiles::create($this->tgzdir, $version));
            $plugin = 'lib/plugins/' . $this->getPluginName();
            $plan = DistFiles::obsolete($current['files'], $target['files'], DOKU_INC, $plugin);
            foreach ($plan['delete'] as $path) {
                $this->log('info', $this->getLang('rm_planned'), hsc($path));
            }
            foreach ($plan['modified'] as $path) {
                $this->log('warning', $this->getLang('rm_modified'), hsc($path));
            }
            $delete = array_merge($plan['delete'], DistFiles::outsideExtensions($deprecated));
        }
        $this->saveState(array_merge($this->loadState(), ['delete' => $delete]));
    }

    /**
     * The files and directories the new release lists as removed from earlier releases
     *
     * @return string[] paths relative to the installation
     */
    protected function deprecatedFiles()
    {
        $paths = [];
        foreach (file($this->tgzdir . 'data/deleted.files') ?: [] as $line) {
            $line = trim(preg_replace('/#.*$/', '', $line));
            if ($line !== '') {
                $paths[] = $line;
            }
        }
        return $paths;
    }

    /**
     * Warn about the extensions the upgrade removes
     *
     * Losing the active authentication plugin or template sets $broken, and the caller must get the
     * upgrade confirmed. A disabled plugin is not reported.
     *
     * @param string[] $ids
     */
    protected function reportRemoved(array $ids)
    {
        global $conf;

        $active = [$conf['authtype'] => 'ext_removed_auth', 'template:' . $conf['template'] => 'ext_removed_template'];
        $enabled = [];
        foreach ($ids as $id) {
            if (isset($active[$id])) {
                $this->broken = true;
                $this->log('error', $this->getLang($active[$id]), hsc($id));
            } elseif (strpos($id, 'template:') !== 0 && !plugin_isdisabled($id)) {
                $enabled[] = $id;
            }
        }
        foreach ($enabled as $id) {
            $this->log('warning', $this->getLang('ext_removed'), hsc($id));
        }
    }

    /**
     * Check which installed extensions the upgrade removes and whether the others work with the new release
     *
     * A broken one sets $broken, and the caller must get the upgrade confirmed. Needs the plan of
     * planDeletion().
     */
    protected function checkExtensions()
    {
        $this->broken = false;
        $ids = Compatibility::installed(DOKU_INC, $this->tgzdir, $this->getPluginName());
        $removed = Compatibility::removed($ids, $this->loadState()['delete'] ?? [], DOKU_INC);
        $this->reportRemoved($removed);
        $ids = array_values(array_diff($ids, $removed));
        $results = [];
        $listfile = $this->tgzdir . Compatibility::LIST_FILE;
        if (!$ids) {
            $results = [];
        } elseif (is_file($listfile)) {
            $results = Compatibility::fromList($ids, (array)json_decode((string)file_get_contents($listfile), true));
        } else {
            $http = new DokuHTTPClient();
            $answer = json_decode((string)$http->get(Compatibility::repositoryUrl($ids)), true);
            if (is_array($answer)) {
                $version = trim((string)file_get_contents($this->tgzdir . 'VERSION'));
                $results = Compatibility::fromRepository($ids, $answer, (string)$this->dateFromVersion($version));
            } else {
                $this->log('notice', $this->getLang('ext_norepo'), hsc($http->error));
            }
        }

        // the most severe first, each status by the extension's name
        $levels = ['broken' => 'error', 'incompatible' => 'warning', 'untested' => 'notice', 'unknown' => 'notice'];
        foreach ($levels as $status => $level) {
            foreach ($results as $id => $result) {
                if ($result['status'] !== $status) {
                    continue;
                }
                $note = $result['note'] === '' ? '' : ' (' . hsc($result['note']) . ')';
                $this->log($level, $this->getLang('ext_' . $status), hsc($id), $note);
                if ($status === 'broken') {
                    $this->broken = true;
                }
            }
        }
        if ($this->broken) {
            $this->log('info', $this->getLang('ext_confirm'));
        }
        $this->saveState(array_merge($this->loadState(), ['broken' => $this->broken]));
    }

    /**
     * Delete an obsolete file or directory of the installation
     *
     * @param string $line path relative to the installation
     */
    protected function deleteObsoleteFile($line)
    {
        $file = DOKU_INC . $line;
        if (!file_exists($file)) return;

        // check that the given file is a case sensitive match
        if (basename(realpath($file)) != basename($file)) {
            $this->log('info', $this->getLang('rm_mismatch'), hsc($line));
            return;
        }

        if (
            (is_dir($file) && $this->recursiveDelete($file)) ||
            @unlink($file)
        ) {
            $this->log('info', $this->getLang('rm_done'), hsc($line));
            $this->deleteEmptyExtensionDirs(dirname($line));
        } else {
            $this->log('error', $this->getLang('rm_fail'), hsc($line));
        }
    }

    /**
     * Delete the directories an extension's deleted files leave empty
     *
     * DokuWiki takes every directory in lib/plugins for an installed plugin.
     *
     * @param string $dir path relative to the installation, its parents follow
     */
    protected function deleteEmptyExtensionDirs($dir)
    {
        while (preg_match('#^lib/(plugins|tpl)/[^/]#', $dir)) {
            if (!is_dir(DOKU_INC . $dir) || count(scandir(DOKU_INC . $dir)) > 2 || !rmdir(DOKU_INC . $dir)) {
                return;
            }
            $dir = dirname($dir);
        }
    }

    /**
     * Traverse over the given dir and compare it to the DokuWiki dir
     *
     * Checks what files need an update, tests for writability and copies
     *
     * @param string $dir
     * @param bool $dryrun do not copy but only check permissions
     * @return bool
     */
    private function traverseCheckAndCopy($dir, $dryrun)
    {
        $base = $this->tgzdir;
        $ok = true;

        $dh = @opendir($base . '/' . $dir);
        if (!$dh) return false;
        while (($file = readdir($dh)) !== false) {
            if ($file == '.' || $file == '..') continue;
            $from = "$base/$dir/$file";
            $to = DOKU_INC . "$dir/$file";

            if (is_dir($from)) {
                if ($dryrun) {
                    // just check for writability
                    if (!is_dir($to)) {
                        if (is_dir(dirname($to)) && !is_writable(dirname($to))) {
                            $this->log('error', '<b>' . $this->getLang('tv_noperm') . '</b>', hsc("$dir/$file"));
                            $ok = false;
                        }
                    }
                }

                // recursion
                if (!$this->traverseCheckAndCopy("$dir/$file", $dryrun)) {
                    $ok = false;
                }
            } else {
                $fmd5 = md5(@file_get_contents($from));
                $tmd5 = md5(@file_get_contents($to));
                if ($fmd5 != $tmd5 || !file_exists($to)) {
                    if ($dryrun) {
                        // just check for writability
                        if (
                            (file_exists($to) && !is_writable($to)) ||
                            (!file_exists($to) && is_dir(dirname($to)) && !is_writable(dirname($to)))
                        ) {
                            $this->log('error', '<b>' . $this->getLang('tv_noperm') . '</b>', hsc("$dir/$file"));
                            $ok = false;
                        } else {
                            $this->log('info', $this->getLang('tv_upd'), hsc("$dir/$file"));
                        }
                    } else {
                        // check dir
                        if (io_mkdir_p(dirname($to))) {
                            // remove existing (avoid case sensitivity problems)
                            if (file_exists($to) && !@unlink($to)) {
                                $this->log('error', '<b>' . $this->getLang('tv_nodel') . '</b>', hsc("$dir/$file"));
                                $ok = false;
                            }
                            // copy
                            if (!copy($from, $to)) {
                                $this->log('error', '<b>' . $this->getLang('tv_nocopy') . '</b>', hsc("$dir/$file"));
                                $ok = false;
                            } else {
                                $this->log('info', $this->getLang('tv_done'), hsc("$dir/$file"));
                            }
                        } else {
                            $this->log('error', '<b>' . $this->getLang('tv_nodir') . '</b>', hsc("$dir"));
                            $ok = false;
                        }
                    }
                }
            }
        }
        closedir($dh);
        return $ok;
    }

    // region utilities

    /**
     * Keep the release chosen in the version check for the following steps
     *
     * @param array $state
     */
    protected function saveState(array $state)
    {
        io_mkdir_p(dirname($this->statefile));
        file_put_contents($this->statefile, json_encode($state));
    }

    /**
     * @return array the release chosen in the version check, empty if there is none
     */
    protected function loadState()
    {
        if (!is_file($this->statefile)) {
            return [];
        }
        return (array)json_decode((string)file_get_contents($this->statefile), true);
    }

    /**
     * Figure out the release date from the version string
     *
     * @param $version
     * @return int|string returns 0 if the version can't be read
     */
    protected function dateFromVersion($version)
    {
        if (preg_match('/(^|\D)(\d\d\d\d-\d\d-\d\d)(\D|$)/i', $version, $m)) {
            return $m[2];
        }
        return 0;
    }

    /**
     * Recursive delete
     *
     * @author Jon Hassall
     * @link   http://de.php.net/manual/en/function.unlink.php#87045
     */
    protected function recursiveDelete($dir)
    {
        if (!$dh = @opendir($dir)) {
            return false;
        }
        while (false !== ($obj = readdir($dh))) {
            if ($obj == '.' || $obj == '..') continue;

            if (!@unlink($dir . '/' . $obj)) {
                $this->recursiveDelete($dir . '/' . $obj);
            }
        }
        closedir($dh);
        return @rmdir($dir);
    }

    /**
     * Log a message
     *
     * @param string ...$level , $msg
     */
    protected function log()
    {
        $args = func_get_args();
        $level = array_shift($args);
        $msg = array_shift($args);
        $msg = vsprintf($msg, $args);
        if ($this->logger) $this->logger->log($level, $msg);
    }

    // endregion
}
