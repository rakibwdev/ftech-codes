<?php
/**
 * All Star: a fifth tab on every club page. Two groups (Men, Women); opening a group shows the
 * certificate images of that club's All Star editions. Editions are managed by administrators in
 * the dashboard (Dashboard -> All Star): add, edit, trash, restore, delete.
 *
 * Data: custom post type gbl_allstar with the club term (gbl_club), meta gbl_as_group (men|women),
 * gbl_as_edition (year or edition label) and gbl_as_certificates (array of image attachment ids).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function gbl_fd_as_groups() {
	return array( 'men' => 'Men', 'women' => 'Women' );
}

add_action( 'init', function () {
	register_post_type( 'gbl_allstar', array(
		'labels'       => array( 'name' => 'All Star Additions', 'singular_name' => 'All Star Addition', 'menu_name' => 'All Star' ),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'menu_icon'    => 'dashicons-awards',
		'supports'     => array( 'title', 'editor' ),
		'show_in_rest' => false,
	) );
	// The same Clubs taxonomy that archive items use.
	if ( taxonomy_exists( 'gbl_club' ) ) {
		register_taxonomy_for_object_type( 'gbl_club', 'gbl_allstar' );
	}
}, 20 );

/* -------------------------------------------------------------------- data */
function gbl_fd_as_cert_ids( $post_id ) {
	$g = get_post_meta( $post_id, 'gbl_as_certificates', true );
	$g = is_array( $g ) ? $g : array();
	$out = array();
	foreach ( $g as $att ) {
		if ( (int) $att && wp_attachment_is_image( (int) $att ) ) {
			$out[] = (int) $att;
		}
	}
	return $out;
}

function gbl_fd_as_year( $post ) {
	$hay = gbl_fd_meta( $post->ID, 'gbl_as_edition' ) . ' ' . $post->post_title;
	return preg_match( '/(19\d\d|20\d\d)/', $hay, $m ) ? (int) $m[1] : 0;
}

// Published editions of one club and group, oldest first (undated last).
function gbl_fd_as_editions( $club_id, $group ) {
	$posts = get_posts( array(
		'post_type'      => 'gbl_allstar',
		'post_status'    => 'publish',
		'posts_per_page' => 100,
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'gbl_as_group', 'value' => $group ) ),
		'tax_query'      => array( array( 'taxonomy' => 'gbl_club', 'field' => 'term_id', 'terms' => array( (int) $club_id ) ) ),
	) );
	usort( $posts, function ( $a, $b ) {
		$ya = gbl_fd_as_year( $a ) ? gbl_fd_as_year( $a ) : 9999;
		$yb = gbl_fd_as_year( $b ) ? gbl_fd_as_year( $b ) : 9999;
		return $ya === $yb ? strcasecmp( $a->post_title, $b->post_title ) : $ya - $yb;
	} );
	return $posts;
}

function gbl_fd_as_count_certs( $editions ) {
	$n = 0;
	foreach ( $editions as $p ) {
		$n += count( gbl_fd_as_cert_ids( $p->ID ) );
	}
	return $n;
}

/* ------------------------------------------------------------ public panel */
function gbl_fd_as_lightbox( $post, $att, $club_name, $group_label ) {
	$full = wp_get_attachment_image_url( $att, 'large' );
	if ( ! $full ) {
		return '';
	}
	$ed   = gbl_fd_meta( $post->ID, 'gbl_as_edition' );
	$out  = '<div class="gbl-lbsrc" id="lb-as-' . (int) $post->ID . '-' . (int) $att . '" hidden>';
	$out .= '<div class="gbl-lb__imgs"><img src="' . esc_url( $full ) . '" alt="' . esc_attr( get_the_title( $post ) . ' certificate' ) . '"></div>';
	$out .= '<h3>' . esc_html( get_the_title( $post ) ) . '</h3><dl><dt>Club</dt><dd>' . esc_html( $club_name ) . '</dd><dt>Group</dt><dd>' . esc_html( $group_label ) . '</dd>';
	if ( '' !== $ed ) {
		$out .= '<dt>Edition</dt><dd>' . esc_html( $ed ) . '</dd>';
	}
	$out .= '</dl>';
	if ( '' !== trim( $post->post_content ) ) {
		$out .= '<div class="gbl-lb__text">' . wp_kses_post( wpautop( $post->post_content ) ) . '</div>';
	}
	return $out . '</div>';
}

// Returns array( count => certificate images in the tab, html => panel markup ).
function gbl_fd_as_panel( $term, $club_name ) {
	$groups = array();
	$total  = 0;
	foreach ( gbl_fd_as_groups() as $key => $label ) {
		$editions = gbl_fd_as_editions( $term->term_id, $key );
		$certs    = gbl_fd_as_count_certs( $editions );
		$total   += $certs;
		$groups[ $key ] = array( 'label' => $label, 'editions' => $editions, 'certs' => $certs );
	}
	$manage = '';
	if ( function_exists( 'gbl_fd_is_admin' ) && gbl_fd_is_admin() ) {
		$manage = '<a class="gbl-b" href="' . esc_url( gbl_fd_view_url( 'allstar', array( 'club' => (int) $term->term_id ) ) ) . '">Manage All Star Additions</a>';
	}
	$out  = '<section class="gbl-cp__panel" id="allstar" role="tabpanel" aria-labelledby="tab-allstar" data-panel="allstar"><div class="gbl-wrap">';
	$out .= '<div class="gbl-cp__ph"><div><h2>All Star</h2><p>Choose Men or Women to see the All Star certificates.</p></div><div class="gbl-cp__add">' . $manage . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput

	$out .= '<div class="gbl-as__choose" role="group" aria-label="All Star groups">';
	foreach ( $groups as $key => $g ) {
		$ed_n  = count( $g['editions'] );
		$out  .= '<button type="button" class="gbl-as__tile gbl-as__tile--' . esc_attr( $key ) . '" data-as-group="' . esc_attr( $key ) . '" aria-pressed="false" aria-controls="allstar-' . esc_attr( $key ) . '">'
			. '<span class="gbl-as__ico" aria-hidden="true">' . '&#9733;' . '</span>'
			. '<span class="gbl-as__name">' . esc_html( $g['label'] ) . '</span>'
			. '<span class="gbl-as__meta">' . (int) $ed_n . ( 1 === $ed_n ? ' edition' : ' editions' ) . ' &middot; ' . (int) $g['certs'] . ( 1 === $g['certs'] ? ' certificate' : ' certificates' ) . '</span></button>';
	}
	$out .= '</div>';

	foreach ( $groups as $key => $g ) {
		$out .= '<div class="gbl-as__group" id="allstar-' . esc_attr( $key ) . '" data-group="' . esc_attr( $key ) . '" role="region" aria-label="' . esc_attr( $g['label'] . ' All Star certificates' ) . '">';
		$out .= '<h3 class="gbl-as__title">' . esc_html( $g['label'] ) . ' All Star Team and certificates</h3>';
		$shown = 0;
		foreach ( $g['editions'] as $p ) {
			$ids = gbl_fd_as_cert_ids( $p->ID );
			if ( ! $ids ) {
				continue;
			}
			$shown++;
			$ed   = gbl_fd_meta( $p->ID, 'gbl_as_edition' );
			$out .= '<div class="gbl-as__edition"><h4>' . esc_html( get_the_title( $p ) ) . ( '' !== $ed && false === stripos( $p->post_title, $ed ) ? ' <small>' . esc_html( $ed ) . '</small>' : '' ) . '</h4>';
			if ( '' !== trim( $p->post_content ) ) {
				$out .= '<p class="gbl-as__note">' . esc_html( wp_trim_words( wp_strip_all_tags( $p->post_content ), 40 ) ) . '</p>';
			}
			$out .= '<div class="gbl-as__grid">';
			foreach ( $ids as $att ) {
				$thumb = wp_get_attachment_image( $att, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) );
				$out  .= '<button type="button" class="gbl-as__cert" data-gbl-lb="as-' . (int) $p->ID . '-' . (int) $att . '">' . $thumb . '</button>'
					. gbl_fd_as_lightbox( $p, $att, $club_name, $g['label'] );
			}
			$out .= '</div></div>';
		}
		if ( ! $shown ) {
			$out .= '<div class="gbl-cp__empty"><p><b>No ' . esc_html( strtolower( $g['label'] ) ) . ' All Star certificates yet.</b> They will appear here when they are added.</p></div>';
		}
		$out .= '</div>';
	}
	$out .= '</div></section>';
	return array( 'count' => $total, 'html' => $out );
}

/* ------------------------------------------------------ dashboard: All Star */
function gbl_fd_view_allstar() {
	if ( ! gbl_fd_is_admin() ) {
		echo '<p class="gbl-empty">Only administrators can manage All Star Additions.</p>';
		return;
	}
	$status = gbl_fd_current_status();
	$club   = isset( $_GET['club'] ) ? absint( $_GET['club'] ) : 0;
	$group  = isset( $_GET['group'] ) ? sanitize_key( wp_unslash( $_GET['group'] ) ) : '';
	$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$args   = array(
		'post_type'      => 'gbl_allstar',
		'post_status'    => ( 'all' === $status ) ? array( 'publish', 'pending', 'draft' ) : $status,
		'posts_per_page' => 20,
		'paged'          => $paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
	);
	if ( $club ) {
		$args['tax_query'] = array( array( 'taxonomy' => 'gbl_club', 'field' => 'term_id', 'terms' => array( $club ) ) );
	}
	if ( isset( gbl_fd_as_groups()[ $group ] ) ) {
		$args['meta_query'] = array( array( 'key' => 'gbl_as_group', 'value' => $group ) );
	} else {
		$group = '';
	}
	$query = new WP_Query( $args );

	gbl_fd_page_head( 'All Star', 'Certificates shown in the All Star tab of each club page. Add an edition for a club, choose Men or Women, then upload its certificate images.', gbl_fd_admin_add_button( 'allstar', 'Add addition' ) );
	echo '<section class="gbl-card"><div class="gbl-toolbar">';
	gbl_fd_status_tabs( 'allstar', $status, array_filter( array( 'club' => $club, 'group' => $group ) ) );
	echo '<form class="gbl-filter" method="get" action="' . esc_url( gbl_fd_dashboard_url() ) . '"><input type="hidden" name="gbl_view" value="allstar"><input type="hidden" name="status" value="' . esc_attr( $status ) . '">';
	echo '<select name="club" onchange="this.form.submit()"><option value="0">All clubs</option>';
	$clubs = get_terms( array( 'taxonomy' => 'gbl_club', 'hide_empty' => false, 'orderby' => 'name' ) );
	if ( ! is_wp_error( $clubs ) ) {
		foreach ( $clubs as $t ) {
			echo '<option value="' . (int) $t->term_id . '"' . selected( $club, $t->term_id, false ) . '>' . esc_html( gbl_fd_club_name( $t ) ) . '</option>';
		}
	}
	echo '</select><select name="group" onchange="this.form.submit()"><option value="">Men and Women</option>';
	foreach ( gbl_fd_as_groups() as $k => $lab ) {
		echo '<option value="' . esc_attr( $k ) . '"' . selected( $group, $k, false ) . '>' . esc_html( $lab ) . '</option>';
	}
	echo '</select></form></div>';

	if ( ! $query->posts ) {
		echo '<p class="gbl-empty">No All Star editions here yet. Press <b>Add addition</b> to create the first one.</p>';
	} else {
		echo '<div class="gbl-tablewrap"><table class="gbl-table"><thead><tr><th>Edition</th><th>Club</th><th>Group</th><th>Edition / year</th><th>Certificates</th><th>Status</th><th>Actions</th></tr></thead><tbody>';
		foreach ( $query->posts as $p ) {
			$ids = gbl_fd_as_cert_ids( $p->ID );
			$gk  = gbl_fd_meta( $p->ID, 'gbl_as_group' );
			$thumbs = '';
			foreach ( array_slice( $ids, 0, 4 ) as $att ) {
				$u = wp_get_attachment_image_url( $att, 'thumbnail' );
				if ( $u ) {
					$thumbs .= '<img class="gbl-thumb gbl-thumb--s" src="' . esc_url( $u ) . '" alt="" loading="lazy">';
				}
			}
			$del = ( 'trash' === $p->post_status ) ? '' : '<a href="#" class="is-danger" data-gbl-purge="' . (int) $p->ID . '">Delete permanently</a>';
			echo '<tr><td><b>' . esc_html( get_the_title( $p ) ) . '</b></td><td>' . gbl_fd_club_chip( gbl_fd_item_club( $p->ID ) ) . '</td><td>' . esc_html( isset( gbl_fd_as_groups()[ $gk ] ) ? gbl_fd_as_groups()[ $gk ] : '-' ) . '</td><td>' . esc_html( gbl_fd_meta( $p->ID, 'gbl_as_edition' ) ) . '</td><td><div class="gbl-thumbs">' . $thumbs . '<small>' . count( $ids ) . ' image' . ( 1 === count( $ids ) ? '' : 's' ) . '</small></div></td><td>' . gbl_fd_badge( $p ) . '</td><td class="gbl-actions"><button type="button" class="gbl-btn gbl-btn--sm" data-gbl-edit="' . (int) $p->ID . '" data-type="allstar">Edit</button>' . gbl_fd_row_menu( $p, $del ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo '</tbody></table></div>';
	}
	gbl_fd_pagination( $query, $paged, array_filter( array( 'gbl_view' => 'allstar', 'status' => $status, 'club' => $club, 'group' => $group ) ) );
	echo '</section>';
}
