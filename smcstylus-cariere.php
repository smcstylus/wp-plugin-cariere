<?php
/**
 * Plugin Name:       SMCstylus Cariere
 * Plugin URI:        https://github.com/smcstylus/wp-plugin-cariere
 * Description:       A WordPress custom post type for career listings, with expiry dates, a manual active/inactive status, a filterable archive shortcode and a scrollable gallery of related listings.
 * Version:           1.6.1
 * Requires at least: 6.0
 * Tested up to:      7.1
 * Requires PHP:      7.4
 * Author:            Mihai Calin Simion
 * Author URI:        https://smcstylus.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cariere
 * Domain Path:       /languages
 *
 * SMCstylus Cariere – the Careers custom post type, its admin screens and shortcodes.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   GPL-2.0-or-later, see the LICENSE file
 * @link      https://github.com/smcstylus/wp-plugin-cariere
 * @package   SMCstylusCariere
 */

// ====================
// 1) SECURITY
// Block direct access to the plugin file.
// ====================
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ====================
// 2) Translations
// Source strings are English; the Romanian translation ships in /languages.
// ====================
add_action(
	'init',
	function () {
		load_plugin_textdomain( 'cariere', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	},
	0
);

// ====================
// 3) Register the "Cariere" custom post type
// - UI labels for the admin screens.
// - Supports title, editor, excerpt, thumbnail and custom fields.
// - REST API enabled for the block editor.
// ====================
/**
 * Registers the "cariere" custom post type.
 *
 * @return void
 */
function cariere_register_cpt() {
	// 3.1) Labels for the admin menu and screens
	$labels = array(
		'name'          => __( 'Careers', 'cariere' ),
		'singular_name' => __( 'Career', 'cariere' ),
		'add_new_item'  => __( 'Add Job Listing', 'cariere' ),
		'edit_item'     => __( 'Edit Job Listing', 'cariere' ),
		'new_item'      => __( 'New Listing', 'cariere' ),
		'all_items'     => __( 'All Listings', 'cariere' ),
		'archives'      => __( 'Careers Archive', 'cariere' ),
		'menu_name'     => __( 'Careers', 'cariere' ),
	);

	// 3.2) Post type arguments
	$args = array(
		'labels'       => $labels,
		'public'       => true,    // available on the front end.
		'has_archive'  => _x( 'cariere', 'archive slug', 'cariere' ),
		'rewrite'      => array(
			'slug'       => _x( 'cariere', 'CPT slug', 'cariere' ), // URL: /cariere/.
			'with_front' => false,    // no permalink prefix.
		),
		'supports'     => array(
			'title',
			'editor',
			'excerpt',
			'thumbnail',
			'custom-fields',
		),
		'show_in_rest' => true,    // REST API / block editor support.
	);

	// 3.3) Register
	register_post_type( 'cariere', $args );
}
add_action( 'init', 'cariere_register_cpt' );

// ====================
// 4) Admin list columns for the "Cariere" post type
// - Replace the default 'title' column.
// - Columns: checkbox, custom title, short description, manual status,
// duplicate and date.
// ====================
/**
 * Sets the admin list columns for the "Cariere" post type.
 *
 * @param string[] $cols Default columns.
 * @return string[]      New column list.
 */
add_filter(
	'manage_cariere_posts_columns',
	function ( $cols ) {
		unset( $cols['title'] );

		return array(
			'cb'                => $cols['cb'],               // bulk actions checkbox.
			'n-title'           => __( 'Title', 'cariere' ),  // custom title, filled below.
			'short_description' => __( 'Short description', 'cariere' ),
			'manual_status'     => __( 'Status', 'cariere' ),
			'duplicate'         => __( 'Duplicate', 'cariere' ),
			'date'              => $cols['date'],             // publication date.
		);
	}
);

// ====================
// 5) Content of the custom columns
// - 'n-title': title linked to the edit screen.
// - 'short_description': trimmed short description meta.
// - 'manual_status': activate/deactivate button.
// - 'duplicate': quick clone link.
// ====================
/**
 * Fills the custom admin list cells.
 *
 * @param string $col     Current column name.
 * @param int    $post_id Post ID.
 */
add_action(
	'manage_cariere_posts_custom_column',
	function ( $col, $post_id ) {
		// 5.1) Linked title
		if ( 'n-title' === $col ) {
			$edit_link = get_edit_post_link( $post_id );
			echo '<strong><a href="' . esc_url( $edit_link ) . '">' . esc_html( get_the_title( $post_id ) ) . '</a></strong>';
		}

		// 5.2) Manual status
		if ( 'manual_status' === $col ) {
			$status = get_post_meta( $post_id, '_cariere_manual_status', true );
			$status = '' !== $status ? $status : 'active';
			$label  = ( 'active' === $status ) ? __( 'Active', 'cariere' ) : __( 'Inactive', 'cariere' );
			$action = ( 'active' === $status ) ? 'deactivate' : 'activate';
			$nonce  = wp_create_nonce( "toggle_status_{$post_id}" );
			$url    = admin_url( "admin-post.php?action=cariere_toggle_status&post_id={$post_id}&action_type={$action}&_wpnonce={$nonce}" );
			printf(
				'<span>%s</span> <a href="%s" class="button button-small">%s</a>',
				esc_html( $label ),
				esc_url( $url ),
				( 'activate' === $action ) ? esc_html__( 'Activate', 'cariere' ) : esc_html__( 'Deactivate', 'cariere' )
			);
		}

		// 5.3) Short description
		if ( 'short_description' === $col ) {
			$short = get_post_meta( $post_id, '_cariere_short_desc', true );
			$clean = wp_trim_words( strip_shortcodes( wp_strip_all_tags( $short ) ), 15 );
			echo esc_html( $clean );
		}

		// 5.4) Duplicate
		if ( 'duplicate' === $col ) {
			$dup_url = wp_nonce_url(
				admin_url( "admin-post.php?action=cariere_duplicate_post&post_id={$post_id}" ),
				"cariere_dup_{$post_id}"
			);
			echo '<a href="' . esc_url( $dup_url ) . '" class="button button-small">' . esc_html__( 'Duplicate', 'cariere' ) . '</a>';
		}
	},
	10,
	2
);

/**
 * Handles the status toggle request (activate/deactivate) from the admin list.
 *
 * Steps:
 * 1. Verify the nonce (CSRF).
 * 2. Check the user's capability.
 * 3. Work out the new status ('active' or 'inactive').
 * 4. Save it in the '_cariere_manual_status' meta.
 * 5. Redirect back.
 */
add_action(
	'admin_post_cariere_toggle_status',
	function () {
		$post_id     = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is checked right below and is bound to this ID.
		$action_type = isset( $_GET['action_type'] ) ? sanitize_text_field( wp_unslash( $_GET['action_type'] ) ) : '';

		// 1. Nonce check
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), "toggle_status_{$post_id}" ) ) {
			wp_die( esc_html__( 'Invalid request (nonce).', 'cariere' ) );
		}

		// 2. Capability and post type check
		if ( 'cariere' !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You do not have the required permission.', 'cariere' ) );
		}

		// 3. New status and 4. save
		$new_status = ( 'activate' === $action_type ) ? 'active' : 'inactive';
		update_post_meta( $post_id, '_cariere_manual_status', $new_status );

		// 5. Redirect back
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'edit.php?post_type=cariere' ) );
		exit;
	}
);

/**
 * Handles the request to duplicate a listing.
 * Creates a draft copy with the same meta.
 */
add_action(
	'admin_post_cariere_duplicate_post',
	function () {
		$post_id = isset( $_GET['post_id'] ) ? absint( $_GET['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The nonce is checked right below and is bound to this ID.
		// Security and capability check: the user must be able to edit the SOURCE listing.
		if ( ! isset( $_GET['_wpnonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), "cariere_dup_$post_id" )
		|| ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'Insufficient permissions.', 'cariere' ) );
		}
		$orig = get_post( $post_id, ARRAY_A );
		if ( ! $orig || 'cariere' !== $orig['post_type'] ) {
			wp_die( esc_html__( 'Invalid post.', 'cariere' ) );
		}
		// Clean the data before insert: new identity, owned by the current user, never password-protected.
		unset( $orig['ID'], $orig['post_date'], $orig['post_date_gmt'], $orig['post_modified'], $orig['post_modified_gmt'], $orig['post_name'], $orig['guid'] );
		$orig['post_status']   = 'draft';
		$orig['post_author']   = get_current_user_id();
		$orig['post_password'] = '';
		// Insert the duplicate.
		$new_id = wp_insert_post( wp_slash( $orig ), true );
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ) );
		}
		// Copy the meta, except WordPress internals (edit lock, last editor, old slugs).
		$skip = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );
		foreach ( get_post_meta( $post_id ) as $key => $values ) {
			if ( in_array( $key, $skip, true ) ) {
				continue;
			}
			foreach ( $values as $value ) {
				add_post_meta( $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
			}
		}
		// Copy the terms (categories, qualifications and any other taxonomy attached to the listings).
		foreach ( get_object_taxonomies( 'cariere' ) as $taxonomy ) {
			$term_ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $term_ids ) && $term_ids ) {
				wp_set_object_terms( $new_id, array_map( 'intval', $term_ids ), $taxonomy );
			}
		}
		// Redirect to the edit screen.
		wp_safe_redirect( admin_url( "post.php?action=edit&post={$new_id}" ) );
		exit;
	}
);

/**
 * Adds the "Listing Details" meta box for the "cariere" post type.
 *
 * Context: the sidebar ("side"), high priority.
 */
function cariere_add_meta_boxes() {
	add_meta_box(
		'cariere_meta',                      // unique meta box ID.
		__( 'Listing Details', 'cariere' ),  // title shown in the editor.
		'cariere_render_meta_box',           // render callback.
		'cariere',                           // post type.
		'side',                              // context (sidebar).
		'high'                               // priority (top).
	);
}
add_action( 'add_meta_boxes', 'cariere_add_meta_boxes' );

/**
 * Renders the fields of the "Listing Details" meta box.
 *
 * Flow:
 * 1. Nonce field (CSRF).
 * 2. Load the saved values (_short_desc, _start_date, _expiry_date, _manual_status).
 * 3. For an auto-draft without values, default "start" to today 08:30 and
 *    "expiry" to 14 days from now at 16:00.
 * 4. Output the textarea, the datetime-local inputs and the select.
 *
 * @param WP_Post $post The current post.
 */
function cariere_render_meta_box( $post ) {
	// 1) CSRF protection
	wp_nonce_field( 'cariere_save_meta', 'cariere_meta_nonce' );

	// 2) Existing values
	$short_desc = get_post_meta( $post->ID, '_cariere_short_desc', true );
	$start      = get_post_meta( $post->ID, '_cariere_start_date', true );
	$expiry     = get_post_meta( $post->ID, '_cariere_expiry_date', true );
	$status     = get_post_meta( $post->ID, '_cariere_manual_status', true );

	// 3) Defaults for new posts (auto-draft)
	if ( 'auto-draft' === $post->post_status ) {
		// a) Start today at 08:30.
		if ( ! $start ) {
			$start = ( new DateTimeImmutable( 'today 08:30', wp_timezone() ) )->format( 'Y-m-d\\TH:i' );
		}
		// b) Expiry in 14 days at 16:00 (site time zone).
		if ( ! $expiry ) {
			$expiry = ( new DateTimeImmutable( '+14 days 16:00', wp_timezone() ) )->format( 'Y-m-d\\TH:i' );
		}
	}

	// 4) Meta box HTML
	?>
	<p>
		<label for="_cariere_short_desc"><?php esc_html_e( 'Short Description', 'cariere' ); ?></label><br>
		<textarea id="_cariere_short_desc"
					name="_cariere_short_desc"
					rows="3"
					style="width:100%;"><?php echo esc_textarea( $short_desc ); ?></textarea>
	</p>
	<p>
		<label for="cariere_start_date"><?php esc_html_e( 'Recruitment start', 'cariere' ); ?></label><br>
		<input type="datetime-local"
				id="cariere_start_date"
				name="cariere_start_date"
				value="<?php echo esc_attr( $start ); ?>"
				style="width:100%;">
	</p>
	<p>
		<label for="cariere_expiry_date"><?php esc_html_e( 'Expiry date', 'cariere' ); ?></label><br>
		<input type="datetime-local"
				id="cariere_expiry_date"
				name="cariere_expiry_date"
				value="<?php echo esc_attr( $expiry ); ?>"
				style="width:100%;">
	</p>
	<p>
		<label for="cariere_manual_status"><?php esc_html_e( 'Manual status', 'cariere' ); ?></label><br>
		<select id="cariere_manual_status"
				name="cariere_manual_status"
				style="width:100%;">
			<option value="active"   <?php selected( $status, 'active' ); ?>><?php esc_html_e( 'Active', 'cariere' ); ?></option>
			<option value="inactive" <?php selected( $status, 'inactive' ); ?>><?php esc_html_e( 'Inactive', 'cariere' ); ?></option>
		</select>
	</p>
	<?php
}

/**
 * Saves the listing meta on edit or publish.
 *
 * Flow:
 * 1. Verify the meta box nonce (CSRF).
 * 2. Skip autosaves to avoid unwanted overwrites.
 * 3. Make sure the post type is "cariere" and the user may edit the post.
 * 4. For each field present in $_POST, sanitize it and update its meta
 *    (_cariere_short_desc, _cariere_start_date, _cariere_expiry_date, _cariere_manual_status).
 *
 * @param int     $post_id The post being saved.
 * @param WP_Post $post    The post object being saved.
 */
add_action(
	'save_post',
	function ( $post_id, $post ) {
		// 1) Nonce check: stop if it is missing or invalid.
		if ( ! isset( $_POST['cariere_meta_nonce'] ) ||
		! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cariere_meta_nonce'] ) ), 'cariere_save_meta' ) ) {
			return;
		}

		// 2) Do not overwrite during autosave
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// 3) Post type and capability check
		if ( 'cariere' !== $post->post_type || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// 4a) Short description: sanitize the textarea and save
		if ( isset( $_POST['_cariere_short_desc'] ) ) {
			$clean_desc = sanitize_textarea_field( wp_unslash( $_POST['_cariere_short_desc'] ) );
			update_post_meta( $post_id, '_cariere_short_desc', $clean_desc );
		}

		// 4b) Recruitment start date and 4c) expiry date: only "YYYY-MM-DDTHH:MM" is stored (empty clears it)
		foreach ( array(
			'cariere_start_date'  => '_cariere_start_date',
			'cariere_expiry_date' => '_cariere_expiry_date',
		) as $field => $meta_key ) {
			if ( ! isset( $_POST[ $field ] ) ) {
				continue;
			}
			$value = sanitize_text_field( wp_unslash( $_POST[ $field ] ) );
			$date  = DateTimeImmutable::createFromFormat( 'Y-m-d\\TH:i', $value );
			if ( '' === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} elseif ( $date && $date->format( 'Y-m-d\\TH:i' ) === $value ) {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}

		// 4d) Manual status: only 'active' or 'inactive'
		if ( isset( $_POST['cariere_manual_status'] ) ) {
			$clean_status = sanitize_text_field( wp_unslash( $_POST['cariere_manual_status'] ) );
			if ( in_array( $clean_status, array( 'active', 'inactive' ), true ) ) {
				update_post_meta( $post_id, '_cariere_manual_status', $clean_status );
			}
		}
	},
	10,
	2
);

/**
 * Expires listings; runs every hour.
 *
 * Flow:
 * 1. Get the current time in MySQL format (site time zone).
 * 2. Query the published "cariere" posts whose '_cariere_expiry_date' meta
 *    is earlier than or equal to now.
 * 3. For each ID, if '_cariere_manual_status' is still 'active', set it to
 *    'inactive'. The publication status is not changed, only the manual flag,
 *    so the listing stays published and keeps its history.
 *
 * The 'cariere_hourly_event' hook is scheduled on 'init' (see below).
 *
 * @return void
 */
function cariere_cron_expire() {
	// 1) Current time in MySQL format (site time zone)
	$now = current_time( 'mysql' );

	// 2) IDs of the listings past their expiry date
	$jobs = get_posts(
		array(
			'post_type'   => 'cariere',
			'post_status' => 'publish',
			'fields'      => 'ids',      // IDs only, for performance.
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Hourly task over the expiry date.
				array(
					'key'     => '_cariere_expiry_date',
					'value'   => $now,
					'compare' => '<=',
					'type'    => 'DATETIME',
				),
			),
		)
	);

	// 3) Update the manual status of each one
	foreach ( $jobs as $id ) {
		$manual = get_post_meta( $id, '_cariere_manual_status', true );

		if ( 'active' === $manual ) {
			update_post_meta( $id, '_cariere_manual_status', 'inactive' );
		}
	}
}
// Bind the function to the cron hook.
add_action( 'cariere_hourly_event', 'cariere_cron_expire' );

/**
 * Effective status of a listing: the manual status when set, otherwise 'active'
 * until the expiry date (site time zone) and 'inactive' afterwards.
 *
 * @param int $post_id Listing ID.
 * @return string 'active' or 'inactive'.
 */
function cariere_listing_status( $post_id ) {
	$status = get_post_meta( $post_id, '_cariere_manual_status', true );
	if ( in_array( $status, array( 'active', 'inactive' ), true ) ) {
		return $status;
	}
	$expiry = get_post_meta( $post_id, '_cariere_expiry_date', true );
	return ( ! $expiry || current_time( 'Y-m-d\\TH:i' ) <= $expiry ) ? 'active' : 'inactive';
}

/**
 * Shortcode [cariere_status]: shows a badge telling whether the listing is active.
 *
 * Steps:
 * 1. Works only on a single "cariere" page.
 * 2. Read the '_cariere_manual_status' meta.
 * 3. Without a manual value, compare now with '_cariere_expiry_date':
 *    not yet expired means active, otherwise inactive.
 * 4. Pick the Bootstrap class (bg-success or bg-secondary) and the label.
 * 5. Return a <span> badge.
 *
 * @return string Badge HTML, or an empty string outside the right context.
 */
function cariere_status_shortcode() {
	global $post;

	// 1) Context: "cariere" posts only
	if ( ! isset( $post ) || 'cariere' !== get_post_type( $post ) ) {
		return '';
	}

	// 2) Manual status, or the expiry date when it was never set
	$status = cariere_listing_status( $post->ID );

	// 4) Badge class and text
	$class = ( 'active' === $status ) ? 'success' : 'secondary';
	$label = ( 'active' === $status )
		? __( 'Listing active', 'cariere' )
		: __( 'Listing deactivated', 'cariere' );

	// 5) Output
	return sprintf(
		'<span class="badge bg-%1$s badge-%1$s">%2$s</span>',
		esc_attr( $class ),
		esc_html( $label )
	);
}
add_shortcode( 'cariere_status', 'cariere_status_shortcode' );

/**
 * Shortcode [cariere_period]: shows the recruitment period (start date - expiry date).
 *
 * Steps:
 * 1. Works only on a single "cariere" page.
 * 2. Read '_cariere_start_date' and '_cariere_expiry_date'.
 * 3. If either is missing, return an empty string.
 * 4. Format both dates in the site locale (e.g. "03 June 2025").
 * 5. Return "start date - expiry date".
 *
 * @return string The formatted period, or an empty string.
 */
function cariere_period_shortcode() {
	global $post;

	// 1) Context: "cariere" posts only
	if ( ! isset( $post ) || 'cariere' !== get_post_type( $post ) ) {
		return '';
	}

	// 2) Meta values
	$start  = get_post_meta( $post->ID, '_cariere_start_date', true );
	$expiry = get_post_meta( $post->ID, '_cariere_expiry_date', true );

	// 3) Both must exist
	if ( ! $start || ! $expiry ) {
		return '';
	}

	// 4) Localised formatting
	$start_fmt  = date_i18n( 'd F Y', strtotime( $start ) );
	$expiry_fmt = date_i18n( 'd F Y', strtotime( $expiry ) );

	// 5) Output
	return sprintf(
		'%s - %s',
		esc_html( $start_fmt ),
		esc_html( $expiry_fmt )
	);
}
add_shortcode( 'cariere_period', 'cariere_period_shortcode' );

/**
 * Reads a sanitized text value from the request (GET).
 *
 * @param string $key     Parameter name.
 * @param string $fallback Value when it is missing.
 * @return string
 */
function cariere_request( $key, $fallback = '' ) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only archive filter
	return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $fallback;
}

/**
 * Where the archive filter form is sent: the page itself without its pagination (/page/2/ would otherwise stay in the
 * address and the new filter would open a page that may not exist). Empty means the current address.
 *
 * @return string
 */
function cariere_archive_form_action() {
	if ( is_singular() ) {
		return (string) get_permalink( get_queried_object_id() );
	}

	if ( is_post_type_archive( 'cariere' ) ) {
		return (string) get_post_type_archive_link( 'cariere' );
	}

	return '';
}

/**
 * Taxonomies offered as archive filters, as request-parameter => taxonomy name.
 * Only taxonomies that exist and are attached to the listing post type are returned.
 * Filter 'cariere_archive_taxonomies' to change them (default: the two used by the original site).
 *
 * @return string[]
 */
function cariere_filter_taxonomies() {
	$wanted = apply_filters(
		'cariere_archive_taxonomies',
		array(
			'cariere_cat'  => 'categorie_cariera',
			'cariere_qual' => 'qualification',
		)
	);
	$found  = array();
	foreach ( (array) $wanted as $param => $taxonomy ) {
		if ( taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( 'cariere', $taxonomy ) ) {
			$found[ sanitize_key( $param ) ] = $taxonomy;
		}
	}
	return $found;
}

/**
 * Shortcode [cariere_archive]: a filterable, sortable list of "Cariere" listings.
 *
 * Flow:
 * 1. Start output buffering.
 * 2. Output the filter form:
 *    - Title (text)
 *    - Expiry date (date)
 *    - Sort (dropdown: Date, Title, Status)
 *    - Category (WP dropdown)
 *    - Qualification (WP dropdown)
 * 3. Build the WP_Query arguments from the GET parameters:
 *    - post_type = 'cariere', post_status = 'publish'
 *    - text search in title/content (param 's')
 *    - meta filter: _cariere_expiry_date >= the selected date
 *    - tax_query for category and qualification, when selected
 *    - paged for pagination
 *    - orderby/order from the sort option
 * 4. Run the query and the main loop; each post becomes a Bootstrap card with
 *    thumbnail (if any), linked title, publication date (Y-m-d), short
 *    description (meta) and a status badge (green/grey).
 * 5. With no posts, show a "No listings found." message.
 * 6. Output the pagination links.
 * 7. Return the buffered HTML.
 *
 * The taxonomy filters (default 'categorie_cariera' and 'qualification', see
 * cariere_filter_taxonomies()) appear only when those taxonomies are registered
 * elsewhere (theme or another plugin) and attached to the "cariere" post type.
 *
 * No attributes are used.
 *
 * @return string The archive HTML.
 */
function cariere_archive_shortcode() {
	// 1) Buffer the output to capture all the HTML
	ob_start();
	?>
	<div class="container">
		<!-- 2) Filter form -->
		<form method="get" action="<?php echo esc_url( cariere_archive_form_action() ); ?>" class="form-inline mb-3">
			<!-- Title filter -->
			<div class="form-group mr-2">
				<input type="text"
						name="cariere_title"
						class="form-control"
						placeholder="<?php esc_attr_e( 'Title', 'cariere' ); ?>"
						value="<?php echo esc_attr( cariere_request( 'cariere_title' ) ); ?>">
			</div>

			<!-- Expiry date filter -->
			<div class="form-group mr-2">
				<input type="date"
						name="cariere_date"
						class="form-control"
						value="<?php echo esc_attr( cariere_request( 'cariere_date' ) ); ?>">
			</div>

			<!-- Sort filter -->
			<div class="form-group mr-2">
				<select name="cariere_sort" class="form-control">
					<option value="date"><?php esc_html_e( 'Date', 'cariere' ); ?></option>
					<option value="title" <?php selected( cariere_request( 'cariere_sort' ), 'title' ); ?>>
						<?php esc_html_e( 'Title', 'cariere' ); ?>
					</option>
					<option value="status" <?php selected( cariere_request( 'cariere_sort' ), 'status' ); ?>>
						<?php esc_html_e( 'Status', 'cariere' ); ?>
					</option>
				</select>
			</div>

			<!-- Taxonomy filters: one dropdown per taxonomy that exists on this site -->
			<?php foreach ( cariere_filter_taxonomies() as $param => $taxonomy ) : ?>
			<div class="form-group mr-2">
				<?php
				wp_dropdown_categories(
					array(
						'taxonomy'        => $taxonomy,
						'show_option_all' => get_taxonomy( $taxonomy )->labels->all_items,
						'name'            => $param,
						'class'           => 'form-control',
						'selected'        => absint( cariere_request( $param ) ),
						'hide_empty'      => false,
					)
				);
				?>
			</div>
			<?php endforeach; ?>

			<!-- Filter button -->
			<button type="submit" class="btn btn-primary">
				<?php esc_html_e( 'Filter', 'cariere' ); ?>
			</button>
		</form>

		<div class="row">
			<?php
			// 3) Build the WP_Query from the GET parameters
			$orderby = cariere_request( 'cariere_sort', 'date' );
			$paged   = max( 1, get_query_var( 'paged' ), get_query_var( 'page' ) );
			$args    = array(
				'post_type'   => 'cariere',
				'post_status' => 'publish',
				's'           => cariere_request( 'cariere_title' ),
				'paged'       => $paged,
				'meta_query'  => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Visitor filter on the expiry date and the status.
				'tax_query'   => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Visitor filter on the taxonomies.
			);

			// Meta query for the expiry date.
			$date = cariere_request( 'cariere_date' );
			if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
				$args['meta_query'][] = array(
					'key'     => '_cariere_expiry_date',
					'value'   => $date,
					'compare' => '>=',
					'type'    => 'DATE',
				);
			}

			// Tax query for each taxonomy filter that exists on this site.
			foreach ( cariere_filter_taxonomies() as $param => $taxonomy ) {
				if ( absint( cariere_request( $param ) ) ) {
					$args['tax_query'][] = array(
						'taxonomy' => $taxonomy,
						'field'    => 'term_id',
						'terms'    => absint( cariere_request( $param ) ),
					);
				}
			}

			// Sort by title/status/date.
			if ( 'title' === $orderby ) {
				$args['orderby'] = 'title';
				$args['order']   = 'ASC';
			} elseif ( 'status' === $orderby ) {
				// Listings without a manual status are kept (EXISTS or NOT EXISTS), sorted after the others.
				$args['meta_query'][] = array(
					'relation'       => 'OR',
					'cariere_status' => array(
						'key'     => '_cariere_manual_status',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => '_cariere_manual_status',
						'compare' => 'NOT EXISTS',
					),
				);
				$args['orderby']      = 'cariere_status';
				$args['order']        = 'ASC';
			} else {
				$args['orderby'] = 'date';
				$args['order']   = 'DESC';
			}

			// 4) Run the query
			$q = new WP_Query( $args );
			if ( $q->have_posts() ) :
				while ( $q->have_posts() ) :
					$q->the_post();
					$stat = cariere_listing_status( get_the_ID() );
					?>
					<div class="col-md-4 mb-4">
						<div class="card h-100">
							<?php if ( has_post_thumbnail() ) : ?>
								<a href="<?php the_permalink(); ?>">
									<?php the_post_thumbnail( 'medium', array( 'class' => 'card-img-top' ) ); ?>
								</a>
							<?php endif; ?>
							<div class="card-body">
								<h5 class="card-title">
									<a href="<?php the_permalink(); ?>"><?php echo esc_html( get_the_title() ); ?></a>
								</h5>
								<p class="text-muted mb-2">
									<?php echo esc_html( get_the_date( 'd F, Y' ) ); ?>
								</p>
								<p class="card-text">
									<?php echo esc_html( get_post_meta( get_the_ID(), '_cariere_short_desc', true ) ); ?>
								</p>
							</div>
							<div class="card-footer text-right">
								<span class="badge bg-<?php echo ( 'active' === $stat ? 'success' : 'secondary' ); ?> badge-<?php echo ( 'active' === $stat ? 'success' : 'secondary' ); ?>">
									<?php echo ( 'active' === $stat ) ? esc_html__( 'Active', 'cariere' ) : esc_html__( 'Inactive', 'cariere' ); ?>
								</span>
							</div>
						</div>
					</div>
					<?php
				endwhile;
				wp_reset_postdata();
			else :
				// 5) Message when there are no results
				?>
				<div class="col-12">
					<p><?php esc_html_e( 'No listings found.', 'cariere' ); ?></p>
				</div>
			<?php endif; ?>
		</div>

		<!-- 6) Pagination -->
		<div class="pagination justify-content-center">
			<?php
			echo wp_kses_post(
				paginate_links(
					array(
						'total'   => $q->max_num_pages,
						'current' => $paged,
					)
				)
			);
			?>
		</div>
	</div>
	<?php
	// 7) Return the captured HTML
	return ob_get_clean();
}
add_shortcode( 'cariere_archive', 'cariere_archive_shortcode' );

/**
 * Loads the related-listings slider CSS and JS once per page, as inline assets
 * attached to handles (printed in the footer when the shortcode runs).
 *
 * @return void
 */
function cariere_enqueue_gallery_assets() {
	wp_register_style( 'cariere-gallery', false, array(), '1.6.1' );
	wp_enqueue_style( 'cariere-gallery' );
	wp_add_inline_style(
		'cariere-gallery',
		<<<'CSS'
.related-cariere .slide-item { flex: 0 0 auto; width: 200px; min-height: 250px; }
.related-cariere .card-img-top { object-fit: cover; height: 140px; }
.related-title { font-size: 1.5rem; margin-bottom: .5rem; }
.related-divider { width: 50px; border-top: 1px solid #333; margin-bottom: 1rem; }
/* nav bullets style */
.related-cariere .slider-nav button { width:8px; height:8px; min-width:0; min-height:0; padding:0; box-sizing:border-box; border-radius:50%; background:#ccc; border:none; margin:0 4px; cursor:pointer; }
.related-cariere .slider-nav button.active { background:#666; }
CSS
	);
	wp_register_script( 'cariere-gallery', false, array(), '1.6.1', true );
	wp_enqueue_script( 'cariere-gallery' );
	wp_add_inline_script(
		'cariere-gallery',
		<<<'JS'
document.addEventListener('DOMContentLoaded', function(){
  const slider = document.querySelector('.related-cariere .related-slider');
  if (!slider) return;
  const slides = slider.querySelectorAll('.slide-item');
  const nav = document.querySelector('.related-cariere .slider-nav');
  slides.forEach((_, i) => {
    const btn = document.createElement('button');
    if (i===0) btn.classList.add('active');
    btn.addEventListener('click', () => {
      slider.scrollTo({ left: slides[i].offsetLeft, behavior: 'smooth' });
      nav.querySelectorAll('button').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
    });
    nav.appendChild(btn);
  });
  slider.addEventListener('scroll', () => {
    let index = Array.from(slides).findIndex(slide => Math.abs(slide.offsetLeft - slider.scrollLeft) < 10);
    if (index!==-1) {
      const buttons = nav.querySelectorAll('button'); buttons.forEach(b=>b.classList.remove('active'));
      buttons[index].classList.add('active');
    }
  });
});
JS
	);
}

/**
 * Shortcode [cariere_related_gallery]: a "Related listings" slider with the
 * latest 10 active listings, excluding the current one. Works only on a single
 * "cariere" page.
 *
 * @return string The slider HTML, or an empty string.
 */
function cariere_related_gallery_shortcode() {
	if ( ! is_singular( 'cariere' ) ) {
		return '';
	}
	global $post;
	// Latest 10 active listings, excluding the current one. "Active" is the effective status (the manual one, or not
	// yet expired), the same as on the archive and in [cariere_status]; a listing without a manual status counts too.
	$ids = get_posts(
		array(
			'post_type'        => 'cariere',
			'post_status'      => 'publish',
			'posts_per_page'   => 50,
			'post__not_in'     => array( $post->ID ),
			'orderby'          => 'date',
			'order'            => 'DESC',
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false, // Keep the language filter of WPML and Polylang.
		)
	);
	$ids = array_slice(
		array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return 'active' === cariere_listing_status( $id );
				}
			)
		),
		0,
		10
	);
	if ( ! $ids ) {
		return '';
	}
	$q = new WP_Query(
		array(
			'post_type'      => 'cariere',
			'post_status'    => 'publish',
			'post__in'       => $ids,
			'orderby'        => 'post__in',
			'posts_per_page' => 10,
			'no_found_rows'  => true,
		)
	);
	if ( ! $q->have_posts() ) {
		wp_reset_postdata();
		return '';
	}
	// Start the output.
	ob_start();
	?>
	<div class="related-cariere">
		<h3 class="related-title"><?php esc_html_e( 'Related Listings', 'cariere' ); ?></h3>
		<hr class="related-divider">
		<div class="related-slider d-flex overflow-auto position-relative">
		<?php
		while ( $q->have_posts() ) :
			$q->the_post();
			?>
			<div class="slide-item card mr-3">
			<?php if ( has_post_thumbnail() ) : ?>
				<a href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'medium', array( 'class' => 'card-img-top' ) ); ?></a>
			<?php endif; ?>
			<div class="card-body p-2">
				<h6 class="card-title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( wp_trim_words( get_the_title(), 5 ) ); ?></a></h6>
					<br>
					<h6 class="card-subtitle mb-2 text-muted"><?php esc_html_e( 'Posted on:', 'cariere' ); ?> <?php echo esc_html( get_the_time( 'd F, Y' ) ); ?></h6>
			</div>
			</div>
			<?php
		endwhile;
		wp_reset_postdata();
		?>
		</div>
		<div class="slider-nav mt-2 text-center"></div>
	</div>
	<?php
	cariere_enqueue_gallery_assets();
	return ob_get_clean();
}
add_shortcode( 'cariere_related_gallery', 'cariere_related_gallery_shortcode' );

/**
 * Adds query vars used by the archive filters.
 *
 * Allows these variables in the URL:
 *  - cariere_title: filter by title
 *  - cariere_date: filter by expiry date
 *  - cariere_cat: filter by category
 *  - cariere_qual: filter by qualification
 *  - cariere_sort: sort criterion
 * The names are prefixed so they never clash with WordPress's own 'cat' or 'date'.
 *
 * @param string[] $vars The initial query vars.
 * @return string[] The extended query vars.
 */
add_filter(
	'query_vars',
	function ( $vars ) {
		return array_merge( $vars, array( 'cariere_title', 'cariere_date', 'cariere_cat', 'cariere_qual', 'cariere_sort' ) );
	}
);

/**
 * Schedules the hourly expiry event.
 *
 * Makes sure the 'cariere_hourly_event' hook runs once an hour.
 */
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'cariere_hourly_event' ) ) {
			wp_schedule_event( time(), 'hourly', 'cariere_hourly_event' );
		}
	}
);

/**
 * Clears the cron event on deactivation, so the hourly event does not
 * fire after the plugin is deactivated.
 */
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'cariere_hourly_event' );
		flush_rewrite_rules();
	}
);

/**
 * On activation, registers the post type and flushes the rewrite rules once,
 * so /cariere/ works immediately without re-saving the permalinks.
 */
register_activation_hook(
	__FILE__,
	function () {
		cariere_register_cpt();
		flush_rewrite_rules();
	}
);

/**
 * Adds the inline CSS of the 'cariere' archive (equal card height, hover effects).
 */
add_action(
	'wp_enqueue_scripts',
	function () {
		if ( is_post_type_archive( 'cariere' ) ) {
			wp_register_style( 'cariere-archive', false, array(), '1.6.1' );
			wp_enqueue_style( 'cariere-archive' );
			wp_add_inline_style(
				'cariere-archive',
				<<<'CSS'
.card {
    height: 100%; /* equal height for all cards */
}
.cariere-arhiva .card {
    /*padding-bottom: 12px;*/
    box-shadow: 0 2px 3px -1px rgba(0, 0, 0, .1);
    overflow: hidden;
}
.cariere-arhiva .card:hover {
    box-shadow: 0 4px 13px -1px rgba(0, 0, 0, .2);
}
.cariere-arhiva .card a {
    overflow: hidden;
    color: #282d3b;
     text-decoration: none;
}
.cariere-arhiva .card a:hover{
    color: #9caeaf;

}
/* Normal image */
.cariere-arhiva .card img {
    display: inline-block;
    width: 100%;
    transition: transform 2s cubic-bezier(0,0,.44,1.18), opacity 0.3s ease-in-out;
}
/* Hover effect */
.cariere-arhiva .card img:hover {
    transform: scale(1.05); /* scale the image up to 105% */
    opacity: 1; /* full opacity (the image becomes clear) */
}
CSS
			);
		}
	}
);
