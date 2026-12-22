<?php
/**
 * English language file for upgrade plugin
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */

// menu entry for admin plugins
$lang['menu'] = 'Wiki Upgrade (channels)';

// custom language strings for the plugin
$lang['vs_php']     = 'New DokuWiki releases need at least PHP %s, but you\'re running %s. You should upgrade your PHP version before upgrading!';
$lang['vs_tgzno']   = 'Could not determine the newest version of DokuWiki.';
$lang['vs_tgz']     = 'DokuWiki <b>%s</b> is available for download.';
$lang['vs_local']   = 'You\'re currently running DokuWiki <b>%s</b>.';
$lang['vs_localno'] = 'It\'s not clear how old your currently running version is, manual upgrade is recommended.';
$lang['vs_newer']   = 'It seems your current DokuWiki is even newer than the latest stable release. Upgrade not recommended.';
$lang['vs_same']    = 'Your current DokuWiki is already up to date. No need for upgrading.';
$lang['vs_plugin']  = 'There is a newer upgrade plugin available (%s) you should update the plugin before continuing.';
$lang['vs_channel'] = 'Channel <b>%s</b> offers <b>%s</b>.';
$lang['vs_nochannel'] = 'There is no release channel <b>%s</b>, check the channels in the configuration.';
$lang['vs_norelease'] = 'Channel <b>%s</b> has no release with a DokuWiki archive. %s';
$lang['vs_norelease_tag'] = 'There is no release <b>%s</b> with a DokuWiki archive in channel <b>%s</b>.';
$lang['vs_older']   = 'You\'re running <b>%s</b>, so switching to the older <b>%s</b> is a downgrade. Confirm it to continue.';
$lang['vs_ssl']     = 'Your PHP seems not to support SSL streams, downloading the needed data will most likely fail. Upgrade manually instead.';

$lang['dl_from']    = 'Downloading archive from %s...';
$lang['dl_archive'] = 'Using the local archive %s.';
$lang['dl_noarchive'] = 'Cannot read the local archive %s.';
$lang['dl_fail']    = 'Download failed.';
$lang['dl_done']    = 'Download completed (%s).';
$lang['pk_extract'] = 'Unpacking archive...';
$lang['pk_fail']    = 'Unpacking failed.';
$lang['pk_done']    = 'Unpacking completed.';
$lang['pk_version'] = 'DokuWiki <b>%s</b> is ready to install (You\'re currently running <b>%s</b>).';
$lang['ck_start']   = 'Checking file permissions...';
$lang['ext_removed'] = 'Plugin <b>%s</b> is not part of the new release and will be deleted.';
$lang['ext_removed_auth'] = 'The wiki authenticates its users with <b>%s</b>, which is not part of the new release and will be deleted. Nobody will be able to log in after the upgrade.';
$lang['ext_removed_template'] = 'The wiki uses <b>%s</b>, which is not part of the new release and will be deleted. Choose another template before upgrading.';
$lang['ext_broken'] = 'Extension <b>%s</b> is broken with the new release%s.';
$lang['ext_incompatible'] = 'Extension <b>%s</b> is not marked compatible with the new release%s.';
$lang['ext_untested'] = 'Extension <b>%s</b> was not tested with the new release%s.';
$lang['ext_unknown'] = 'Extension <b>%s</b> is unknown to the plugin repository of dokuwiki.org%s.';
$lang['ext_norepo'] = 'Could not ask the plugin repository of dokuwiki.org about the installed extensions. %s';
$lang['ext_confirm'] = 'Solve these errors before upgrading, or confirm that you want to upgrade anyway.';
$lang['ck_done']    = 'All files are writable. Ready to upgrade.';
$lang['ck_fail']    = 'Some files aren\'t writable. Automatic upgrade not possible.';
$lang['cp_start']   = 'Updating files...';
$lang['cp_done']    = 'All files updated.';
$lang['cp_fail']    = 'Uh-Oh. Something went wrong. Better check manually.';
$lang['tv_noperm']  = '<code>%s</code> is not writable!';
$lang['tv_upd']     = '<code>%s</code> will be updated.';
$lang['tv_nocopy']  = 'Could not copy file <code>%s</code>!';
$lang['tv_nocopy']  = 'Could not remove existing file <code>%s</code> before overwriting!';
$lang['tv_nodir']   = 'Could not create directory <code>%s</code>!';
$lang['tv_done']    = 'updated <code>%s</code>';
$lang['rm_done']    = 'Deprecated <code>%s</code> deleted.';
$lang['rm_fail']    = 'Could not delete deprecated <code>%s</code>. <b>Please delete manually!</b>';
$lang['rm_nolist']  = 'There is no list of the installed files for the current version, so only the list of deprecated files of the new release decides what is deleted.';
$lang['rm_planned'] = '<code>%s</code> is not part of the new release and will be deleted.';
$lang['rm_modified'] = '<code>%s</code> is not part of the new release, but was changed after the installation and will be kept.';
$lang['rm_mismatch']= 'Case mismatch for deprecated file <code>%s</code>. Please check manually if file should really be deleted.';
$lang['finish']     = 'Upgrade completed. Enjoy your new DokuWiki';

$lang['channel'] = 'Upgrade from channel';
$lang['release'] = 'Release';
$lang['btn_recheck'] = 'Check this release';
$lang['downgrade_confirm'] = 'Yes, switch to the older version';
$lang['broken_confirm'] = 'Yes, upgrade despite the errors with extensions';
$lang['broken_missing'] = 'Upgrading despite the errors with extensions needs your confirmation. Abort and start again.';
$lang['downgrade_missing'] = 'Switching to an older version needs your confirmation. Abort and check the release again.';

$lang['btn_continue'] = 'Continue';
$lang['btn_abort']    = 'Abort';

$lang['step_version']  = 'Check';
$lang['step_download'] = 'Download';
$lang['step_unpack']   = 'Unpack';
$lang['step_check']    = 'Verify';
$lang['step_upgrade']  = 'Install';

$lang['careful'] = 'Errors above! You should <b>not</b> continue!';

//Setup VIM: ex: et ts=4 enc=utf-8 :
