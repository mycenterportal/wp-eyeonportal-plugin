<?php

// print array and variables for debugging 
function eyeon_debug($item = array(), $die = true, $display = true) {
	if( is_array($item) || is_object($item) ) {
		echo '<pre class="eyeon-debug" style="padding-left:180px;'.($display?'':'display:none').'">'; print_r($item); echo '</pre>';
	} else {
		echo '<div class="eyeon-debug" style="padding-left:180px;'.($display?'':'display:none').'">'.$item.'</div>';
	}
	
	if( $die ) {
		die();
	}
}

function mcp_getScriptOutput($path, $shortcode_atts = array(), $print = false) {
	ob_start();
	$mcd_settings = get_option(MCD_REDUX_OPT_NAME);

	if( is_readable($path) && $path ) {
		include $path;
	} else {
		return false;
	}

	if( $print == false ) {
		return ob_get_clean();
	} else {
		echo ob_get_clean();
	}
}

// get URL version by file last updated timestamp
function mcd_get_version($url) {
	$file = MCD_PLUGIN_PATH.$url;
	$version = is_file($file) ? filemtime($file) : time();
	return $version;
}

// return a url with url_version
function mcd_version_url($url) {
	$version_url = MCD_PLUGIN_URL.$url.'?v='.mcd_get_version($url);
	return $version_url;
}

function mcd_image_url($url = '') {
	if( is_file(MCD_PLUGIN_PATH.$url) ) {
		return mcd_version_url($url);
	}
	return MCD_PLUGIN_URL.'assets/img/blank.gif';
}

function mcd_api_data($url, $assoc = true) {
  global $mcd_settings;
  $url = API_BASE_URL.$url;
	$url .= (strpos($url, '?')?'&':'?').'time='.time();
	$args = array(
		'sslverify' => false,
    'headers' => array(
      'Cookie' => 'webAppApiToken='.$mcd_settings['api_access_token'],
      'Origin' => $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST']
    ),
	);
	$req = wp_remote_get( $url, $args );
	if ( is_wp_error( $req ) ) {
		return array(
			'status' => 0,
			'data'   => null,
			'error'  => $req->get_error_message(),
		);
	}

	$status = wp_remote_retrieve_response_code( $req );
	$body = wp_remote_retrieve_body( $req );
	// $assoc=false keeps JSON objects as objects so `{}` is not re-encoded as `[]`.
	$data = json_decode( $body, $assoc );
	return array(
		'status' => $status,
		'data' => $data,
		'error' => null,
	);
}

function mcd_api_post($url, $body = array()) {
  global $mcd_settings;
  $url = API_BASE_URL.$url;
  $args = array(
    'method' => 'POST',
    'timeout' => 90,
    'sslverify' => false,
    'headers' => array(
      'Content-Type' => 'application/json',
      'Cookie' => 'webAppApiToken='.$mcd_settings['api_access_token'],
      'Origin' => $_SERVER['REQUEST_SCHEME'].'://'.$_SERVER['HTTP_HOST']
    ),
    'body' => wp_json_encode($body),
  );
  $req = wp_remote_post( $url, $args );
  $status = wp_remote_retrieve_response_code( $req );
  $body_response = wp_remote_retrieve_body( $req );
  $data = json_decode( $body_response, true );
  return array(
    'status' => $status,
    'data' => $data
  );
}

function eyeon_get_center() {
	$response = mcd_api_data( MCD_API_CENTER );
  return $response['data'];
}

/**
 * Per-request memoized wrapper around eyeon_get_center().
 *
 * eyeon_get_center() performs an HTTP request on every call, so code that only
 * needs read access to the center (map version, id) should use this instead.
 */
function eyeon_get_center_cached() {
	static $center = null;
	static $loaded = false;

	if ( ! $loaded ) {
		$center = eyeon_get_center();
		$loaded = true;
	}

	return $center;
}

/**
 * Returns the center's map version (1 or 2) for this request, or null when the
 * center could not be loaded (so callers can avoid acting on bad data).
 */
function eyeon_get_map_version() {
	$center = eyeon_get_center_cached();

	if ( ! is_array( $center ) ) {
		return null;
	}

	return ( isset( $center['map_version'] ) && intval( $center['map_version'] ) === 2 ) ? 2 : 1;
}

function eyeon_get_api_error_message( $response ) {
	if ( ! empty( $response['error'] ) && is_string( $response['error'] ) ) {
		return $response['error'];
	}

	$data = ( isset( $response['data'] ) && is_array( $response['data'] ) ) ? $response['data'] : array();
	$message = '';
	foreach ( array( 'description', 'message', 'error' ) as $key ) {
		if ( ! empty( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
			$message = $data[ $key ];
			break;
		}
	}

	$status = isset( $response['status'] ) ? (int) $response['status'] : 0;
	if ( $message && $status > 0 ) {
		return sprintf( 'HTTP %d: %s', $status, $message );
	}
	if ( $message ) {
		return $message;
	}
	if ( $status > 0 ) {
		return sprintf( 'API request failed (HTTP %d).', $status );
	}

	return 'Could not reach the EyeOn API.';
}

function eyeon_get_api_token_environment( $token ) {
	if ( empty( $token ) || ! is_string( $token ) ) {
		return null;
	}

	if ( strpos( $token, 'dev_' ) === 0 ) {
		return 'dev';
	}

	if ( strpos( $token, 'stage_' ) === 0 ) {
		return 'stage';
	}

	if ( strpos( $token, 'prod_' ) === 0 ) {
		return 'prod';
	}

	return null;
}

function eyeon_get_api_token_environment_label( $token ) {
	switch ( eyeon_get_api_token_environment( $token ) ) {
		case 'prod':
			return 'Production';
		case 'stage':
			return 'Staging';
		case 'dev':
			return 'Development';
		default:
			return null;
	}
}

function eyeon_get_api_token_environment_badge_html( $token ) {
	$environment = eyeon_get_api_token_environment( $token );
	$label       = eyeon_get_api_token_environment_label( $token );

	if ( ! $environment || ! $label ) {
		return '';
	}

	return sprintf(
		'<span class="eyeon-env-badge eyeon-env-badge--%1$s">%2$s</span>',
		esc_attr( $environment ),
		esc_html( $label )
	);
}

function eyeon_is_chatbot_enabled() {
  $center = eyeon_get_center();
  return ! empty( $center['chatbot_enabled'] );
}

function mcd_get_file_content($file_path) {
	$output = '';
	$handle = @fopen($file_path, "r");
	if ($handle) {
		while (($buffer = fgets($handle, 4096)) !== false) {
			$output .= $buffer;
		}
		fclose($handle);
	}
	return $output;
}

function mcd_single_page_url($var) {
	$mcd_settings = get_option(MCD_REDUX_OPT_NAME);
	$url = get_site_url().'/';
	if( $var == 'mycenterdeal' ) {
		$url .= $mcd_settings['deals_single_page_slug'];
	} elseif( $var == 'mycenterstore' ) {
		$url .= $mcd_settings['stores_single_page_slug'];
	} elseif( $var == 'mycenterevent' ) {
		$url .= $mcd_settings['events_single_page_slug'];
	} elseif( $var == 'mycentercareer' ) {
		$url .= $mcd_settings['careers_single_page_slug'];
	} elseif( $var == 'mycenterblogpost' ) {
		$url .= $mcd_settings['blog_single_page_slug'];
	}
	$url .= '/';
	return $url;
}

function get_current_url() {
	return ($_SERVER['HTTPS']==='on'?'https':'http')."://".$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'];
}

function make_excerpt($post_content) {
	$text = strip_shortcodes( $post_content );
	$text = strip_tags( $text );
	// $text = apply_filters( 'the_content', $text );
	$text = str_replace(']]>', ']]&gt;', $text);
	$excerpt_length = apply_filters( 'excerpt_length', 20 );
	$excerpt_more = apply_filters( 'excerpt_more', ' ' . ' &hellip;' );
	$text = wp_trim_words( $text, $excerpt_length, $excerpt_more );
	return $text;
}

function mcd_likes_number_format($number) {
	$output = $number;
	if( $number/1000 >= 1 ) {
		$number = $number/1000;
		$round = ($number>=10 ? 0 : 1);
		$output = round($number, $round)."K";
	}
	if( $number/1000 >= 1 ) {
		$number = $number/1000;
		$round = ($number>=10 ? 0 : 1);
		$output = round($number, $round)."M";
	}
	if( $number/1000 >= 1 ) {
		$number = $number/1000;
		$round = ($number>=10 ? 0 : 1);
		$output = round($number, $round)."B";
	}
	return $output;
}

function mcd_include_js($name, $url, $in_footer = false) {
	wp_enqueue_script(
		'eyeon-'.$name,
		MCD_PLUGIN_URL.$url,
		array('jquery'),
		filemtime( MCD_PLUGIN_PATH.$url ),
		$in_footer
	);
}

function mcd_include_css($name, $url, $in_footer = false) {
	wp_enqueue_style(
		'eyeon-'.$name,
		MCD_PLUGIN_URL.$url,
		array(),
		filemtime( MCD_PLUGIN_PATH.$url )
	);
}

function mcd_search_result_types($default = false) {
	$all_types_default = array();
	$wp_types = array();

	$portal_types = array(
		'portal_stores' => 'Stores',
		'portal_deals' => 'Deals',
		'portal_events' => 'Events',
	);
	foreach ($portal_types as $key => $type) {
		$portal_types[$key] = $type.' - Portal';
		if( $default ) $all_types_default[$key] = true;
	}

	$args = array(
		'public' => true,
		'_builtin' => true,
	);
	$post_types = get_post_types($args, 'objects');
	foreach ($post_types as $key => $type) {
		$wp_types['wp_'.$key] = $type->label.' - Post type';
		if( $default ) $all_types_default['wp_'.$key] = false;
	}

	if( $default ) return $all_types_default;

	$all_types = array_merge($portal_types, $wp_types);
	return $all_types;
}

function mcd_current_theme_name() {
	$theme_name = wp_get_theme()->get('Name');
	$theme_name = strtolower($theme_name);
	$theme_name = str_replace(' ', '-', $theme_name);
	return $theme_name;
}

function eyeon_format_date($date) {
	if (empty($date)) {
		return '';
	}
	if ($date instanceof DateTimeInterface) {
		$utc = (clone $date)->setTimezone(new DateTimeZone('UTC'));
		return $utc->format('M j, Y');
	}
	$trimmed = trim((string) $date);
	if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
		$dt = DateTime::createFromFormat('!Y-m-d', $trimmed, new DateTimeZone('UTC'));
		return $dt ? $dt->format('M j, Y') : $trimmed;
	}
	return date('M j, Y', strtotime($date));
}

function eyeon_rrule_occurrence_calendar_date($occurrence) {
	if (!$occurrence instanceof DateTimeInterface) {
		return '';
	}
	return (clone $occurrence)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
}

function eyeon_format_time($time) {
	$time = strtoupper(date('g:i a', strtotime($time)));
	return $time;
}

/**
 * Resolve an IANA timezone for center-local "now" comparisons.
 * Falls back to WP site timezone, then UTC.
 */
function eyeon_resolve_timezone($timezone = null) {
  if (!empty($timezone)) {
    try {
      return new DateTimeZone($timezone);
    } catch (\Exception $e) {
      // fall through
    }
  }
  try {
    return wp_timezone();
  } catch (\Exception $e) {
    return new DateTimeZone('UTC');
  }
}

/**
 * Center-local calendar date + wall-clock time as strings (Y-m-d / H:i:s).
 * DST is resolved by PHP's timezone database at this instant.
 */
function eyeon_center_now($timezone = null) {
  $tz = eyeon_resolve_timezone($timezone);
  $now = new DateTime('now', $tz);
  return [
    'date' => $now->format('Y-m-d'),
    'time' => $now->format('H:i:s'),
  ];
}

function eyeon_normalize_time($time) {
  if (empty($time)) return null;
  $trimmed = trim((string) $time);
  if ($trimmed === '') return null;
  if (preg_match('/^\d{1,2}:\d{2}$/', $trimmed)) {
    return $trimmed . ':00';
  }
  return $trimmed;
}

/**
 * True when an occurrence on $occ_date is still upcoming relative to center-local now.
 * All-day events count as upcoming for the whole calendar day.
 */
function eyeon_is_occurrence_upcoming($occ_date, $end_time, $today, $now_time, $is_all_day = false) {
  if ($occ_date > $today) return true;
  if ($occ_date < $today) return false;
  if ($is_all_day) return true;
  $end = eyeon_normalize_time($end_time);
  if ($end === null) $end = '23:59:59';
  return $end >= $now_time;
}

function eyeon_event_has_recurrence($event) {
  if (!is_array($event)) return false;
  $type = isset($event['event_type']) ? $event['event_type'] : null;
  return $type === 'recurring';
}

function eyeon_calendar_date($value) {
  if ($value instanceof DateTimeInterface) {
    return (clone $value)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d');
  }
  if (empty($value)) return '';
  if (preg_match('/^(\d{4}-\d{2}-\d{2})/', trim((string) $value), $m)) {
    return $m[1];
  }
  return '';
}

function eyeon_day_after($date) {
  $dt = DateTime::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
  if (!$dt) return $date;
  $dt->modify('+1 day');
  return $dt->format('Y-m-d');
}

/** "Jan 1, 2026 - Jan 5, 2026", or "Jan 1, 2026 - Ongoing" when there is no end date. */
function eyeon_event_date_range_label($start, $end) {
  $start_fmt = eyeon_format_date($start);
  $end_fmt = eyeon_format_date($end);
  if ($start_fmt !== '' && $end_fmt !== '') {
    return $start_fmt . ' - ' . $end_fmt;
  }
  if ($start_fmt !== '') {
    return $start_fmt . ' - Ongoing';
  }
  return 'Ongoing';
}

/**
 * Ongoing "Show Upcoming Date": the next occurrence, or Ongoing once the event has started.
 */
function eyeon_ongoing_upcoming_label($event) {
  $timezone = null;
  if (is_array($event['center'] ?? null) && !empty($event['center']['timezone'])) {
    $timezone = $event['center']['timezone'];
  } elseif (!empty($event['center_timezone'])) {
    $timezone = $event['center_timezone'];
  }

  $rrule_string = isset($event['repeat_rrule']) ? $event['repeat_rrule'] : '';
  if (!empty($rrule_string)) {
    try {
      $rule = new \RRule\RRule($rrule_string);
      $begin = new DateTime('now');
      $end = (clone $begin)->modify('+12 months');
      $hits = $rule->getOccurrencesBetween($begin, $end, 1);
      if (!empty($hits)) {
        return eyeon_format_date($hits[0]);
      }
    } catch (\Exception $e) {
      // fall through
    }
  }

  $start = eyeon_calendar_date(isset($event['start_date']) ? $event['start_date'] : null);
  $today = eyeon_center_now($timezone)['date'];
  if ($start !== '' && $start > $today) {
    return eyeon_format_date($start);
  }
  return 'Ongoing';
}

/**
 * Expand an RRULE into DateTime occurrences.
 *
 * Uses calendar-date comparison in the center timezone (not instant comparison)
 * so evening wall-clock occurrences are not skipped early for US centers.
 * Caps iteration with an upper date bound (+365 days) and a hard count limit
 * so ongoing events with no UNTIL cannot hang the page.
 *
 * @param string $rrule_string
 * @param bool $upcoming_only
 * @param string|null $timezone IANA center timezone
 * @param string|null $end_time Event end_time (HH:mm or HH:mm:ss) for today-still-upcoming checks
 * @param bool $is_all_day
 * @param string|null $start_date Lower-bound calendar date (event.start_date)
 * @return DateTimeInterface[]
 */
function eyeon_get_rrule_occurrences($rrule_string, $upcoming_only = false, $timezone = null, $end_time = null, $is_all_day = false, $start_date = null) {
  if (empty($rrule_string)) return [];
  try {
    $rrule = new \RRule\RRule($rrule_string);
  } catch (\Exception $e) {
    return [];
  }

  $now = eyeon_center_now($timezone);
  $today = $now['date'];
  $now_time = $now['time'];

  // Upper bound: today + 365 days (UTC calendar date, matching the JS grid window)
  $upper = (new DateTime($today . ' 00:00:00', new DateTimeZone('UTC')))
    ->modify('+365 days')
    ->format('Y-m-d');

  $dates = [];
  $max = 400; // hard cap — prevents infinite iteration on UNTIL-less RRULEs
  foreach ($rrule as $occurrence) {
    $occ_date = eyeon_rrule_occurrence_calendar_date($occurrence);
    if ($occ_date === '') continue;
    if ($start_date && $occ_date < $start_date) continue;
    if ($occ_date > $upper) break;

    if ($upcoming_only) {
      if (!eyeon_is_occurrence_upcoming($occ_date, $end_time, $today, $now_time, $is_all_day)) {
        continue;
      }
    }

    $dates[] = $occurrence;
    if (count($dates) >= $max) break;
  }
  return $dates;
}

function eyeon_sort_custom_dates($custom_dates) {
  if (empty($custom_dates) || !is_array($custom_dates)) return [];
  $valid = [];
  $empty = [];
  foreach ($custom_dates as $cd) {
    if (!empty($cd['date'])) {
      $valid[] = $cd;
    } else {
      $empty[] = $cd;
    }
  }
  usort($valid, function($a, $b) {
    return strcmp($a['date'], $b['date']);
  });
  return array_merge($valid, $empty);
}

function eyeon_get_upcoming_custom_date($custom_dates, $timezone = null) {
  if (empty($custom_dates) || !is_array($custom_dates)) return null;
  $now = eyeon_center_now($timezone);
  $today = $now['date'];
  $now_time = $now['time'];
  $sorted = eyeon_sort_custom_dates($custom_dates);
  foreach ($sorted as $cd) {
    if (empty($cd['date'])) continue;
    $is_all_day = empty($cd['end_time']) && empty($cd['start_time']);
    if (eyeon_is_occurrence_upcoming($cd['date'], isset($cd['end_time']) ? $cd['end_time'] : null, $today, $now_time, $is_all_day)) {
      return $cd;
    }
  }
  return null;
}

function getFriendlyURL($string, $separator='-') {
	$string = strtolower($string); // convert to lower case
	$string = preg_replace('/\'/', '', $string); // remove special chars
	$string = preg_replace('/’/', '', $string); // remove special chars
	$string = preg_replace('/[^a-z0-9\-]/', $separator, $string); // remove special chars
	$string = preg_replace('/-+/', $separator, $string); // replace multiple hyphens with one hyphen
	$string = trim($string, $separator); // trim hyphens
	return $string;
}

function load_404() {
	global $wp_query;
	$wp_query->set_404();
	status_header(404);
	get_template_part(404);
	exit();	
}

function mcp_page_title($title) {
	return $title.' - '.get_bloginfo('name');
}

function eyeon_weekdays() {
  $days = array(
    'mon' => 'Monday',
    'tue' => 'Tuesday',
    'wed' => 'Wednesday',
    'thu' => 'Thursday',
    'fri' => 'Friday',
    'sat' => 'Saturday',
    'sun' => 'Sunday',
  );
  return $days;
}

function get_editor_output($content) {
  $content = trim($content);
  $content = preg_replace('/^(<br>)+|(<br>)+$/', '', $content);
  $content = str_replace('<p><br></p>', '', $content);
  $content = preg_replace('/(?:<div><br><\/div>\s*)+$/', '', $content);
  $content = preg_replace('/<div>\s*<\/div>/i', '', $content);
  return $content;
}

function get_retailer_location($location) {
  if( !empty(trim($location)) && trim($location) !== '-' ) {
    return trim($location);
  }
  return '';
}

function get_carousel_fields() {
  return array(
    'view_mode',
    'carousel_items',
    'carousel_items_tablet',
    'carousel_items_mobile',
    'carousel_dots',
    'carousel_navigation',
    'carousel_autoplay',
    'carousel_autoplay_speed',
    'carousel_slideby',
    'carousel_slideby_tablet',
    'carousel_slideby_mobile',
    'carousel_margin',
    'carousel_margin_tablet',
    'carousel_margin_mobile',
    'carousel_loop'
  );
}

function eyeon_format_phone($phoneNumber) {
  // Extract the last 10 digits from the phone number
  $last10Digits = substr(preg_replace('/[^0-9]/', '', $phoneNumber), -10);

  // Check if the last 10 digits form a valid US number
  if (strlen($last10Digits) === 10) {
    // Format the phone number: +1 (XXX) XXX-XXXX
    $formattedNumber = sprintf(
      "%s.%s.%s",
      substr($last10Digits, 0, 3),
      substr($last10Digits, 3, 3),
      substr($last10Digits, 6)
    );

    return $formattedNumber;
  } else {
    // If not valid, return the original number
    return $phoneNumber;
  }
}

function get_eyeon_api_cache_key($apiNameForCache) {
  $option_key = 'eyeon_api_cache_' . getFriendlyURL($apiNameForCache, '_');
  return $option_key;
}

/**
 * Get cached API data as JavaScript-safe JSON string
 * Uses Base64 encoding to completely avoid character escaping issues
 * 
 * @param string $apiNameForCache The API endpoint name
 * @return string JavaScript code that decodes and parses the data, or 'null'
 */
function get_eyeon_api_cache_data($apiNameForCache) {
  $option_key = get_eyeon_api_cache_key($apiNameForCache);
  $cached_json = get_option($option_key);
  
  if (!$cached_json) {
    return 'null';
  }
  
  $cached_data = json_decode($cached_json, true);
  
  if (!$cached_data || json_last_error() !== JSON_ERROR_NONE) {
    return 'null';
  }
  
  // Recursively sanitize all string values
  $cached_data = eyeon_escape_for_js($cached_data);
  
  // Re-encode to JSON
  $json_string = json_encode($cached_data, JSON_INVALID_UTF8_SUBSTITUTE);
  
  if ($json_string === false) {
    return 'null';
  }
  
  // Base64 encode to completely avoid any character escaping issues
  $base64 = base64_encode($json_string);
  
  // Return JavaScript that decodes the Base64 and parses the JSON
  return 'JSON.parse(atob("' . $base64 . '"))';
}

/**
 * Recursively sanitize array/string data for safe JavaScript output
 * Ensures proper UTF-8 encoding and removes problematic characters
 * 
 * @param mixed $data Array or string to sanitize
 * @return mixed Sanitized data
 */
function eyeon_escape_for_js($data) {
  if (is_array($data)) {
    foreach ($data as $key => $value) {
      $data[$key] = eyeon_escape_for_js($value);
    }
    return $data;
  }
  
  if (is_string($data)) {
    // Decode HTML entities to get raw characters
    // This ensures consistent handling
    $data = html_entity_decode($data, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    // Ensure valid UTF-8 by re-encoding
    $data = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
    
    // Remove null bytes and other control characters that can break JSON
    $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $data);
    
    return $data;
  }
  
  return $data;
}