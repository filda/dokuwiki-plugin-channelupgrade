<?php

/**
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 *
 * @author Petr Kajzar <petr.kajzar@lf1.cuni.cz>
 * @author Jaroslav Lichtblau <jlichtblau@seznam.cz>
 */
$lang['menu']                  = 'Wiki Upgrade (kanály)';
$lang['vs_php']                = 'Nová vydání DokuWiki potřebují PHP v minimální verzi %s, ale momentálně běží %s. Měli byste aktualizovat verzi PHP, než budete pokračovat!';
$lang['vs_tgzno']              = 'Nelze zjistit nejnovější verzi DokuWiki.';
$lang['vs_tgz']                = 'DokuWiki <b>%s</b> je dostupná ke stažení.';
$lang['vs_local']              = 'Momentálně používáte DokuWiki <b>%s</b>.';
$lang['vs_localno']            = 'Není jasné, jaká je vaše momentální verze. Doporučujeme aktualizovat ručně.';
$lang['vs_newer']              = 'Vypadá to, že vaše verze DokuWiki je ještě novější, než poslední dostupná stabilní verze. Aktualizaci tudíž nedoporučujeme.';
$lang['vs_same']               = 'Vaše běžící DokuWiki je již v aktuální verzi. Není třeba aktualizovat.';
$lang['vs_plugin']             = 'Je dostupný novější zásuvný modul pro upgrade (%s). Než budete pokračovat, měli byste jej aktualizovat.';
$lang['vs_channel']            = 'Kanál <b>%s</b> nabízí <b>%s</b>.';
$lang['vs_nochannel']          = 'Kanál vydání <b>%s</b> neexistuje, zkontrolujte kanály v nastavení.';
$lang['vs_norelease']          = 'Kanál <b>%s</b> nemá žádné vydání s archivem DokuWiki. %s';
$lang['vs_norelease_tag']      = 'V kanálu <b>%2$s</b> není vydání <b>%1$s</b> s archivem DokuWiki.';
$lang['vs_older']              = 'Používáte <b>%s</b>, takže přechod na starší <b>%s</b> je downgrade. Pro pokračování ho potvrďte.';
$lang['vs_ssl']                = 'Vypadá to, že vámi používané PHP nepodporuje SSL proudy, stahování potřebných dat nejspíš selže. Aktualizujte místo toho ručně.';
$lang['dl_from']               = 'Stahování archivu z %s…';
$lang['dl_archive']            = 'Použije se lokální archiv %s.';
$lang['dl_noarchive']          = 'Lokální archiv %s nelze přečíst.';
$lang['dl_fail']               = 'Stahování selhalo.';
$lang['dl_done']               = 'Stahování dokončeno (%s).';
$lang['pk_extract']            = 'Rozbalování archivu…';
$lang['pk_fail']               = 'Rozbalování selhalo.';
$lang['pk_done']               = 'Rozbalování dokončeno.';
$lang['pk_version']            = 'DokuWiki <b>%s</b> je připravena k instalaci. (Momentálně používáte <b>%s</b>.)';
$lang['ck_start']              = 'Ověřování práv souborů…';
$lang['ext_removed']           = 'Plugin <b>%s</b> v novém vydání není a bude smazán.';
$lang['ext_removed_auth']      = 'Wiki přihlašuje uživatele přes <b>%s</b>, který v novém vydání není a bude smazán. Po aktualizaci se nikdo nepřihlásí.';
$lang['ext_removed_template']  = 'Wiki používá šablonu <b>%s</b>, která v novém vydání není a bude smazána. Před aktualizací zvolte jinou.';
$lang['ext_broken']            = 'Rozšíření <b>%s</b> s novým vydáním nefunguje%s.';
$lang['ext_incompatible']      = 'Rozšíření <b>%s</b> není označené jako kompatibilní s novým vydáním%s.';
$lang['ext_untested']          = 'Rozšíření <b>%s</b> nebylo s novým vydáním otestované%s.';
$lang['ext_unknown']           = 'Rozšíření <b>%s</b> repozitář pluginů na dokuwiki.org nezná%s.';
$lang['ext_norepo']            = 'Nepodařilo se zeptat repozitáře pluginů na dokuwiki.org na nainstalovaná rozšíření. %s';
$lang['ext_confirm']           = 'Před aktualizací tyto chyby vyřešte, nebo potvrďte, že chcete aktualizovat i tak.';
$lang['ck_done']               = 'Do všech souborů lze zapisovat. Je možné aktualizovat.';
$lang['ck_fail']               = 'Do některých souborů nelze zapisovat. Automatická aktualizace není možná.';
$lang['cp_start']              = 'Aktualizace souborů…';
$lang['cp_done']               = 'Všechny soubory aktualizovány.';
$lang['cp_fail']               = 'Uff. Něco se nezdařilo. Radši to ověřte ručně.';
$lang['tv_noperm']             = '<code>%s</code> není zapisovatelný!';
$lang['tv_upd']                = '<code>%s</code> bude aktualizován.';
$lang['tv_nocopy']             = 'Nelze zkopírovat soubor <code>%s</code>!';
$lang['tv_nodir']              = 'Nelze vytvořit adresář <code>%s</code>!';
$lang['tv_done']               = 'aktualizován <code>%s</code>';
$lang['rm_done']               = 'Zastaralý <code>%s</code> smazán.';
$lang['rm_fail']               = 'Nelze smazat zastaralý <code>%s</code>. <b>Je třeba smazat ručně!</b>';
$lang['rm_nolist']             = 'Pro současnou verzi chybí seznam nainstalovaných souborů, o mazání proto rozhodne jen seznam zastaralých souborů nového vydání.';
$lang['rm_planned']            = '<code>%s</code> v novém vydání není a bude smazán.';
$lang['rm_modified']           = '<code>%s</code> v novém vydání není, ale po instalaci byl změněn, proto zůstane.';
$lang['rm_mismatch']           = 'Neshoda u zastaralého souboru <code>%s</code>. Zkontrolujte prosím ručně, zda by měl být soubor skutečně smazán.';
$lang['finish']                = 'Aktualizace proběhla. Užijte si svou novou DokuWiki';
$lang['channel']               = 'Aktualizovat z kanálu';
$lang['release']               = 'Vydání';
$lang['btn_recheck']           = 'Zkontrolovat toto vydání';
$lang['downgrade_confirm']     = 'Ano, přejít na starší verzi';
$lang['broken_confirm']        = 'Ano, aktualizovat i přes chyby v rozšířeních';
$lang['broken_missing']        = 'Aktualizace přes chyby v rozšířeních vyžaduje vaše potvrzení. Přerušte ji a začněte znovu.';
$lang['downgrade_missing']     = 'Přechod na starší verzi vyžaduje vaše potvrzení. Přerušte aktualizaci a zkontrolujte vydání znovu.';

$lang['btn_continue']          = 'Pokračovat';
$lang['btn_abort']             = 'Ukončit';
$lang['step_version']          = 'Zkontrolovat';
$lang['step_download']         = 'Stáhnout';
$lang['step_unpack']           = 'Rozbalit';
$lang['step_check']            = 'Ověřit';
$lang['step_upgrade']          = 'Instalovat';
$lang['careful']               = 'Došlo k chybám výše! <b>Nepokračujte!</b>';
