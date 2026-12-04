<?php
/**
 * phpBB Gallery - ACP Core Extension [German Translation]
 *
 * @package   phpbbgallery/core
 * @author    satanasov
 * @author    Leinad4Mind
 * @copyright 2014- satanasov, 2018- Leinad4Mind
 * @license   GPL-2.0-only
 * @translator franki <https://dieahnen.de/ahnenforum/>
 */

/**
 * DO NOT CHANGE
 */
if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = [];
}

// Adding the permissions
$lang = array_merge($lang, array(
	'ACL_A_GALLERY_MANAGE'		=> 'Kann die Einstellungen der phpBB Gallery ändern',
	'ACL_A_GALLERY_ALBUMS'		=> 'Kann Alben und Berechtigungen hinzufügen oder ändern',
	'ACL_A_GALLERY_CLEANUP'	=> 'Kann die phpBB Gallery bereinigen',
));
