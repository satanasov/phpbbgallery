<?php
/**
 * phpBB Gallery - Core Extension
 *
 * @package   phpbbgallery/core
 * @author    Leinad4Mind
 * @copyright 2026 Leinad4Mind
 * @license   GPL-2.0-only
 */

namespace phpbbgallery\core\migrations;

use phpbb\db\migration\migration;

/**
 * Deleting an album in the UCP or the ACP used to leave the comments, ratings, reports and
 * subscriptions of its images behind. Members saw them as empty rows in their subscriptions.
 * This removes the rows that point to an image or an album that no longer exists.
 */
class remove_rows_of_deleted_images extends migration
{
	static public function depends_on()
	{
		return array('\phpbbgallery\core\migrations\hide_personal_album_profile_field');
	}

	public function update_data()
	{
		return array(
			array('custom', array(array($this, 'remove_rows'))),
		);
	}

	public function remove_rows()
	{
		$images_table = $this->table_prefix . 'gallery_images';
		$albums_table = $this->table_prefix . 'gallery_albums';

		$queries = array(
			'DELETE FROM ' . $this->table_prefix . 'gallery_comments
				WHERE comment_image_id NOT IN (SELECT image_id FROM ' . $images_table . ')',
			'DELETE FROM ' . $this->table_prefix . 'gallery_rates
				WHERE rate_image_id NOT IN (SELECT image_id FROM ' . $images_table . ')',
			'DELETE FROM ' . $this->table_prefix . 'gallery_reports
				WHERE report_image_id NOT IN (SELECT image_id FROM ' . $images_table . ')',
			'DELETE FROM ' . $this->table_prefix . 'gallery_watch
				WHERE image_id > 0
					AND image_id NOT IN (SELECT image_id FROM ' . $images_table . ')',
			'DELETE FROM ' . $this->table_prefix . 'gallery_watch
				WHERE album_id > 0
					AND album_id NOT IN (SELECT album_id FROM ' . $albums_table . ')',
		);

		foreach ($queries as $sql)
		{
			$this->db->sql_query($sql);
		}
	}
}
