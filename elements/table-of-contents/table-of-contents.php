<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Table of Contents Element — Shortcode [idb_wpe_toc]
 * ดึง Heading H2-H4 จากเนื้อหาอัตโนมัติ
 * Phase 2 – Element 3/3
 */

/* -------------------------------------------------
   1. Register Asset
   ------------------------------------------------- */
function idb_wpe_toc_register_assets() {
    if ( ! idb_wpe_is_element_enabled( 'table-of-contents' ) ) {
        return;
    }

    $css_path = plugin_dir_path( __FILE__ ) . 'assets/table-of-contents.css';

    wp_register_style(
        'idb-wpe-toc-css',
        plugins_url( 'assets/table-of-contents.css', __FILE__ ),
        array( 'idb-wpe-base-css' ),
        file_exists( $css_path ) ? filemtime( $css_path ) : '1.0.0',
        'all'
    );
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_toc_register_assets', 10 );

/* -------------------------------------------------
   2. Enqueue เฉพาะหน้าที่มี Shortcode [idb_wpe_toc]
   ------------------------------------------------- */
function idb_wpe_toc_maybe_enqueue() {
    if ( ! is_singular() ) {
        return;
    }

    if ( ! idb_wpe_is_element_enabled( 'table-of-contents' ) ) {
        return;
    }

    global $post;

    if ( $post && has_shortcode( $post->post_content, 'idb_wpe_toc' ) ) {
        wp_enqueue_style( 'idb-wpe-base-css' );
        wp_enqueue_style( 'idb-wpe-toc-css' );
    }
}
add_action( 'wp_enqueue_scripts', 'idb_wpe_toc_maybe_enqueue', 20 );

/* -------------------------------------------------
   3. Ensure asset สำหรับ do_shortcode() ในไฟล์ธีม / widget
   ------------------------------------------------- */
function idb_wpe_toc_ensure_assets() {
    if ( ! idb_wpe_is_element_enabled( 'table-of-contents' ) ) {
        return;
    }

    if ( wp_style_is( 'idb-wpe-toc-css', 'enqueued' ) ) {
        return;
    }

    wp_enqueue_style( 'idb-wpe-base-css' );
    wp_enqueue_style( 'idb-wpe-toc-css' );

    if ( did_action( 'wp_head' ) ) {
        wp_print_styles( array( 'idb-wpe-base-css', 'idb-wpe-toc-css' ) );
    }
}

/* -------------------------------------------------
   4. Helper: แปลงค่า levels และเก็บหัวข้อ + เติม id ให้ heading
   ------------------------------------------------- */
function idb_wpe_toc_parse_levels( $levels_raw ) {
    $allowed_levels = array( '2', '3', '4' );
    $levels         = array();

    foreach ( explode( ',', (string) $levels_raw ) as $level ) {
        $level = trim( $level );
        if ( in_array( $level, $allowed_levels, true ) ) {
            $levels[] = $level;
        }
    }

    return empty( $levels ) ? $allowed_levels : array_values( array_unique( $levels ) );
}

/**
 * สร้าง slug สำหรับ anchor โดยคงอักษรไทย/Unicode ไว้
 * (sanitize_title() ของ WordPress จะ percent-encode ภาษาไทย ทำให้ id กับ href ไม่ตรงกัน)
 */
function idb_wpe_toc_slugify( $text ) {
    $slug = strtolower( trim( (string) $text ) );
    $slug = preg_replace( '/[\s]+/u', '-', $slug );
    $slug = preg_replace( '/[^\p{L}\p{N}\p{M}\-_]+/u', '-', $slug );
    $slug = trim( preg_replace( '/-+/', '-', $slug ), '-' );

    return '' === $slug ? 'toc' : $slug;
}

/**
 * อ่านหัวข้อ H2–H4 จากเนื้อหา และ (ถ้า $inject = true) เติม id ให้ heading
 * ใช้ตัวนับ slug ร่วมกันเพื่อให้ id ไม่ซ้ำและตรงกับสารบัญ
 *
 * @return array{0:string,1:array} [เนื้อหา, รายการหัวข้อ]
 */
function idb_wpe_toc_process_content( $content, $levels, $inject ) {
    $pattern = '/<h([' . implode( '', $levels ) . '])([^>]*)>(.*?)<\/h\1>/is';
    $used    = array();
    $index   = 0;
    $headings = array();

    $result = preg_replace_callback(
        $pattern,
        function ( $match ) use ( &$used, &$index, &$headings, $inject ) {
            $level = (int) $match[1];
            $attrs = $match[2];
            $text  = trim( wp_strip_all_tags( $match[3] ) );

            if ( '' === $text ) {
                return $match[0];
            }

            // ถ้าหัวข้อมี id อยู่แล้ว ให้ใช้ id เดิม
            if ( preg_match( '/\sid=["\']([^"\']+)["\']/i', $attrs, $id_match ) ) {
                $slug = $id_match[1];
            } else {
                $slug = idb_wpe_toc_slugify( $text );

                if ( '' === $slug ) {
                    $slug = 'toc-' . $index;
                }

                $base = $slug;
                $suffix = 2;

                while ( isset( $used[ $slug ] ) ) {
                    $slug = $base . '-' . $suffix;
                    $suffix++;
                }

                if ( $inject ) {
                    $attrs .= ' id="' . esc_attr( $slug ) . '"';
                }
            }

            $used[ $slug ] = true;

            $headings[] = array(
                'level' => $level,
                'text'  => $text,
                'slug'  => $slug,
            );

            $index++;

            return '<h' . $match[1] . $attrs . '>' . $match[3] . '</h' . $match[1] . '>';
        },
        $content
    );

    return array( $result, $headings );
}

/**
 * เติม id ให้หัวข้อในเนื้อหา เพื่อให้ anchor ของ TOC ใช้งานได้จริง
 */
function idb_wpe_toc_inject_heading_ids( $content ) {
    if ( is_admin() || false === strpos( $content, '<h' ) ) {
        return $content;
    }

    $original = $content;
    list( $content, $headings ) = idb_wpe_toc_process_content( $content, array( '2', '3', '4' ), true );

    $post_id = function_exists( 'get_the_ID' ) ? get_the_ID() : 0;

    if ( $post_id ) {
        $GLOBALS['idb_wpe_toc_map'][ $post_id ] = array(
            'hash'     => md5( $original ),
            'headings' => $headings,
        );
    }

    return $content;
}
add_filter( 'the_content', 'idb_wpe_toc_inject_heading_ids', 8 );

/* -------------------------------------------------
   5. Shortcode: [idb_wpe_toc ...]
   ------------------------------------------------- */
function idb_wpe_toc_shortcode( $atts ) {
    $atts = shortcode_atts(
        array(
            'levels'      => '2,3,4',
            'min_headings'=> '2',
            'title'       => 'สารบัญ',
            'collapsible' => 'yes',
        ),
        $atts,
        'idb_wpe_toc'
    );

    $levels_raw   = $atts['levels'];
    $min_headings = absint( $atts['min_headings'] );
    $title        = esc_html( $atts['title'] );
    $collapsible  = idb_wpe_sanitize_bool( $atts['collapsible'], true );
    $levels       = idb_wpe_toc_parse_levels( $levels_raw );

    if ( $min_headings < 1 ) {
        $min_headings = 1;
    }

    global $post;

    if ( ! $post ) {
        return '';
    }

    $post_id = get_the_ID();

    // ใช้ map ที่สร้างจาก the_content filter ก่อน (id ตรงกับที่เติมลงเนื้อหาแล้ว)
    if (
        $post_id
        && ! empty( $GLOBALS['idb_wpe_toc_map'][ $post_id ] )
        && isset( $GLOBALS['idb_wpe_toc_map'][ $post_id ]['hash'] )
        && md5( (string) $post->post_content ) === $GLOBALS['idb_wpe_toc_map'][ $post_id ]['hash']
    ) {
        $all_headings = $GLOBALS['idb_wpe_toc_map'][ $post_id ]['headings'];
    } else {
        // fallback: คำนวณด้วยทุกระดับเพื่อให้ slug/dedupe ตรงกับ filter
        list( , $all_headings ) = idb_wpe_toc_process_content( $post->post_content, array( '2', '3', '4' ), false );
    }

    $headings = array();

    foreach ( $all_headings as $heading ) {
        if ( in_array( (string) $heading['level'], $levels, true ) ) {
            $headings[] = $heading;
        }
    }

    // ถ้าหัวข้อน้อยกว่าที่กำหนด ไม่แสดง TOC
    if ( count( $headings ) < $min_headings ) {
        return '';
    }

    if ( ! idb_wpe_is_element_enabled( 'table-of-contents' ) ) {
        return '';
    }

    idb_wpe_toc_ensure_assets();

    ob_start();
    ?>
    <div class="idb-wpe-toc">
        <?php if ( $collapsible ) : ?>
            <details class="idb-wpe-toc__details" open>
                <summary class="idb-wpe-toc__summary"><?php echo $title; ?></summary>
        <?php else : ?>
            <h2 class="idb-wpe-toc__title"><?php echo $title; ?></h2>
        <?php endif; ?>

        <ul class="idb-wpe-toc__list">
        <?php foreach ( $headings as $heading ) : ?>
            <li class="idb-wpe-toc__item level-<?php echo esc_attr( $heading['level'] ); ?>">
                <a href="#<?php echo esc_attr( $heading['slug'] ); ?>" class="idb-wpe-toc__link"><?php echo esc_html( $heading['text'] ); ?></a>
            </li>
        <?php endforeach; ?>
        </ul>

        <?php if ( $collapsible ) : ?>
            </details>
        <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode( 'idb_wpe_toc', 'idb_wpe_toc_shortcode' );
