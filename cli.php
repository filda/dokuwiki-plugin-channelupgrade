<?php

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols

use splitbrain\phpcli\Options;

require_once __DIR__ . '/myvendor/autoload.php';

/**
 * DokuWiki Plugin channelupgrade (CLI Component)
 *
 * @license GPL 2 http://www.gnu.org/licenses/gpl-2.0.html
 * @author  Andreas Gohr <andi@splitbrain.org>
 */
class cli_plugin_channelupgrade extends DokuWiki_CLI_Plugin
{
    protected $logdefault = 'notice';
    protected $helper;

    /**
     * initialize
     */
    public function __construct()
    {
        parent::__construct();
        $this->helper = new helper_plugin_channelupgrade();
        $this->helper->setLogger($this);
    }

    /** @inheritDoc */
    protected function setup(Options $options)
    {
        $options->setHelp(
            'This tool will upgrade your wiki to the newest release. It will automatically check file permissions ' .
            'and download the required tarball. Internet access is required.'
        );
        $options->registerArgument('check|run', 'Either only check if an update can be done or do it', 'true');
        $options->registerOption('ignoreversions', 'Ignore the version check results and continue anyway', 'i');
        $options->registerOption(
            'channel',
            'The release channel to upgrade from, default: the preselected one',
            'c',
            'name'
        );
        $options->registerOption('release', 'The release (tag) to install, default: the newest one', 'r', 'tag');
        $options->registerOption(
            'archive',
            'Install this local .tgz instead of a release of a channel, without the version check',
            'a',
            'file'
        );
    }

    /** @inheritDoc */
    protected function main(Options $options)
    {
        $arguments = $options->getArgs();
        if ($arguments[0] === 'check') {
            $dryrun = true;
        } elseif ($arguments[0] === 'run') {
            $dryrun = false;
        } else {
            $this->fatal('Unknown command');
        }

        $archive = (string)$options->getOpt('archive', '');
        if ($archive !== '') {
            $this->helper->useArchive($archive) || $this->fatal('Upgrade aborted');
        } else {
            $this->helper->selectChannel((string)$options->getOpt('channel', '')) || $this->fatal('Upgrade aborted');
            $checked = $this->helper->checkVersions((string)$options->getOpt('release', ''));
            if (!$checked && !$options->getOpt('ignoreversions')) {
                $this->fatal('Upgrade aborted');
            }
            if ($this->helper->downgrade && !$options->getOpt('ignoreversions')) {
                $this->fatal('This is a downgrade, confirm it with --ignoreversions');
            }
            $this->helper->downloadTarball() || $this->fatal('Upgrade aborted');
        }
        $this->helper->extractTarball() || $this->fatal('Upgrade aborted');
        $this->helper->checkPermissions() || $this->fatal('Upgrade aborted');
        if (!$dryrun) {
            if ($this->helper->broken && !$options->getOpt('ignoreversions')) {
                $this->fatal('Extensions are broken or missing after the upgrade, confirm with --ignoreversions');
            }
            $this->helper->copyFiles() || $this->fatal('Upgrade aborted');
            $this->helper->deleteObsoleteFiles() || $this->fatal('Upgrade aborted');
        }
        $this->helper->cleanUp();
    }

    /** @inheritDoc */
    public function log($level, $message, array $context = array())
    {
        // Log messages are HTML formatted, we need to clean them for console
        $message = strip_tags($message);
        $message = htmlspecialchars_decode($message);
        $message = preg_replace('/\s+/', ' ', $message);
        parent::log($level, $message, $context);
    }
}

// run the script ourselves if called directly
if (basename($_SERVER['SCRIPT_NAME']) == 'cli.php') {
    $cli = new cli_plugin_channelupgrade();
    $cli->run();
}
