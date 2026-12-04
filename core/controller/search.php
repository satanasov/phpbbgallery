<?php
/**
 * phpBB Gallery - Core Extension
 *
 * @package   phpbbgallery/core
 * @author    satanasov
 * @author    Leinad4Mind
 * @copyright 2014- satanasov, 2018- Leinad4Mind
 * @license   GPL-2.0-only
 */

namespace phpbbgallery\core\controller;

class search
{
	/* @var \phpbb\auth\auth */
	protected $auth;

	/* @var \phpbb\config\config */
	protected $config;

	/* @var \phpbb\db\driver\driver */
	protected $db;

	/** @var \phpbb\pagination  */
	protected $pagination;

	/* @var \phpbb\request\request */
	protected $request;

	/* @var \phpbb\template\template */
	protected $template;

	/* @var \phpbb\user */
	protected $user;

	/** @var \phpbb\language\language  */
	protected $language;

	/* @var \phpbb\controller\helper */
	protected $helper;

	/* @var \phpbbgallery\core\album\display */
	protected $display;

	/** @var \phpbbgallery\core\config  */
	protected $gallery_config;

	/** @var \phpbbgallery\core\auth\auth  */
	protected $gallery_auth;

	/** @var \phpbbgallery\core\album\album  */
	protected $album;

	/** @var \phpbbgallery\core\image\image  */
	protected $image;

	/** @var \phpbbgallery\core\url  */
	protected $url;

	/** @var \phpbbgallery\core\search  */
	protected $gallery_search;

	/** @var   */
	protected $images_table;

	/** @var   */
	protected $albums_table;

	/** @var   */
	protected $comments_table;

	/* @var string */
	protected $root_path;

	/* @var string */
	protected $php_ext;

	/**
	 * Constructor
	 *
	 * @param \phpbb\auth\auth                                          $auth      Auth object
	 * @param \phpbb\config\config                                      $config    Config object
	 * @param \phpbb\db\driver\driver|\phpbb\db\driver\driver_interface $db        Database object
	 * @param \phpbb\pagination                                         $pagination
	 * @param \phpbb\request\request                                    $request   Request object
	 * @param \phpbb\template\template                                  $template  Template object
	 * @param \phpbb\user                                               $user      User object
	 * @param \phpbb\language\language                                  $language
	 * @param \phpbb\controller\helper                                  $helper    Controller helper object
	 * @param \phpbbgallery\core\album\display                          $display   Albums display object
	 * @param \phpbbgallery\core\config                                 $gallery_config
	 * @param \phpbbgallery\core\auth\auth                              $gallery_auth
	 * @param \phpbbgallery\core\album\album                            $album
	 * @param \phpbbgallery\core\image\image                            $image
	 * @param \phpbbgallery\core\url                                    $url
	 * @param \phpbbgallery\core\search                                 $gallery_search
	 * @param                                                           $images_table
	 * @param                                                           $albums_table
	 * @param                                                           $comments_table
	 * @param string                                                    $root_path Root path
	 * @param string                                                    $php_ext   php file extension
	 */
	public function __construct(\phpbb\auth\auth $auth, \phpbb\config\config $config, \phpbb\db\driver\driver_interface $db,
		\phpbb\pagination $pagination, \phpbb\request\request $request,
		\phpbb\template\template $template, \phpbb\user $user, \phpbb\language\language $language, \phpbb\controller\helper $helper,
		\phpbbgallery\core\album\display $display, \phpbbgallery\core\config $gallery_config,
		\phpbbgallery\core\auth\auth $gallery_auth, \phpbbgallery\core\album\album $album, \phpbbgallery\core\image\image $image,
		\phpbbgallery\core\url $url, \phpbbgallery\core\search $gallery_search,
		$images_table, $albums_table, $comments_table, $root_path, $php_ext)
	{
		$this->auth = $auth;
		$this->config = $config;
		$this->db = $db;
		$this->pagination = $pagination;
		$this->request = $request;
		$this->template = $template;
		$this->user = $user;
		$this->language = $language;
		$this->helper = $helper;
		$this->display = $display;
		$this->gallery_config = $gallery_config;
		$this->gallery_auth = $gallery_auth;
		$this->album = $album;
		$this->image = $image;
		$this->url = $url;
		$this->gallery_search = $gallery_search;
		$this->images_table = $images_table;
		$this->albums_table = $albums_table;
		$this->comments_table = $comments_table;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
	}

	/**
	 * Index Controller
	 *    Route: gallery/search/{page}
	 *
	 * @param int $page
	 * @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	 */

	public function base($page = 1)
	{
		$search_id		= $this->request->variable('search_id', '');
		$image_id		= $this->request->variable('image_id', 0);

		$submit			= $this->request->variable('submit', false);
		$keywords		= utf8_normalize_nfc($this->request->variable('keywords', '', true));
		$add_keywords	= utf8_normalize_nfc($this->request->variable('add_keywords', '', true));
		$username		= $this->request->variable('username', '', true);
		$user_id			= $this->request->variable('user_id', array(0));
		$search_terms	= $this->request->variable('terms', 'all');
		$search_album	= $this->request->variable('aid', array(0));
		$search_child	= $this->request->variable('sc', true);
		$search_fields	= $this->request->variable('sf', 'all');
		$sort_days		= $this->request->variable('st', 0);
		$sort_key		= $this->request->variable('sk', 't');
		$sort_dir		= $this->request->variable('sd', 'd');
		$filtered		= $this->request->variable('filtered', false);

		$start 			= ($page - 1) * $this->gallery_config->get('items_per_page');
		if ($filtered)
		{
			$submit = true;
		}
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}

		/**
		* Build the sort options
		*/
		$limit_days = array(0 => $this->language->lang('ALL_IMAGES'), 1 => $this->language->lang('1_DAY'), 7 => $this->language->lang('7_DAYS'), 14 => $this->language->lang('2_WEEKS'), 30 => $this->language->lang('1_MONTH'), 90 => $this->language->lang('3_MONTHS'), 180 => $this->language->lang('6_MONTHS'), 365 => $this->language->lang('1_YEAR'));
		$sort_by_text = array('t' => $this->language->lang('TIME'), 'n' => $this->language->lang('IMAGE_NAME'), 'u' => $this->language->lang('SORT_USERNAME'), 'vc' => $this->language->lang('GALLERY_VIEWS'));
		$sort_by_sql = array('t' => 'image_time', 'n' => 'image_name_clean', 'u' => 'image_username_clean', 'vc' => 'image_view_count');

		if ($this->gallery_config->get('allow_rates'))
		{
			$sort_by_text['ra'] = $this->language->lang('RATING');
			$sort_by_sql['ra'] = 'image_rate_points';//@todo: (phpbb_gallery_contest::$mode == phpbb_gallery_contest::MODE_SUM) ? 'image_rate_points' : 'image_rate_avg';
			$sort_by_text['r'] = $this->language->lang('RATES_COUNT');
			$sort_by_sql['r'] = 'image_rates';
		}
		if ($this->gallery_config->get('allow_comments'))
		{
			$sort_by_text['c'] = $this->language->lang('COMMENTS');
			$sort_by_sql['c'] = 'image_comments';
			$sort_by_text['lc'] = $this->language->lang('NEW_COMMENT');
			$sort_by_sql['lc'] = 'image_last_comment';
		}
		if (!isset($sort_by_sql[$sort_key]))
		{
			$sort_key = 't';
		}
		if (!in_array($sort_dir, array('a', 'd'), true))
		{
			$sort_dir = 'd';
		}
		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);

		$s_limit_days = $s_sort_key = $s_sort_dir = $u_sort_param = '';
		gen_sort_selects($limit_days, $sort_by_text, $sort_days, $sort_key, $sort_dir, $s_limit_days, $s_sort_key, $s_sort_dir, $u_sort_param);
		$sql_order = $sort_by_sql[$sort_key] . ' ' . (($sort_dir == 'd') ? 'DESC' : 'ASC');

		// We will build SQL array and then build query (easily change count with rq)
		$sql_array = $sql_where = array();
		$sql_array['FROM'] = array(
			$this->images_table => 'i',
		);
		if ($keywords || $username || $user_id || $search_id || $submit)
		{
			$user_id_ary = array();
			// Let's resolve username to user id ... or array of them.
			if ($username)
			{
				if ((strpos($username, '*') !== false) && (utf8_strlen(str_replace(array('*', '%'), '', $username)) < $this->config['min_search_author_chars']))
				{
					trigger_error(sprintf($this->language->lang('TOO_FEW_AUTHOR_CHARS'), $this->config['min_search_author_chars']));
				}
				$username_parsed = (strpos($username, '*') !== false) ? ' username_clean ' . $this->db->sql_like_expression(str_replace('*', $this->db->get_any_char(), utf8_clean_string($this->db->sql_escape($username)))) : ' username_clean = \'' . $this->db->sql_escape(utf8_clean_string($username)) .'\'';
				$sql = 'SELECT user_id
					FROM ' . USERS_TABLE . '
					WHERE ' . $username_parsed . '
					AND user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')';
				$result = $this->db->sql_query_limit($sql, 100);

				while ($row = $this->db->sql_fetchrow($result))
				{
					$user_id_ary[] = (int) $row['user_id'];
				}
				$this->db->sql_freeresult($result);

				$user_id_ary[] = (int) ANONYMOUS;
				$user_id = $user_id_ary;
			}

			if (!empty($user_id))
			{
				$sql_where[] =  $this->db->sql_in_set('i.image_user_id', $user_id);
				// A search by member would name the uploaders of a running contest.
				$sql_where[] = 'i.image_contest = ' . (int) \phpbbgallery\core\block::NO_CONTEST;
			}
			// if we search in an existing search result just add the additional keywords. But we need to use "all search terms"-mode
			// so we can keep the old keywords in their old mode, but add the new ones as required words
			if ($add_keywords)
			{
				if ($search_terms == 'all')
				{
					$keywords .= ' ' . $add_keywords;
				}
				else
				{
					$search_terms = 'all';
					$keywords = preg_replace('#\s+#u', ' |', $keywords) . ' ' .$add_keywords;
				}
			}
			$keywords_ary = ($keywords) ? explode(' ', $keywords) : array();

			// pre-made searches
			$sql = $field = $l_search_title = $search_results = '';

			$total_match_count = 0;
			$sql_limit = 0;

			$search_query = '';
			$matches = array('i.image_name', 'i.image_desc');

			if (is_array($keywords_ary) && !sizeof($keywords_ary) && is_array($user_id_ary) && !sizeof($user_id_ary))
			{
				trigger_error('NO_SEARCH_RESULTS');
			}
			$matches = array('i.image_name', 'i.image_desc');

			foreach ($keywords_ary as $word)
			{
				$match_search_query = '';
				foreach ($matches as $match)
				{
					$match_search_query .= (($match_search_query) ? ' OR ' : '') . 'LOWER('. $match . ') ';
					$match_search_query .= $this->db->sql_like_expression(str_replace('*', $this->db->get_any_char(), $this->db->get_any_char() . mb_strtolower($word) . $this->db->get_any_char()));
				}
				$search_query .= ((!$search_query) ? '' : (($search_terms == 'all') ? ' AND ' : ' OR ')) . '(' . $match_search_query . ')';
			}
			$sql_where[] = $search_query;

			$view_album_ids = array_values(array_diff(array_map('intval', $this->gallery_auth->acl_album_ids('i_view')), $this->gallery_auth->get_exclude_zebra()));
			$requested_album_ids = array_filter(array_map('intval', $search_album));
			$search_album = empty($requested_album_ids) ? $view_album_ids : array_values(array_intersect($requested_album_ids, $view_album_ids));
			$sql_where[] = $this->db->sql_in_set('i.image_album_id', $search_album, false, true);
			$sql_where[] = 'i.image_status <> ' . (int) \phpbbgallery\core\block::STATUS_UNAPPROVED;
			$sql_where[] = 'i.image_status <> ' . (int) \phpbbgallery\core\block::STATUS_ORPHAN;
			$sql_array['WHERE'] = implode(' and ', array_filter($sql_where));
			$sql_array['SELECT'] = 'COUNT(i.image_id) as count';

			$sql = $this->db->sql_build_query('SELECT', $sql_array);
			$result = $this->db->sql_query($sql);
			$row = $this->db->sql_fetchrow($result);
			$search_count = $row['count'];
			//var_dump($sql);
			$this->db->sql_freeresult($result);
			if ($search_count == 0)
			{
				trigger_error('NO_SEARCH_RESULTS');
			}
			$sql_array['SELECT'] = 'i.*, a.album_name, a.album_status, a.album_user_id, a.album_id';
			$sql_array['LEFT_JOIN']	= array(
				array(
					'FROM'		=> array($this->albums_table => 'a'),
					'ON'		=> 'a.album_id = i.image_album_id',
				)
			);
			$sql_array['ORDER_BY'] = $sql_order;

			$sql = $this->db->sql_build_query('SELECT', $sql_array);
			$result = $this->db->sql_query_limit($sql, $this->gallery_config->get('items_per_page'), $start);
			$rowset = array();
			while ($row = $this->db->sql_fetchrow($result))
			{
				$rowset[] = $row;
			}
			$this->db->sql_freeresult($result);
			$this->template->assign_block_vars('imageblock', array(
				'BLOCK_NAME'	=> '',
				'U_BLOCK'	=> $this->helper->route('phpbbgallery_core_search'),
			));

			$show_options = $this->gallery_config->get('search_display');
			$thumbnail_link = $this->gallery_config->get('link_thumbnail');
			$imagename_link = $this->gallery_config->get('link_image_name');
			foreach ($rowset as $row)
			{
				$this->image->assign_block('imageblock.image', $row, $show_options, $thumbnail_link, $imagename_link);
			}
			$current_page = $page*$this->gallery_config->get('items_per_page');
			$this->pagination->generate_template_pagination(array(
				'routes' => array(
					'phpbbgallery_core_search',
					'phpbbgallery_core_search_page',
				),
				'params' => array(
					'keywords'	=> $keywords,
					'username'	=> $username,
					'user_id'	=> $user_id,
					'terms'		=> $search_terms,
					'aid'			=> $search_album,
					'sc'			=> $search_child,
					'sf'			=> $search_fields,
					'st'			=> $sort_days,
					'sk'			=> $sort_key,
					'sd'			=> $sort_dir,
					'filtered'	=> true
				),
			), 'pagination', 'page', $search_count, $this->gallery_config->get('items_per_page'), $current_page - 1);

			$this->template->assign_vars(array(
				'SEARCH_MATCHES'	=> $this->language->lang('FOUND_SEARCH_MATCHES', $search_count),
			));
			return $this->helper->render('gallery/search_results.html', $this->language->lang('GALLERY'));
		}
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));

		$s_albums = $this->album->get_albumbox(false, false, false, 'i_view' /*'a_search'*/);
		$s_hidden_fields = array();
		$this->template->assign_vars(array(
			'S_SEARCH_ACTION'		=> $this->helper->route('phpbbgallery_core_search'), // We force no ?sid= appending by using 0
			'S_HIDDEN_FIELDS'		=> build_hidden_fields($s_hidden_fields),
			'S_ALBUM_OPTIONS'		=> $s_albums,
			'S_SELECT_SORT_DIR'		=> $s_sort_dir,
			'S_SELECT_SORT_KEY'		=> $s_sort_key,
			'S_SELECT_SORT_DAYS'	=> $s_limit_days,
			'S_IN_SEARCH'			=> true,
		));
		return $this->helper->render('gallery/search_body.html', $this->language->lang('GALLERY'));
	}

	/**
	* Index Controller
	*	Route: gallery/search/random
	*
	* @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	*/
	public function random()
	{
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}
		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('GALLERY'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_index'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH_RANDOM'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search_random'),
		));

		$this->gallery_search->random($this->gallery_config->get('items_per_page'));

		return $this->helper->render('gallery/search_random.html', $this->language->lang('GALLERY'));
	}

	/**
	 * Index Controller
	 *    Route: gallery/search/recent/{page}
	 *
	 * @param $page
	 * @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	 */
	public function recent($page)
	{
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}

		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('GALLERY'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_index'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH_RECENT'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search_recent'),
		));

		$limit = $this->gallery_config->get('items_per_page');
		$start = ($page - 1) * $limit;
		$image_counter = $this->gallery_search->recent_count();

		$this->gallery_search->recent($limit, $start);

		return $this->helper->render('gallery/search_recent.html', $this->language->lang('GALLERY'));
	}

	/**
	 * Index Controller
	 *    Route: gallery/search/commented/{page}
	 *
	 * @param $page
	 * @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	 */
	public function recent_comments($page)
	{
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}

		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('GALLERY'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_index'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH_RECENT_COMMENTS'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search_commented'),
		));

		$limit = $this->gallery_config->get('items_per_page');
		$start = ($page - 1) * $limit;

		$this->gallery_search->recent_comments($limit, $start);

		return $this->helper->render('gallery/search_results.html', $this->language->lang('GALLERY'));
	}

	/**
	 * Index Controller
	 *    Route: gallery/search/self/{page}
	 *
	 * @param $page
	 * @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	 */
	public function ego_search($page)
	{
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}

		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('GALLERY'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_index'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH_USER_IMAGES_OF', $this->user->data['username']),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search_egosearch'),
		));

		$limit = $this->gallery_config->get('items_per_page');
		$start = ($page - 1) * $limit;

		$this->gallery_search->recent($limit, $start, $this->user->data['user_id']);

		return $this->helper->render('gallery/search_results.html', $this->language->lang('GALLERY'));
	}

	/**
	 * Index Controller
	 *    Route: gallery/search/toprated/{page}
	 *
	 * @param $page
	 * @return \Symfony\Component\HttpFoundation\Response A Symfony Response object
	 */
	public function toprated($page)
	{
		$this->language->add_lang(array('gallery'), 'phpbbgallery/core');
		$this->language->add_lang('search');

		// Is user able to search? Has search been disabled?
		if (!$this->auth->acl_get('u_search') || !$this->config['load_search'])
		{
			$this->template->assign_var('S_NO_SEARCH', true);
			trigger_error('NO_SEARCH');
		}

		$this->gallery_auth->load_user_permissions($this->user->data['user_id']);
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('GALLERY'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_index'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search'),
		));
		$this->template->assign_block_vars('navlinks', array(
			'FORUM_NAME'	=> $this->language->lang('SEARCH_TOPRATED'),
			'U_VIEW_FORUM'	=> $this->helper->route('phpbbgallery_core_search_egosearch'),
		));

		$limit = $this->gallery_config->get('items_per_page');
		$start = ($page - 1) * $limit;

		$this->gallery_search->rating($limit, $start);

		return $this->helper->render('gallery/search_results.html', $this->language->lang('GALLERY'));
	}
}
