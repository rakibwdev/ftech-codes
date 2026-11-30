<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function frd_all_tags_shortcode( $atts ) {

    static $assets_printed = false;

    $atts = shortcode_atts(
        array(
            'taxonomy'     => 'post_tag',
            'exclude'      => '',
            'min_size'     => 12,
            'max_size'     => 90,
            'hide_empty'   => 'yes',
            'strip_spaces' => 'yes',
            'limit'        => 0,
        ),
        $atts,
        'all_tags'
    );

    // Exclude tags by ID or slug.
    $exclude_ids = array();

    if ( ! empty( $atts['exclude'] ) ) {
        foreach ( array_map( 'trim', explode( ',', $atts['exclude'] ) ) as $item ) {

            if ( $item === '' ) {
                continue;
            }

            if ( is_numeric( $item ) ) {
                $exclude_ids[] = (int) $item;
            } else {
                $term = get_term_by( 'slug', sanitize_title( $item ), $atts['taxonomy'] );
                if ( $term && ! is_wp_error( $term ) ) {
                    $exclude_ids[] = (int) $term->term_id;
                }
            }
        }
    }

    $terms = get_terms(
        array(
            'taxonomy'   => sanitize_key( $atts['taxonomy'] ),
            'hide_empty' => ( $atts['hide_empty'] === 'yes' ),
            'exclude'    => $exclude_ids,
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => (int) $atts['limit'],
        )
    );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return '';
    }

    $counts = wp_list_pluck( $terms, 'count' );
    $min    = min( $counts );
    $max    = max( $counts );
    $smin   = (float) $atts['min_size'];
    $smax   = (float) $atts['max_size'];

    $colors = array(
        '#7B1FA2',
        '#2E8B2E',
        '#1F5FBF',
        '#D32F2F',
        '#E67E22',
        '#1A9E9E',
        '#3F2B96',
        '#8E2C8E',
    );

    $out = '<div class="frd-tags">';

    foreach ( $terms as $term ) {

        $ratio = ( $max > $min ) ? ( $term->count - $min ) / ( $max - $min ) : 0.4;
        $size  = round( $smin + ( $smax - $smin ) * $ratio, 1 );

        $name = $term->name;
        if ( $atts['strip_spaces'] === 'yes' ) {
            $name = str_replace( ' ', '', ucwords( $name ) );
        }

        $link = get_term_link( $term );
        if ( is_wp_error( $link ) ) {
            continue;
        }

        $color = $colors[ $term->term_id % count( $colors ) ];

        $out .= sprintf(
            '<a href="%s" class="frd-tag" title="%s" style="font-size:%spx;color:%s;">%s</a>',
            esc_url( $link ),
            esc_attr( sprintf( _n( '%d post', '%d posts', $term->count ), $term->count ) ),
            esc_attr( $size ),
            esc_attr( $color ),
            esc_html( $name )
        );
    }

    $out .= '</div>';

    if ( ! $assets_printed ) {
        $assets_printed = true;
        $out .= frd_all_tags_assets();
    }

    return $out;
}
add_shortcode( 'all_tags', 'frd_all_tags_shortcode' );


function frd_all_tags_assets() {
    ob_start();
    ?>
    <style>
        .frd-tags {
            position: relative;
            width: 100%;
            max-width: 100%;
            margin: 0 auto;
            text-align: center;
            overflow: hidden;
            font-family: "Segoe UI", "Myriad Pro", "Helvetica Neue", Arial, sans-serif;
        }
        /* No-JS fallback */
        .frd-tag {
            display: inline-block;
            margin: 0 4px;
            line-height: .85;
            font-weight: 500;
            letter-spacing: -.01em;
            text-transform: lowercase;
            text-decoration: none !important;
            white-space: nowrap;
            transition: opacity .2s;
        }
        .frd-tag:hover { opacity: .7; }

        /* JS packed mode */
        .frd-tags.frd-packed .frd-tag {
            position: absolute;
            margin: 0;
            line-height: 1;
        }
    </style>
    <script>
    (function () {
        function pack(box) {
            var items = Array.prototype.slice.call(box.querySelectorAll('.frd-tag'));
            var W = box.clientWidth;
            if (!W) return;

            box.classList.add('frd-packed');
            box.style.height = 'auto';

            var pad = 4;                 // minimum gap between words
            var H = W * 0.55;
            var placed, minY, maxY, failed;

            // Measure once, full box size (no shrinking)
            var sizes = items.map(function (el) {
                el.style.display = '';
                return { w: el.offsetWidth, h: el.offsetHeight };
            });

            for (var attempt = 0; attempt < 40; attempt++) {

                placed = []; minY = Infinity; maxY = -Infinity; failed = false;

                for (var n = 0; n < items.length; n++) {
                    var cw = sizes[n].w;
                    var ch = sizes[n].h;

                    // Random start inside the rectangle
                    var sx = (Math.random() - 0.5) * Math.max(0, W - cw);
                    var sy = (Math.random() - 0.5) * Math.max(0, H - ch);

                    var x = sx, y = sy, ok = false;

                    for (var t = 0; t < 3000; t += 0.1) {
                        var r = t * 0.8;
                        x = sx + r * Math.cos(t) * 1.4;
                        y = sy + r * Math.sin(t) * 0.9;

                        // stay inside the rectangle
                        if (Math.abs(x) + cw / 2 > W / 2) continue;
                        if (Math.abs(y) + ch / 2 > H / 2) continue;

                        ok = true;
                        for (var i = 0; i < placed.length; i++) {
                            var p = placed[i];
                            if (Math.abs(x - p.x) < (cw + p.w) / 2 + pad &&
                                Math.abs(y - p.y) < (ch + p.h) / 2 + pad) {
                                ok = false;
                                break;
                            }
                        }
                        if (ok) break;
                    }

                    if (!ok) { failed = true; break; }

                    placed.push({ x: x, y: y, w: cw, h: ch, el: items[n] });
                    minY = Math.min(minY, y - ch / 2);
                    maxY = Math.max(maxY, y + ch / 2);
                }

                if (!failed) break;
                H *= 1.15;   // not enough room: grow rectangle and retry
            }

            // Hide any word that still could not be placed (never stack at 0,0)
            items.forEach(function (el) { el.style.display = 'none'; });

            box.style.height = Math.ceil(maxY - minY) + 'px';

            placed.forEach(function (p) {
                var el = p.el;
                el.style.display = '';
                el.style.left = (W / 2 + p.x - p.w / 2) + 'px';
                el.style.top  = (p.y - minY - p.h / 2) + 'px';
            });
        }

        function run() {
            document.querySelectorAll('.frd-tags').forEach(pack);
        }

        var timer;
        window.addEventListener('resize', function () {
            clearTimeout(timer);
            timer = setTimeout(run, 200);
        });

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(run);
        } else {
            window.addEventListener('load', run);
        }
    })();
    </script>
    <?php
    return ob_get_clean();
}