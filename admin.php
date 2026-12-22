<?php

/**
 * DokuWiki Plugin channelupgrade (Admin Component)
 *
 * @license GPL 2 http://www.gnu.org/licenses/gpl-2.0.html
 * @author  Andreas Gohr <andi@splitbrain.org>
 */

require_once __DIR__ . '/myvendor/autoload.php';

class admin_plugin_channelupgrade extends DokuWiki_Admin_Plugin
{
    protected $haderrors = false;

    /** @var helper_plugin_channelupgrade */
    protected $helper;

    /**
     * initialize helper
     */
    public function __construct()
    {
        $this->helper = plugin_load('helper', 'channelupgrade');
        $this->helper->setLogger($this);
    }

    /** @inheritDoc */
    public function getMenuSort()
    {
        return 555;
    }

    /** @inheritDoc */
    public function handle()
    {
        // the final step only shows a message and cleans up; its token was made by the old core,
        // and DokuWiki NG computes tokens differently from upstream (sha256 instead of md5)
        $done = isset($_REQUEST['step']['done']);
        if (!empty($_REQUEST['step']) && !$done && !checkSecurityToken()) {
            unset($_REQUEST['step']);
        }
    }

    public function html()
    {
        $abrt = false;
        $next = false;
        $ok = true;

        echo '<h1>' . $this->getLang('menu') . '</h1>';

        echo '<div id="plugin__channelupgrade">';
        // enable auto scroll
        ?>
        <script type="text/javascript">
            var plugin_channelupgrade = window.setInterval(function () {
                var obj = document.getElementById('plugin__channelupgrade');
                if (obj) obj.scrollTop = obj.scrollHeight;
            }, 25);
        </script>
        <?php

        // handle current step
        $this->nextStep($abrt, $next, $ok);

        // disable auto scroll
        ?>
        <script type="text/javascript">
            window.setTimeout(function () {
                window.clearInterval(plugin_channelupgrade);
            }, 50);
        </script>
        <?php
        echo '</div>';

        $careful = '';
        if (!$ok) {
            echo '<div id="plugin__channelupgrade_careful">' . $this->getLang('careful') . '</div>';
            $careful = 'careful';
        }

        $action = script();
        echo '<form action="' . $action . '" method="post" id="plugin__channelupgrade_form">';
        echo '<input type="hidden" name="do" value="admin" />';
        echo '<input type="hidden" name="page" value="channelupgrade" />';
        echo '<input type="hidden" name="sectok" value="' . getSecurityToken() . '" />';
        if ($next == 'version') {
            $this->displayChannelSelect();
        }
        if ($next == 'download' && $this->helper->release) {
            $this->displayReleaseSelect();
        }
        if ($next == 'upgrade' && $this->helper->broken) {
            echo '<div class="choice confirm"><label>' .
                '<input type="checkbox" name="broken" value="1" required="required" /> ' .
                $this->getLang('broken_confirm') . '</label></div>';
        }
        if ($next) {
            echo '<button type="submit"
                          name="step[' . $next . ']"
                          value="1"
                          class="button continue ' . $careful . '">' .
                $this->getLang('btn_continue') .
                ' ➡</button>';
        }
        if ($abrt) {
            echo '<button type="submit"
                          name="step[cancel]"
                          value="1"
                          formnovalidate="formnovalidate"
                          class="button abort">✖ ' .
                $this->getLang('btn_abort') .
                '</button>';
        }
        echo '</form>';

        $this->displayProgressBar($next);
    }

    /**
     * Display the choice of the channel to upgrade from
     */
    private function displayChannelSelect()
    {
        $preselected = $this->getConf('channel');
        echo '<div class="choice"><label>' . $this->getLang('channel') . ' <select name="channel">';
        foreach ($this->helper->getChannels() as $name => $channel) {
            echo '<option value="' . hsc($name) . '"' . ($name === $preselected ? ' selected="selected"' : '') . '>' .
                hsc("$name ({$channel->repo})") . '</option>';
        }
        echo '</select></label></div>';
    }

    /**
     * Display the releases of the channel to check another one, and the downgrade confirmation
     */
    private function displayReleaseSelect()
    {
        echo '<input type="hidden" name="channel" value="' . hsc($this->helper->getChannel()->name) . '" />';
        echo '<div class="choice"><label>' . $this->getLang('release') . ' <select name="release">';
        foreach ($this->helper->releases as $release) {
            $selected = $release['tag'] === $this->helper->release['tag'] ? ' selected="selected"' : '';
            echo '<option value="' . hsc($release['tag']) . '"' . $selected . '>' .
                hsc(trim($release['name'] . ' ' . substr($release['published'], 0, 10))) . '</option>';
        }
        echo '</select></label> ';
        echo '<button type="submit" name="step[version]" value="1" class="button" formnovalidate="formnovalidate">' .
            $this->getLang('btn_recheck') . '</button></div>';
        if ($this->helper->downgrade) {
            echo '<div class="choice confirm"><label>' .
                '<input type="checkbox" name="downgrade" value="1" required="required" /> ' .
                $this->getLang('downgrade_confirm') . '</label></div>';
        }
    }

    /**
     * Display a progress bar of all steps
     *
     * @param string $next the next step
     */
    private function displayProgressBar($next)
    {
        $steps = ['version', 'download', 'unpack', 'check', 'upgrade'];
        $active = true;
        $count = 0;

        echo '<div id="plugin__channelupgrade_meter"><ol>';
        foreach ($steps as $step) {
            $count++;
            if ($step == $next) $active = false;
            if ($active) {
                echo '<li class="active">';
                echo '<span class="step">✔</span>';
            } else {
                echo '<li>';
                echo '<span class="step">' . $count . '</span>';
            }

            echo '<span class="stage">' . $this->getLang('step_' . $step) . '</span>';
            echo '</li>';
        }
        echo '</ol></div>';
    }

    /**
     * Decides the current step and executes it
     *
     * @param bool $abrt
     * @param bool $next
     * @param bool $ok
     */
    private function nextStep(&$abrt, &$next, &$ok)
    {

        if (isset($_REQUEST['step']) && is_array($_REQUEST['step'])) {
            $keys = array_keys($_REQUEST['step']);
            $step = array_shift($keys);
        } else {
            $step = '';
        }

        if ($step == 'cancel' || $step == 'done') {
            $ok = $this->helper->cleanup();
            if ($step == 'cancel') $step = '';
        }

        if ($step) {
            $abrt = true;
            $next = false;
            if ($step == 'version') {
                global $INPUT;
                $ok = $this->helper->selectChannel($INPUT->str('channel')) &&
                    $this->helper->checkVersions($INPUT->str('release'));
                $next = 'download';
            } elseif ($step == 'done') {
                echo $this->locale_xhtml('final');
                $next = '';
                $abrt = '';
            } elseif (!file_exists($this->helper->tgzfile)) {
                global $INPUT;
                if ($this->helper->isDowngradePending() && !$INPUT->bool('downgrade')) {
                    $this->log('error', $this->getLang('downgrade_missing'));
                    $ok = false;
                } elseif ($ok = $this->helper->downloadTarball()) {
                    $next = 'unpack';
                }
            } elseif (!is_dir($this->helper->tgzdir)) {
                if ($ok = $this->helper->extractTarball()) $next = 'check';
            } elseif ($step != 'upgrade') {
                if ($ok = $this->helper->checkPermissions()) $next = 'upgrade';
            } elseif ($step == 'upgrade') {
                global $INPUT;
                if ($this->helper->isBrokenPending() && !$INPUT->bool('broken')) {
                    $this->log('error', $this->getLang('broken_missing'));
                    $ok = false;
                } elseif ($ok = $this->helper->copyFiles()) {
                    $ok = $this->helper->deleteObsoleteFiles();
                    $this->helper->cleanup();
                    $next = 'done';
                    $abrt = '';
                }
            } else {
                echo 'uhm. what happened? where am I? This should not happen';
            }
        } else {
            # first time run, show intro
            echo $this->locale_xhtml('step0');
            $this->helper->cleanup(); // make sure we start clean
            $abrt = false;
            $next = 'version';
        }
    }

    /**
     * Print the given message and flush buffers
     *
     * @param string $level
     * @param string $message
     */
    public function log($level, $message)
    {
        echo '<div class="log-' . $level . '">' . $message . '</div>';
        flush();
        ob_flush();
    }
}
