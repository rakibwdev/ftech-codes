<?php
/**
 * Administrator-only full control (add / edit / trash / restore / delete) for every post type,
 * plus the "Add User" page. Everything is nonce-protected and limited to manage_options.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gbl_fd_is_admin() {
	return is_user_logged_in() && current_user_can( 'manage_options' );
}

function gbl_fd_admin_only() {
	if ( ! gbl_fd_is_admin() ) {
		gbl_fd_fail( 'Only administrators can do this.', 403 );
	}
}

/* ------------------------------------------------------------------ schema */
function gbl_fd_editor_types() {
	return array(
		'item'       => array(
			'post_type' => 'gbl_item',
			'label'     => 'archive item',
			'fields'    => array(
				array( 'k' => 'club', 'kind' => 'tax', 'tax' => 'gbl_club', 'meta' => 'gbl_club_choice', 'label' => 'Club or team', 'req' => true ),
				array( 'k' => 'section', 'kind' => 'tax', 'tax' => 'gbl_section', 'meta' => 'gbl_section_choice', 'label' => 'Section', 'req' => true ),
				array( 'k' => 'mtype', 'kind' => 'tax', 'tax' => 'gbl_material_type', 'meta' => 'gbl_type_choice', 'label' => 'Content type', 'req' => true ),
				array( 'k' => 'year', 'kind' => 'text', 'meta' => 'gbl_year', 'label' => 'Year' ),
				array( 'k' => 'people', 'kind' => 'text', 'meta' => 'gbl_people', 'label' => 'People or team names' ),
				array( 'k' => 'event', 'kind' => 'text', 'meta' => 'gbl_event', 'label' => 'Event or location' ),
				array( 'k' => 'source', 'kind' => 'text', 'meta' => 'gbl_source', 'label' => 'Photographer or source' ),
				array( 'k' => 'contact', 'kind' => 'text', 'meta' => 'gbl_contact', 'label' => 'Submitter contact (private)' ),
				array( 'k' => 'permission', 'kind' => 'check', 'meta' => 'gbl_permission', 'label' => 'Submitter confirmed permission to display' ),
				array( 'k' => 'outcome', 'kind' => 'select', 'meta' => 'gbl_review_outcome', 'label' => 'Review outcome',
					'choices' => array( '' => 'No decision yet', 'corrections_requested' => 'Corrections requested', 'declined' => 'Declined' ) ),
				array( 'k' => 'note', 'kind' => 'textarea', 'meta' => 'gbl_review_note', 'label' => 'Review note to the contributor' ),
			),
			'gallery'   => 'gbl_more_images',
			'pdf'       => 'gbl_pdf',
		),
		'entry'      => array(
			'post_type' => 'gbl_entry',
			'label'     => 'player or team',
			'fields'    => array(
				array( 'k' => 'club', 'kind' => 'tax', 'tax' => 'gbl_club', 'meta' => 'gbl_club_choice', 'label' => 'Club or team', 'req' => true ),
				array( 'k' => 'kind', 'kind' => 'tax', 'tax' => 'gbl_entry_kind', 'meta' => 'gbl_kind_choice', 'label' => 'Kind', 'req' => true ),
				array( 'k' => 'role', 'kind' => 'text', 'meta' => 'gbl_role', 'label' => 'Role' ),
				array( 'k' => 'years', 'kind' => 'text', 'meta' => 'gbl_years', 'label' => 'Years' ),
			),
		),
		'nomination' => array(
			'post_type' => 'gbl_nomination',
			'label'     => 'nomination',
			'fields'    => array(
				array( 'k' => 'category', 'kind' => 'tax', 'tax' => 'gbl_nomination_category', 'meta' => 'gbl_nom_category', 'label' => 'Category', 'req' => true ),
				array( 'k' => 'clubs', 'kind' => 'taxmulti', 'tax' => 'gbl_club', 'meta' => 'gbl_nom_clubs', 'label' => 'Club(s)', 'wide' => true ),
				array( 'k' => 'roles', 'kind' => 'text', 'meta' => 'gbl_nom_roles', 'label' => 'Role(s)' ),
				array( 'k' => 'years', 'kind' => 'text', 'meta' => 'gbl_nom_years', 'label' => 'Approximate years' ),
				array( 'k' => 'sources', 'kind' => 'textarea', 'meta' => 'gbl_nom_sources', 'label' => 'Sources and permissions' ),
				array( 'k' => 'family', 'kind' => 'check', 'meta' => 'gbl_nom_family_consulted', 'label' => 'Family consulted' ),
				array( 'k' => 'by', 'kind' => 'text', 'meta' => 'gbl_nom_nominator_name', 'label' => 'Nominator name (private)' ),
				array( 'k' => 'contact', 'kind' => 'text', 'meta' => 'gbl_nom_nominator_contact', 'label' => 'Nominator email or phone (private)' ),
				array( 'k' => 'ack', 'kind' => 'check', 'meta' => 'gbl_nom_acknowledged', 'label' => 'Nominator acknowledged the terms' ),
				array( 'k' => 'note', 'kind' => 'textarea', 'meta' => 'gbl_nom_editor_note', 'label' => 'Editor note (private)' ),
			),
			'gallery'   => 'gbl_nom_more_images',
		),
		'allstar'    => array(
			'post_type'     => 'gbl_allstar',
			'label'         => 'All Star edition',
			'title_label'   => 'Edition name',
			'content_label' => 'Notes (optional)',
			'no_featured'   => true,
			'gallery'       => 'gbl_as_certificates',
			'gallery_label' => 'Certificate images (you can select several)',
			'fields'        => array(
				array( 'k' => 'club', 'kind' => 'tax', 'tax' => 'gbl_club', 'meta' => '', 'label' => 'Club', 'req' => true ),
				array( 'k' => 'group', 'kind' => 'select', 'meta' => 'gbl_as_group', 'label' => 'Group', 'choices' => array( 'men' => 'Men', 'women' => 'Women' ) ),
				array( 'k' => 'edition', 'kind' => 'text', 'meta' => 'gbl_as_edition', 'label' => 'Edition or year (for example 1985)' ),
			),
		),
		'news'       => array(
			'post_type' => 'post',
			'label'     => 'news post',
			'fields'    => array(
				array( 'k' => 'link', 'kind' => 'url', 'meta' => 'form_link', 'label' => 'Link (for example a Jotform or sign-up form URL)', 'wide' => true ),
				array( 'k' => 'excerpt', 'kind' => 'excerpt', 'meta' => '', 'label' => 'Excerpt (short summary)', 'wide' => true ),
				array( 'k' => 'cats', 'kind' => 'taxmulti', 'tax' => 'category', 'meta' => '', 'label' => 'Categories', 'wide' => true ),
			),
		),
	);
}

function gbl_fd_type_key( $post_type ) {
	foreach ( gbl_fd_editor_types() as $key => $def ) {
		if ( $def['post_type'] === $post_type ) {
			return $key;
		}
	}
	return '';
}

// Links shown in the row menu of every table (administrators only).
function gbl_fd_admin_menu( $p ) {
	if ( ! gbl_fd_is_admin() ) {
		return '';
	}
	$tk  = gbl_fd_type_key( $p->post_type );
	$out = '';
	if ( $tk && 'trash' !== $p->post_status ) {
		$out .= '<a href="#" data-gbl-edit="' . (int) $p->ID . '" data-type="' . esc_attr( $tk ) . '">Edit</a>';
	}
	if ( 'trash' === $p->post_status ) {
		$out .= '<a href="#" data-gbl-restore="' . (int) $p->ID . '">Restore</a><a href="#" class="is-danger" data-gbl-purge="' . (int) $p->ID . '">Delete permanently</a>';
	} else {
		$out .= '<a href="#" class="is-danger" data-gbl-trash="' . (int) $p->ID . '">Move to Trash</a>';
	}
	return $out;
}

function gbl_fd_admin_add_button( $type, $label ) {
	return '<button type="button" class="gbl-btn" data-gbl-edit="0" data-type="' . esc_attr( $type ) . '">' . gbl_fd_icon( 'plus', 18 ) . esc_html( $label ) . '</button>';
}

/* ------------------------------------------------------------ editor form */
function gbl_fd_ed_field( $f, $post ) {
	$name  = 'f_' . $f['k'];
	$wide  = ! empty( $f['wide'] ) || 'textarea' === $f['kind'] ? ' gbl-ed__wide' : '';
	$req   = ! empty( $f['req'] ) ? ' required' : '';
	$label = esc_html( $f['label'] ) . ( ! empty( $f['req'] ) ? ' <i>*</i>' : '' );
	$pid   = $post ? $post->ID : 0;

	switch ( $f['kind'] ) {
		case 'text':
			$v = $pid ? gbl_fd_meta( $pid, $f['meta'] ) : '';
			return '<label class="gbl-ed__f' . $wide . '">' . $label . '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		case 'excerpt':
			$v = $post ? $post->post_excerpt : '';
			return '<label class="gbl-ed__f gbl-ed__wide">' . $label . '<textarea name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $v ) . '</textarea></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		case 'url':
			$v = $pid ? gbl_fd_meta( $pid, $f['meta'] ) : '';
			return '<label class="gbl-ed__f' . $wide . '">' . $label . '<input type="url" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '" placeholder="https://"></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		case 'textarea':
			$v = $pid ? gbl_fd_meta( $pid, $f['meta'] ) : '';
			return '<label class="gbl-ed__f' . $wide . '">' . $label . '<textarea name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $v ) . '</textarea></label>'; // phpcs:ignore WordPress.Security.EscapeOutput
		case 'check':
			$on = $pid && '1' === gbl_fd_meta( $pid, $f['meta'] );
			return '<label class="gbl-ed__chk"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $on, true, false ) . '> ' . esc_html( $f['label'] ) . '</label>';
		case 'select':
			$v   = $pid ? gbl_fd_meta( $pid, $f['meta'] ) : '';
			$out = '<label class="gbl-ed__f' . $wide . '">' . $label . '<select name="' . esc_attr( $name ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput
			foreach ( $f['choices'] as $val => $lab ) {
				$out .= '<option value="' . esc_attr( $val ) . '"' . selected( $v, (string) $val, false ) . '>' . esc_html( $lab ) . '</option>';
			}
			return $out . '</select></label>';
		case 'tax':
		case 'taxmulti':
			$terms = get_terms( array( 'taxonomy' => $f['tax'], 'hide_empty' => false, 'orderby' => 'name' ) );
			$terms = is_wp_error( $terms ) ? array() : $terms;
			$cur   = array();
			if ( $pid ) {
				$t = get_the_terms( $pid, $f['tax'] );
				if ( $t && ! is_wp_error( $t ) ) {
					$cur = wp_list_pluck( $t, 'term_id' );
				}
			}
			if ( 'tax' === $f['kind'] ) {
				$out = '<label class="gbl-ed__f' . $wide . '">' . $label . '<select name="' . esc_attr( $name ) . '"' . $req . '><option value="">Choose...</option>'; // phpcs:ignore WordPress.Security.EscapeOutput
				foreach ( $terms as $t ) {
					$out .= '<option value="' . (int) $t->term_id . '"' . selected( in_array( $t->term_id, $cur, true ), true, false ) . '>' . esc_html( $t->name ) . '</option>';
				}
				return $out . '</select></label>';
			}
			$out = '<fieldset class="gbl-ed__f gbl-ed__wide"><legend>' . esc_html( $f['label'] ) . '</legend><div class="gbl-ed__checks">';
			foreach ( $terms as $t ) {
				$out .= '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . (int) $t->term_id . '"' . checked( in_array( $t->term_id, $cur, true ), true, false ) . '> ' . esc_html( $t->name ) . '</label>';
			}
			return $out . '</div></fieldset>';
	}
	return '';
}

function gbl_fd_ed_media( $def, $post ) {
	$pid = $post ? $post->ID : 0;
	$out = '<div class="gbl-ed__media"><h3>Images and files</h3>';
	if ( empty( $def['no_featured'] ) ) {
		$thumb = $pid ? get_the_post_thumbnail_url( $pid, 'thumbnail' ) : '';
		$out .= '<div class="gbl-ed__m"><b>Main image</b>';
		if ( $thumb ) {
			$out .= '<div class="gbl-ed__cur"><img src="' . esc_url( $thumb ) . '" alt=""><label><input type="checkbox" name="remove_featured" value="1"> Remove</label></div>';
		}
		$out .= '<input type="file" name="featured_file" accept="image/jpeg,image/png,image/webp,image/gif"></div>';
	}

	if ( ! empty( $def['gallery'] ) ) {
		$g   = $pid ? get_post_meta( $pid, $def['gallery'], true ) : array();
		$g   = is_array( $g ) ? $g : array();
		$out .= '<div class="gbl-ed__m"><b>' . esc_html( ! empty( $def['gallery_label'] ) ? $def['gallery_label'] : 'More images' ) . '</b>';
		if ( $g ) {
			$out .= '<div class="gbl-ed__cur gbl-ed__cur--multi">';
			foreach ( $g as $att ) {
				$u = wp_get_attachment_image_url( (int) $att, 'thumbnail' );
				if ( $u ) {
					$out .= '<span><img src="' . esc_url( $u ) . '" alt=""><label><input type="checkbox" name="remove_gallery[]" value="' . (int) $att . '"> Remove</label></span>';
				}
			}
			$out .= '</div>';
		}
		$out .= '<input type="file" name="gallery_files[]" multiple accept="image/jpeg,image/png,image/webp,image/gif"></div>';
	}
	if ( ! empty( $def['pdf'] ) ) {
		$pdf = $pid ? (int) gbl_fd_meta( $pid, $def['pdf'] ) : 0;
		$url = $pdf ? wp_get_attachment_url( $pdf ) : '';
		$out .= '<div class="gbl-ed__m"><b>Scanned PDF</b>';
		if ( $url ) {
			$out .= '<div class="gbl-ed__cur"><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( basename( $url ) ) . '</a><label><input type="checkbox" name="remove_pdf" value="1"> Remove</label></div>';
		}
		$out .= '<input type="file" name="pdf_file" accept="application/pdf"></div>';
	}
	return $out . '</div>';
}

function gbl_fd_editor_html( $type, $post ) {
	$types = gbl_fd_editor_types();
	$def   = $types[ $type ];
	$pid   = $post ? $post->ID : 0;
	$stat  = $post ? $post->post_status : 'publish';
	ob_start();
	echo '<form class="gbl-ed__form gbl-d" enctype="multipart/form-data" novalidate>';
	echo '<div class="gbl-d__h"><div><h2>' . esc_html( ( $pid ? 'Edit ' : 'Add ' ) . $def['label'] ) . '</h2></div><button type="button" class="gbl-iconbtn" data-gbl-close aria-label="Close">' . gbl_fd_icon( 'x', 22 ) . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<input type="hidden" name="type" value="' . esc_attr( $type ) . '"><input type="hidden" name="id" value="' . (int) $pid . '">';
	echo '<div class="gbl-ed__grid">';
	echo '<label class="gbl-ed__f gbl-ed__wide">' . esc_html( ! empty( $def['title_label'] ) ? $def['title_label'] : 'Title' ) . ' <i>*</i><input type="text" name="post_title" value="' . esc_attr( $post ? $post->post_title : '' ) . '" required></label>';
	echo '<label class="gbl-ed__f gbl-ed__wide">' . esc_html( ! empty( $def['content_label'] ) ? $def['content_label'] : 'Caption / story' ) . '<textarea name="post_content" rows="6">' . esc_textarea( $post ? $post->post_content : '' ) . '</textarea></label>';
	foreach ( $def['fields'] as $f ) {
		echo gbl_fd_ed_field( $f, $post ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '<label class="gbl-ed__f">Status<select name="post_status">';
	foreach ( array( 'publish' => 'Published', 'pending' => 'Pending review', 'draft' => 'Draft' ) as $k => $lab ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $stat, $k, false ) . '>' . esc_html( $lab ) . '</option>';
	}
	echo '</select></label></div>';
	echo gbl_fd_ed_media( $def, $post ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<div class="gbl-d__btns"><button type="submit" class="gbl-btn">' . ( $pid ? 'Save changes' : 'Create' ) . '</button><button type="button" class="gbl-btn gbl-btn--ghost" data-gbl-close>Cancel</button></div></form>';
	return ob_get_clean();
}

add_action( 'wp_ajax_gbl_fd_editor_form', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	gbl_fd_admin_only();
	$type  = sanitize_key( gbl_fd_post_input( 'type' ) );
	$types = gbl_fd_editor_types();
	if ( ! isset( $types[ $type ] ) ) {
		gbl_fd_fail( 'Unknown type.' );
	}
	$id   = absint( gbl_fd_post_input( 'id', 0 ) );
	$post = null;
	if ( $id ) {
		$post = get_post( $id );
		if ( ! $post || $post->post_type !== $types[ $type ]['post_type'] ) {
			gbl_fd_fail( 'Item not found.', 404 );
		}
	}
	wp_send_json_success( array( 'html' => gbl_fd_editor_html( $type, $post ) ) );
} );

/* ------------------------------------------------------------------ uploads */
function gbl_fd_require_media() {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
}

// Returns attachment id, 0 when no file was sent, or WP_Error.
function gbl_fd_upload_single( $key, $post_id, $kind ) {
	if ( empty( $_FILES[ $key ]['name'] ) || ! empty( $_FILES[ $key ]['error'] ) ) {
		return 0;
	}
	gbl_fd_require_media();
	$att = media_handle_upload( $key, $post_id );
	if ( is_wp_error( $att ) ) {
		return $att;
	}
	$ok = ( 'pdf' === $kind ) ? ( 'application/pdf' === get_post_mime_type( $att ) ) : wp_attachment_is_image( $att );
	if ( ! $ok ) {
		wp_delete_attachment( $att, true );
		return new WP_Error( 'gbl_type', 'That file type is not allowed for this field.' );
	}
	return (int) $att;
}

function gbl_fd_upload_multi( $key, $post_id ) {
	$ids = array();
	if ( empty( $_FILES[ $key ]['name'] ) || ! is_array( $_FILES[ $key ]['name'] ) ) {
		return $ids;
	}
	foreach ( $_FILES[ $key ]['name'] as $i => $name ) {
		if ( '' === $name || ! empty( $_FILES[ $key ]['error'][ $i ] ) ) {
			continue;
		}
		$tmp           = $key . '_' . (int) $i;
		$_FILES[ $tmp ] = array(
			'name'     => $_FILES[ $key ]['name'][ $i ],
			'type'     => $_FILES[ $key ]['type'][ $i ],
			'tmp_name' => $_FILES[ $key ]['tmp_name'][ $i ],
			'error'    => $_FILES[ $key ]['error'][ $i ],
			'size'     => $_FILES[ $key ]['size'][ $i ],
		);
		$att = gbl_fd_upload_single( $tmp, $post_id, 'image' );
		if ( is_int( $att ) && $att ) {
			$ids[] = $att;
		}
	}
	return $ids;
}

/* --------------------------------------------------------------------- save */
add_action( 'wp_ajax_gbl_fd_editor_save', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	gbl_fd_admin_only();
	$types = gbl_fd_editor_types();
	$type  = sanitize_key( gbl_fd_post_input( 'type' ) );
	if ( ! isset( $types[ $type ] ) ) {
		gbl_fd_fail( 'Unknown type.' );
	}
	$def   = $types[ $type ];
	$id    = absint( gbl_fd_post_input( 'id', 0 ) );
	$title = sanitize_text_field( gbl_fd_post_input( 'post_title' ) );
	if ( '' === $title ) {
		gbl_fd_fail( 'A title is required.' );
	}
	if ( $id ) {
		$existing = get_post( $id );
		if ( ! $existing || $existing->post_type !== $def['post_type'] ) {
			gbl_fd_fail( 'Item not found.', 404 );
		}
	}
	$status = sanitize_key( gbl_fd_post_input( 'post_status', 'publish' ) );
	if ( ! in_array( $status, array( 'publish', 'pending', 'draft' ), true ) ) {
		$status = 'draft';
	}
	$args = array(
		'post_type'    => $def['post_type'],
		'post_title'   => $title,
		'post_content' => wp_kses_post( gbl_fd_post_input( 'post_content' ) ),
		'post_status'  => $status,
	);
	if ( $id ) {
		$args['ID'] = $id;
		$res        = wp_update_post( $args, true );
	} else {
		$res = wp_insert_post( $args, true );
	}
	if ( is_wp_error( $res ) ) {
		gbl_fd_fail( $res->get_error_message(), 500 );
	}
	$id = (int) $res;

	foreach ( $def['fields'] as $f ) {
		$key = 'f_' . $f['k'];
		switch ( $f['kind'] ) {
			case 'text':
				gbl_fd_set_field( $f['meta'], sanitize_text_field( gbl_fd_post_input( $key ) ), $id );
				break;
			case 'excerpt':
				wp_update_post( array( 'ID' => $id, 'post_excerpt' => sanitize_textarea_field( gbl_fd_post_input( $key ) ) ) );
				break;
			case 'url':
				gbl_fd_set_field( $f['meta'], esc_url_raw( trim( gbl_fd_post_input( $key ) ) ), $id );
				break;
			case 'textarea':
				gbl_fd_set_field( $f['meta'], sanitize_textarea_field( gbl_fd_post_input( $key ) ), $id );
				break;
			case 'check':
				gbl_fd_set_field( $f['meta'], gbl_fd_post_input( $key ) ? 1 : 0, $id );
				break;
			case 'select':
				$v = sanitize_key( gbl_fd_post_input( $key ) );
				gbl_fd_set_field( $f['meta'], isset( $f['choices'][ $v ] ) ? $v : '', $id );
				break;
			case 'tax':
				$tid = absint( gbl_fd_post_input( $key ) );
				$ok  = $tid && term_exists( $tid, $f['tax'] );
				wp_set_object_terms( $id, $ok ? array( $tid ) : array(), $f['tax'] );
				if ( $f['meta'] ) {
					gbl_fd_set_field( $f['meta'], $ok ? $tid : '', $id );
				}
				break;
			case 'taxmulti':
				$raw = isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? array_map( 'absint', wp_unslash( $_POST[ $key ] ) ) : array();
				$ids = array_values( array_filter( $raw, function ( $t ) use ( $f ) {
					return $t && term_exists( $t, $f['tax'] );
				} ) );
				wp_set_object_terms( $id, $ids, $f['tax'] );
				if ( $f['meta'] ) {
					gbl_fd_set_field( $f['meta'], $ids, $id );
				}
				break;
		}
	}

	// images and files
	$warn = array();
	if ( gbl_fd_post_input( 'remove_featured' ) ) {
		delete_post_thumbnail( $id );
	}
	$feat = gbl_fd_upload_single( 'featured_file', $id, 'image' );
	if ( is_wp_error( $feat ) ) {
		$warn[] = $feat->get_error_message();
	} elseif ( $feat ) {
		set_post_thumbnail( $id, $feat );
	}
	if ( ! empty( $def['gallery'] ) ) {
		$g = get_post_meta( $id, $def['gallery'], true );
		$g = is_array( $g ) ? array_map( 'intval', $g ) : array();
		if ( isset( $_POST['remove_gallery'] ) && is_array( $_POST['remove_gallery'] ) ) {
			$g = array_values( array_diff( $g, array_map( 'absint', wp_unslash( $_POST['remove_gallery'] ) ) ) );
		}
		$g = array_values( array_unique( array_merge( $g, gbl_fd_upload_multi( 'gallery_files', $id ) ) ) );
		gbl_fd_set_field( $def['gallery'], $g, $id );
	}
	if ( ! empty( $def['pdf'] ) ) {
		if ( gbl_fd_post_input( 'remove_pdf' ) ) {
			gbl_fd_set_field( $def['pdf'], '', $id );
		}
		$pdf = gbl_fd_upload_single( 'pdf_file', $id, 'pdf' );
		if ( is_wp_error( $pdf ) ) {
			$warn[] = $pdf->get_error_message();
		} elseif ( $pdf ) {
			gbl_fd_set_field( $def['pdf'], $pdf, $id );
		}
	}
	$msg = ( isset( $existing ) ? 'Changes saved.' : 'Created.' ) . ( $warn ? ' Note: ' . implode( ' ', $warn ) : '' );
	wp_send_json_success( array( 'message' => $msg, 'id' => $id ) );
} );

/* ------------------------------------------------------------------- delete */
add_action( 'wp_ajax_gbl_fd_editor_delete', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	gbl_fd_admin_only();
	$post = get_post( absint( gbl_fd_post_input( 'id', 0 ) ) );
	$ok   = array( 'gbl_item', 'gbl_entry', 'gbl_nomination', 'gbl_report', 'gbl_allstar', 'post' );
	if ( ! $post || ! in_array( $post->post_type, $ok, true ) ) {
		gbl_fd_fail( 'Item not found.', 404 );
	}
	$mode = sanitize_key( gbl_fd_post_input( 'mode' ) );
	if ( 'trash' === $mode ) {
		wp_trash_post( $post->ID );
		$msg = 'Moved to Trash.';
	} elseif ( 'restore' === $mode ) {
		wp_untrash_post( $post->ID );
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'draft' ) );
		$msg = 'Restored as a draft.';
	} elseif ( 'purge' === $mode ) {
		wp_delete_post( $post->ID, true );
		$msg = 'Deleted permanently.';
	} else {
		gbl_fd_fail( 'Unknown action.' );
	}
	wp_send_json_success( array( 'message' => $msg ) );
} );

/* -------------------------------------------------------------- list helpers */
function gbl_fd_status_tabs( $view, $current, $extra = array() ) {
	$tabs = array( 'all' => 'All', 'pending' => 'Pending', 'publish' => 'Published', 'draft' => 'Drafts' );
	if ( gbl_fd_is_admin() ) {
		$tabs['trash'] = 'Removed';
	}
	echo '<div class="gbl-tabs">';
	foreach ( $tabs as $k => $lab ) {
		echo '<a href="' . esc_url( gbl_fd_view_url( $view, array_merge( $extra, array( 'status' => $k ) ) ) ) . '"' . ( $k === $current ? ' class="is-active"' : '' ) . '>' . esc_html( $lab ) . '</a>';
	}
	echo '</div>';
}

function gbl_fd_row_menu( $p, $first = '' ) {
	return '<span class="gbl-more"><button type="button" class="gbl-btn gbl-btn--ghost gbl-btn--sm" data-gbl-toggle="m-' . (int) $p->ID . '" aria-label="More actions">' . gbl_fd_icon( 'more', 18 ) . '</button><span class="gbl-pop" id="m-' . (int) $p->ID . '" hidden>' . $first . gbl_fd_admin_menu( $p ) . '</span></span>';
}

function gbl_fd_current_status( $default = 'all' ) {
	$s    = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : $default;
	$ok   = array( 'all', 'pending', 'publish', 'draft' );
	if ( gbl_fd_is_admin() ) {
		$ok[] = 'trash';
	}
	return in_array( $s, $ok, true ) ? $s : $default;
}

/* ======================================================================= views */
function gbl_fd_view_entries() {
	$status = gbl_fd_current_status();
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$query  = new WP_Query( gbl_fd_apply_scope( array(
		'post_type'      => 'gbl_entry',
		'post_status'    => ( 'all' === $status ) ? array( 'publish', 'pending', 'draft' ) : $status,
		'posts_per_page' => 20,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) ) );
	$add = gbl_fd_is_admin() ? gbl_fd_admin_add_button( 'entry', 'Add entry' ) : gbl_fd_add_button( 'entry', 'Add entry' );
	gbl_fd_page_head( 'Entries', 'Players and teams shown on each club page.', $add );
	echo '<section class="gbl-card"><div class="gbl-toolbar">';
	gbl_fd_status_tabs( 'entries', $status );
	echo '</div>';
	if ( ! $query->posts ) {
		echo '<p class="gbl-empty">No players or teams here.</p>';
	} else {
		echo '<div class="gbl-tablewrap"><table class="gbl-table"><thead><tr><th>Name</th><th>Club</th><th>Kind</th><th>Role</th><th>Years</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		foreach ( $query->posts as $p ) {
			$can = ( 'pending' === $p->post_status ) && gbl_fd_can_review_post( $p );
			echo '<tr><td><div class="gbl-item">' . gbl_fd_thumb( $p ) . '<div><b>' . esc_html( get_the_title( $p ) ) . '</b></div></div></td><td>' . gbl_fd_club_chip( gbl_fd_item_club( $p->ID ) ) . '</td><td>' . esc_html( gbl_fd_first_term_name( $p->ID, 'gbl_entry_kind' ) ) . '</td><td>' . esc_html( gbl_fd_meta( $p->ID, 'gbl_role' ) ) . '</td><td>' . esc_html( gbl_fd_meta( $p->ID, 'gbl_years' ) ) . '</td><td>' . gbl_fd_badge( $p ) . '</td><td class="gbl-actions"><button type="button" class="gbl-btn gbl-btn--sm" data-gbl-open="' . (int) $p->ID . '">' . ( $can ? 'Review' : 'View' ) . '</button>' . gbl_fd_row_menu( $p ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	}
	gbl_fd_pagination( $query, $paged, array( 'gbl_view' => 'entries', 'status' => $status ) );
	echo '</section>';
}

function gbl_fd_view_nominations() {
	$status = gbl_fd_current_status( 'pending' );
	$query  = new WP_Query( array(
		'post_type'      => 'gbl_nomination',
		'post_status'    => ( 'all' === $status ) ? array( 'publish', 'pending', 'draft' ) : $status,
		'posts_per_page' => 30,
		'orderby'        => 'date',
		'order'          => 'DESC',
	) );
	$add = gbl_fd_is_admin() ? gbl_fd_admin_add_button( 'nomination', 'Add nomination' ) : gbl_fd_add_button( 'nomination', 'Add nomination' );
	gbl_fd_page_head( 'Nominations', 'Remarkables, Legends and Tributes. The GBL 80s Team makes the final decision.', $add );
	echo '<section class="gbl-card"><div class="gbl-toolbar">';
	gbl_fd_status_tabs( 'nominations', $status );
	echo '</div>';
	if ( ! $query->posts ) {
		echo '<p class="gbl-empty">No nominations here.</p>';
	} else {
		echo '<div class="gbl-tablewrap"><table class="gbl-table"><thead><tr><th>Nominee</th><th>Category</th><th>Club(s)</th><th>Roles &amp; years</th><th>Submitted</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		foreach ( $query->posts as $p ) {
			$clubs = get_the_terms( $p->ID, 'gbl_club' );
			$names = ( $clubs && ! is_wp_error( $clubs ) ) ? implode( ', ', wp_list_pluck( $clubs, 'name' ) ) : '';
			echo '<tr><td><b>' . esc_html( get_the_title( $p ) ) . '</b></td><td>' . esc_html( gbl_fd_first_term_name( $p->ID, 'gbl_nomination_category' ) ) . '</td><td>' . esc_html( $names ) . '</td><td>' . esc_html( trim( gbl_fd_meta( $p->ID, 'gbl_nom_roles' ) . ' ' . gbl_fd_meta( $p->ID, 'gbl_nom_years' ) ) ) . '</td><td>' . esc_html( get_the_date( 'j M Y', $p ) ) . '</td><td>' . gbl_fd_badge( $p ) . '</td><td class="gbl-actions"><button type="button" class="gbl-btn gbl-btn--sm" data-gbl-open="' . (int) $p->ID . '">' . ( 'pending' === $p->post_status ? 'Review' : 'View' ) . '</button>' . gbl_fd_row_menu( $p ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	}
	echo '</section>';
}

function gbl_fd_view_reports() {
	$query = new WP_Query( array( 'post_type' => 'gbl_report', 'post_status' => array( 'pending', 'publish' ), 'posts_per_page' => 40, 'orderby' => 'date', 'order' => 'DESC' ) );
	gbl_fd_page_head( 'Reports', 'Corrections and removal requests from the public report form.' );
	echo '<section class="gbl-card">';
	if ( ! $query->posts ) {
		echo '<p class="gbl-empty">No reports.</p>';
	} else {
		echo '<div class="gbl-tablewrap"><table class="gbl-table"><thead><tr><th>Item</th><th>Message</th><th>Contact</th><th>Received</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		foreach ( $query->posts as $p ) {
			echo '<tr><td><b>' . esc_html( get_the_title( $p ) ) . '</b></td><td>' . esc_html( wp_trim_words( wp_strip_all_tags( $p->post_content ), 22 ) ) . '</td><td>' . esc_html( gbl_fd_meta( $p->ID, 'gbl_report_contact' ) ) . '</td><td>' . esc_html( get_the_date( 'j M Y', $p ) ) . '</td><td>' . gbl_fd_badge( $p ) . '</td><td class="gbl-actions">'; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<button type="button" class="gbl-btn gbl-btn--ghost gbl-btn--sm" data-gbl-open="' . (int) $p->ID . '">View</button>';
			if ( 'pending' === $p->post_status ) {
				echo '<button type="button" class="gbl-btn gbl-btn--sm" data-gbl-resolve="' . (int) $p->ID . '">Mark resolved</button>';
			}
			echo gbl_fd_row_menu( $p ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	}
	echo '</section>';
}

function gbl_fd_view_news() {
	$status = gbl_fd_current_status();
	$posts  = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => ( 'all' === $status ) ? array( 'publish', 'draft', 'pending' ) : $status,
		'posts_per_page' => 100,
	) );
	$add = gbl_fd_is_admin() ? gbl_fd_admin_add_button( 'news', 'Add post' ) : '<a class="gbl-btn" href="' . esc_url( admin_url( 'post-new.php' ) ) . '">' . gbl_fd_icon( 'plus', 18 ) . 'Add post</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
	gbl_fd_page_head( 'News & Reunions', 'All posts on the site, in every category.', $add );
	echo '<section class="gbl-card"><div class="gbl-toolbar">';
	gbl_fd_status_tabs( 'news', $status );
	echo '</div>';
	if ( ! $posts ) {
		echo '<p class="gbl-empty">No posts here.</p></section>';
		return;
	}
	echo '<div class="gbl-tablewrap"><table class="gbl-table"><thead><tr><th>Title</th><th>Category</th><th>Link</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
	foreach ( $posts as $p ) {
		$lnk  = gbl_fd_meta( $p->ID, 'form_link' );
		$cats = wp_list_pluck( (array) get_the_category( $p->ID ), 'name' );
		$edit = gbl_fd_is_admin() ? '' : '<a class="gbl-btn gbl-btn--sm" href="' . esc_url( get_edit_post_link( $p->ID, 'raw' ) ) . '">Edit</a>';
		echo '<tr><td><div class="gbl-item">' . gbl_fd_thumb( $p ) . '<div><b>' . esc_html( get_the_title( $p ) ) . '</b></div></div></td><td>' . esc_html( implode( ', ', $cats ) ) . '</td><td>' . esc_html( get_the_date( 'j M Y', $p ) ) . '</td><td>' . gbl_fd_badge( $p ) . '</td><td class="gbl-actions">' . $edit . ( gbl_fd_is_admin() ? gbl_fd_row_menu( $p ) : '' ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</tbody></table></div></section>';
}

/* ================================================================= add user */
function gbl_fd_view_usernew() {
	if ( ! function_exists( 'get_editable_roles' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	$roles = get_editable_roles();
	$clubs = get_terms( array( 'taxonomy' => 'gbl_club', 'hide_empty' => false, 'orderby' => 'name' ) );
	gbl_fd_page_head( 'Add User', 'Create a new account and choose what the person can do.', '<a class="gbl-btn gbl-btn--ghost" href="' . esc_url( gbl_fd_view_url( 'users' ) ) . '">Back to users</a>' );
	?>
<section class="gbl-card gbl-pad">
    <form class="gbl-form gbl-form--wide" id="gbl-userform" autocomplete="off" novalidate>
        <div class="gbl-ed__grid">

            <div class="gbl-ed__f">
                <label for="gbl-user-login">Username <i>*</i></label>
                <input type="text" id="gbl-user-login" name="user_login" required autocomplete="off">
            </div>

            <div class="gbl-ed__f">
                <label for="gbl-user-email">Email <i>*</i></label>
                <input type="email" id="gbl-user-email" name="user_email" required autocomplete="off">
            </div>

            <div class="gbl-ed__f">
                <label for="gbl-first-name">First name</label>
                <input type="text" id="gbl-first-name" name="first_name">
            </div>

            <div class="gbl-ed__f">
                <label for="gbl-last-name">Last name</label>
                <input type="text" id="gbl-last-name" name="last_name">
            </div>

            <div class="gbl-ed__f gbl-ed__wide">
                <label for="gbl-user-url">Website</label>
                <input type="url" id="gbl-user-url" name="user_url" placeholder="https://">
            </div>

            <div class="gbl-ed__f gbl-ed__wide">
                <label for="gbl-pass">Password</label>
                <span class="gbl-pw">
                    <input type="password" name="user_pass" id="gbl-pass" autocomplete="new-password" placeholder="Leave blank to generate one">
                    <button type="button" class="gbl-btn gbl-btn--ghost gbl-btn--sm" data-gbl-showpass>Show</button>
                    <button type="button" class="gbl-btn gbl-btn--ghost gbl-btn--sm" data-gbl-genpass>Generate</button>
                </span>
            </div>

            <div class="gbl-ed__f">
                <label for="gbl-role">User role <i>*</i></label>
                <select name="role" id="gbl-role" required>
                    <?php foreach ( $roles as $slug => $r ) : ?>
                        <option value="<?php echo esc_attr( $slug ); ?>"<?php selected( $slug, 'gbl_club_member' ); ?>>
                            <?php echo esc_html( translate_user_role( $r['name'] ) ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="gbl-ed__f" id="gbl-clubrow">
                <label for="gbl-club">Club</label>
                <select name="club" id="gbl-club">
                    <option value="0">No club</option>
                    <?php if ( ! is_wp_error( $clubs ) ) : foreach ( $clubs as $t ) : ?>
                        <option value="<?php echo (int) $t->term_id; ?>">
                            <?php echo esc_html( gbl_fd_club_name( $t ) ); ?>
                        </option>
                    <?php endforeach; endif; ?>
                </select>
            </div>

            <label class="gbl-ed__chk gbl-ed__wide">
                <input type="checkbox" name="send_email" value="1" checked>
                Email the new user a link to set their own password
            </label>

        </div>

        <p class="gbl-muted">Club Members can submit items. Club Contributors can also approve for their own club. Club users must be given a club.</p>

        <div class="gbl-d__btns">
            <button class="gbl-btn" type="submit">Create user</button>
        </div>
    </form>
</section>
	<?php
}


/* --------------------------------------------------------------- edit user */
function gbl_fd_view_useredit() {
	if ( ! gbl_fd_can( 'gbl_manage_users' ) ) {
		echo '<p class="gbl-notice">You cannot manage users.</p>';
		return;
	}

	$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
	$user    = get_userdata( $user_id );
	$allowed = array( 'gbl_club_member', 'gbl_club_contributor' );

	if ( ! $user || ! array_intersect( $allowed, (array) $user->roles ) ) {
		gbl_fd_page_head( 'Edit User', 'The requested club account could not be found.', '<a class="gbl-btn gbl-btn--ghost" href="' . esc_url( gbl_fd_view_url( 'users' ) ) . '">Back to users</a>' );
		echo '<section class="gbl-card gbl-pad"><p class="gbl-empty">Club user not found.</p></section>';
		return;
	}

	$clubs    = get_terms( array( 'taxonomy' => 'gbl_club', 'hide_empty' => false, 'orderby' => 'name' ) );
	$club_id  = (int) get_user_meta( $user_id, 'gbl_club', true );
	$user_role = in_array( 'gbl_club_contributor', (array) $user->roles, true ) ? 'gbl_club_contributor' : 'gbl_club_member';

	gbl_fd_page_head( 'Edit User', 'Update this club account.', '<a class="gbl-btn gbl-btn--ghost" href="' . esc_url( gbl_fd_view_url( 'users' ) ) . '">Back to users</a>' );
	?>
	<section class="gbl-card gbl-pad">
		<form class="gbl-form gbl-form--wide" id="gbl-user-edit-form" autocomplete="off">
			<input type="hidden" name="user_id" value="<?php echo (int) $user_id; ?>">
			<div class="gbl-ed__grid">
				<div class="gbl-ed__f">
					<label for="gbl-edit-first">First name</label>
					<input type="text" id="gbl-edit-first" name="first_name" value="<?php echo esc_attr( $user->first_name ); ?>">
				</div>
				<div class="gbl-ed__f">
					<label for="gbl-edit-last">Last name</label>
					<input type="text" id="gbl-edit-last" name="last_name" value="<?php echo esc_attr( $user->last_name ); ?>">
				</div>
				<div class="gbl-ed__f gbl-ed__wide">
					<label for="gbl-edit-email">Email <i>*</i></label>
					<input type="email" id="gbl-edit-email" name="user_email" required value="<?php echo esc_attr( $user->user_email ); ?>">
				</div>
				<div class="gbl-ed__f gbl-ed__wide">
					<label for="gbl-edit-url">Website</label>
					<input type="url" id="gbl-edit-url" name="user_url" value="<?php echo esc_attr( $user->user_url ); ?>" placeholder="https://">
				</div>
				<div class="gbl-ed__f">
					<label for="gbl-edit-role">User role <i>*</i></label>
					<select id="gbl-edit-role" name="role" required>
						<option value="gbl_club_member"<?php selected( $user_role, 'gbl_club_member' ); ?>>Club Member</option>
						<option value="gbl_club_contributor"<?php selected( $user_role, 'gbl_club_contributor' ); ?>>Club Contributor</option>
					</select>
				</div>
				<div class="gbl-ed__f">
					<label for="gbl-edit-club">Club <i>*</i></label>
					<select id="gbl-edit-club" name="club" required>
						<option value="0">Select a club</option>
						<?php if ( ! is_wp_error( $clubs ) ) : foreach ( $clubs as $club ) : ?>
							<option value="<?php echo (int) $club->term_id; ?>"<?php selected( $club_id, $club->term_id ); ?>><?php echo esc_html( gbl_fd_club_name( $club ) ); ?></option>
						<?php endforeach; endif; ?>
					</select>
				</div>
				<div class="gbl-ed__f gbl-ed__wide">
					<label for="gbl-edit-pass">New password</label>
					<input type="password" id="gbl-edit-pass" name="user_pass" autocomplete="new-password" placeholder="Leave blank to keep the current password">
					<small class="gbl-muted">Enter at least 8 characters only if you want to change the password.</small>
				</div>
			</div>
			<div class="gbl-d__btns">
				<button class="gbl-btn" type="submit">Save changes</button>
				<a class="gbl-btn gbl-btn--ghost" href="<?php echo esc_url( gbl_fd_view_url( 'users' ) ); ?>">Cancel</a>
			</div>
		</form>
	</section>
	<?php
}

add_action( 'wp_ajax_gbl_fd_user_edit', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	if ( ! gbl_fd_can( 'gbl_manage_users' ) ) {
		gbl_fd_fail( 'You cannot manage users.', 403 );
	}

	$user_id = absint( gbl_fd_post_input( 'user_id', 0 ) );
	$user    = get_userdata( $user_id );
	$allowed = array( 'gbl_club_member', 'gbl_club_contributor' );
	if ( ! $user || ! array_intersect( $allowed, (array) $user->roles ) ) {
		gbl_fd_fail( 'Club user not found.', 404 );
	}

	$email = sanitize_email( gbl_fd_post_input( 'user_email' ) );
	$role  = sanitize_key( gbl_fd_post_input( 'role' ) );
	$club  = absint( gbl_fd_post_input( 'club', 0 ) );
	$pass  = (string) gbl_fd_post_input( 'user_pass' );

	if ( ! is_email( $email ) ) {
		gbl_fd_fail( 'Enter a valid email address.' );
	}
	$existing_email_user = email_exists( $email );
	if ( $existing_email_user && (int) $existing_email_user !== $user_id ) {
		gbl_fd_fail( 'That email address is already used by another account.' );
	}
	if ( ! in_array( $role, $allowed, true ) ) {
		gbl_fd_fail( 'Choose Club Member or Club Contributor.' );
	}
	if ( ! $club || ! term_exists( $club, 'gbl_club' ) ) {
		gbl_fd_fail( 'Choose a valid club.' );
	}
	if ( '' !== $pass && strlen( $pass ) < 8 ) {
		gbl_fd_fail( 'The new password must be at least 8 characters.' );
	}

	$first = sanitize_text_field( gbl_fd_post_input( 'first_name' ) );
	$last  = sanitize_text_field( gbl_fd_post_input( 'last_name' ) );
	$display_name = trim( $first . ' ' . $last );
	if ( '' === $display_name ) {
		$display_name = $user->user_login;
	}

	$update = array(
		'ID'           => $user_id,
		'user_email'   => $email,
		'first_name'   => $first,
		'last_name'    => $last,
		'display_name' => $display_name,
		'user_url'     => esc_url_raw( gbl_fd_post_input( 'user_url' ) ),
	);
	if ( '' !== $pass ) {
		$update['user_pass'] = $pass;
	}

	$result = wp_update_user( $update );
	if ( is_wp_error( $result ) ) {
		gbl_fd_fail( $result->get_error_message(), 500 );
	}

	$user = get_userdata( $user_id );
	$user->set_role( $role );
	update_user_meta( $user_id, 'gbl_club', $club );
	update_user_meta( $user_id, 'show_admin_bar_front', 'false' );

	wp_send_json_success( array( 'message' => 'User details updated.' ) );
} );

/* -------------------------------------------------------------- delete user */
add_action( 'wp_ajax_gbl_fd_user_delete', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	if ( ! gbl_fd_can( 'gbl_manage_users' ) ) {
		gbl_fd_fail( 'You cannot manage users.', 403 );
	}

	$user_id = absint( gbl_fd_post_input( 'user_id', 0 ) );
	if ( ! $user_id || $user_id === get_current_user_id() ) {
		gbl_fd_fail( 'You cannot delete your own account.' );
	}

	$user    = get_userdata( $user_id );
	$allowed = array( 'gbl_club_member', 'gbl_club_contributor' );
	if ( ! $user || ! array_intersect( $allowed, (array) $user->roles ) ) {
		gbl_fd_fail( 'Only club member or club contributor accounts can be deleted.', 403 );
	}

	// Preserve the user's submissions by transferring them to a site administrator.
	$admins = get_users( array(
		'role'   => 'administrator',
		'number' => 1,
		'fields' => 'ID',
	) );
	if ( empty( $admins ) ) {
		gbl_fd_fail( 'No administrator account was found to receive this user’s content.' );
	}
	if ( ! function_exists( 'wp_delete_user' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	$deleted = wp_delete_user( $user_id, (int) $admins[0] );
	if ( ! $deleted ) {
		gbl_fd_fail( 'The user could not be deleted. Please try again.', 500 );
	}

	wp_send_json_success( array( 'message' => 'User deleted. Their content was reassigned to the site administrator.' ) );
} );


add_action( 'wp_ajax_gbl_fd_user_create', function () {
	check_ajax_referer( 'gbl_fd', 'nonce' );
	if ( ! gbl_fd_can( 'gbl_manage_users' ) || ! current_user_can( 'create_users' ) ) {
		gbl_fd_fail( 'You cannot create users.', 403 );
	}
	if ( ! function_exists( 'get_editable_roles' ) ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
	}
	$login = sanitize_user( gbl_fd_post_input( 'user_login' ), true );
	$email = sanitize_email( gbl_fd_post_input( 'user_email' ) );
	$role  = sanitize_key( gbl_fd_post_input( 'role' ) );
	$pass  = (string) gbl_fd_post_input( 'user_pass' );
	$club  = absint( gbl_fd_post_input( 'club', 0 ) );

	if ( '' === $login || ! validate_username( $login ) ) {
		gbl_fd_fail( 'Enter a valid username (letters, numbers, . _ - @).' );
	}
	if ( username_exists( $login ) ) {
		gbl_fd_fail( 'That username is already taken.' );
	}
	if ( ! is_email( $email ) ) {
		gbl_fd_fail( 'Enter a valid email address.' );
	}
	if ( email_exists( $email ) ) {
		gbl_fd_fail( 'That email address already has an account.' );
	}
	if ( ! array_key_exists( $role, get_editable_roles() ) ) {
		gbl_fd_fail( 'Choose a valid role.' );
	}
	$club_roles = array( 'gbl_club_member', 'gbl_club_contributor' );
	if ( in_array( $role, $club_roles, true ) && ! $club ) {
		gbl_fd_fail( 'Choose a club for this member or contributor.' );
	}
	if ( $club && ! term_exists( $club, 'gbl_club' ) ) {
		gbl_fd_fail( 'Club not found.' );
	}
	$generated = false;
	if ( '' === $pass ) {
		$pass      = wp_generate_password( 14, true, false );
		$generated = true;
	} elseif ( strlen( $pass ) < 8 ) {
		gbl_fd_fail( 'The password must be at least 8 characters.' );
	}
	$first = sanitize_text_field( gbl_fd_post_input( 'first_name' ) );
	$last  = sanitize_text_field( gbl_fd_post_input( 'last_name' ) );
	$uid   = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'user_pass'    => $pass,
		'first_name'   => $first,
		'last_name'    => $last,
		'user_url'     => esc_url_raw( gbl_fd_post_input( 'user_url' ) ),
		'display_name' => trim( $first . ' ' . $last ) ? trim( $first . ' ' . $last ) : $login,
		'role'         => $role,
	) );
	if ( is_wp_error( $uid ) ) {
		gbl_fd_fail( $uid->get_error_message(), 500 );
	}
	if ( $club ) {
		update_user_meta( $uid, 'gbl_club', $club );
	}
	if ( in_array( $role, $club_roles, true ) ) {
		update_user_meta( $uid, 'show_admin_bar_front', 'false' );
	}
	if ( gbl_fd_post_input( 'send_email' ) ) {
		wp_new_user_notification( $uid, null, 'user' );
	}
	$msg = 'User "' . $login . '" created.' . ( $generated ? ' Password: ' . $pass : '' );
	wp_send_json_success( array( 'message' => $msg, 'persist' => $generated ) );
} );
