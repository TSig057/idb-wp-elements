<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * IDB WP Elements Admin Page
 *
 * - หน้าเมนู "IDB WP Elements" ใน WordPress Admin
 * - แบ่งเป็น 3 Tabs: Shortcode Generator / Elements / Git Update
 * - เปิด/ปิดการใช้งานแต่ละ Element (ถ้าปิด จะไม่โหลด CSS/JS และ Shortcode จะไม่แสดงผล)
 */

/* -------------------------------------------------
   1. ลงทะเบียน Menu หน้าตั้งค่า
   ------------------------------------------------- */
function idb_wpe_admin_menu() {
    add_menu_page(
        __( 'IDB WP Elements Settings', 'idb-wp-elements' ),
        'IDB WP Elements',
        'manage_options',
        'idb-wp-elements',
        'idb_wpe_admin_page_render',
        'dashicons-admin-generic',
        56
    );
}
add_action( 'admin_menu', 'idb_wpe_admin_menu', 20 );

/**
 * โหลด CSS/JS เฉพาะหน้า Admin ของปลั๊กอินนี้เท่านั้น
 */
function idb_wpe_admin_enqueue_generator( $hook_suffix ) {
    if ( 'toplevel_page_idb-wp-elements' !== $hook_suffix ) {
        return;
    }

    $css_path = IDB_WPE_DIR . 'core/assets/admin.css';
    $js_path  = IDB_WPE_DIR . 'core/assets/admin-generator.js';

    wp_enqueue_style(
        'idb-wpe-admin',
        IDB_WPE_URL . 'core/assets/admin.css',
        array(),
        file_exists( $css_path ) ? filemtime( $css_path ) : IDB_WPE_VERSION,
        'all'
    );

    wp_enqueue_script(
        'idb-wpe-admin-generator',
        IDB_WPE_URL . 'core/assets/admin-generator.js',
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : IDB_WPE_VERSION,
        true
    );

    wp_localize_script(
        'idb-wpe-admin-generator',
        'idbWpeAdmin',
        array(
            'copyText'   => __( 'Copy', 'idb-wp-elements' ),
            'copiedText' => __( 'คัดลอกแล้ว', 'idb-wp-elements' ),
            'copiedNotice' => __( 'คัดลอก Shortcode แล้ว', 'idb-wp-elements' ),
        )
    );
}
add_action( 'admin_enqueue_scripts', 'idb_wpe_admin_enqueue_generator' );

/* -------------------------------------------------
   2. ประมวลผลการบันทึกการตั้งค่า
   ------------------------------------------------- */
function idb_wpe_clear_update_cache() {
    // เปลี่ยน cache version เพื่อให้ GitHub release cache key ใหม่
    update_option( 'idb_wpe_update_cache_version', (string) time() );

    // ล้าง WordPress update transient เพื่อให้ตรวจหาอัปเดตใหม่ทันที
    delete_site_transient( 'update_plugins' );

    if ( function_exists( 'wp_clean_plugins_cache' ) ) {
        wp_clean_plugins_cache( false );
    }
}

function idb_wpe_admin_handle_save() {
    $is_git_form      = isset( $_POST['idb_wpe_save_git_settings'] );
    $is_elements_form = isset( $_POST['idb_wpe_save_settings'] );
    $is_cache_form    = isset( $_POST['idb_wpe_clear_update_cache'] );

    if ( ! $is_git_form && ! $is_elements_form && ! $is_cache_form ) {
        return '';
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้', 'idb-wp-elements' ) );
    }

    /* -------------------------------------------------
       ล้างแคชและตรวจหาอัปเดตใหม่
       ------------------------------------------------- */
    if ( $is_cache_form ) {
        if ( ! isset( $_POST['idb_wpe_clear_update_cache_nonce'] ) || ! wp_verify_nonce( $_POST['idb_wpe_clear_update_cache_nonce'], 'idb_wpe_clear_update_cache' ) ) {
            wp_die( __( 'ตรวจสอบความปลอดภัยไม่ผ่าน', 'idb-wp-elements' ) );
        }

        idb_wpe_clear_update_cache();

        return 'cache';
    }

    /* -------------------------------------------------
       บันทึกการตั้งค่า Git Update (Phase 5)
       ------------------------------------------------- */
    if ( $is_git_form ) {
        if ( ! isset( $_POST['idb_wpe_git_settings_nonce'] ) || ! wp_verify_nonce( $_POST['idb_wpe_git_settings_nonce'], 'idb_wpe_git_settings' ) ) {
            wp_die( __( 'ตรวจสอบความปลอดภัยไม่ผ่าน', 'idb-wp-elements' ) );
        }

        $git_settings = array(
            'github_owner' => isset( $_POST['idb_wpe_git_owner'] ) ? sanitize_text_field( wp_unslash( $_POST['idb_wpe_git_owner'] ) ) : '',
            'github_repo'  => isset( $_POST['idb_wpe_git_repo'] )  ? sanitize_text_field( wp_unslash( $_POST['idb_wpe_git_repo'] ) )  : '',
            'access_token' => isset( $_POST['idb_wpe_git_token'] ) ? sanitize_text_field( wp_unslash( $_POST['idb_wpe_git_token'] ) ) : '',
        );

        update_option( 'idb_wpe_git_update_settings', $git_settings );

        return 'git';
    }

    /* -------------------------------------------------
       บันทึกการเปิด/ปิด Elements
       ------------------------------------------------- */
    if ( ! isset( $_POST['idb_wpe_settings_nonce'] ) || ! wp_verify_nonce( $_POST['idb_wpe_settings_nonce'], 'idb_wpe_settings' ) ) {
        wp_die( __( 'ตรวจสอบความปลอดภัยไม่ผ่าน', 'idb-wp-elements' ) );
    }

    $element_slugs = idb_wpe_get_all_element_slugs();
    $settings      = array();

    foreach ( $element_slugs as $slug => $label ) {
        $key = 'idb_wpe_element_' . $slug;
        $settings[ $slug ] = isset( $_POST[ $key ] ) ? true : false;
    }

    update_option( 'idb_wpe_elements_settings', $settings );

    return 'elements';
}

/**
 * บันทึกการตั้งค่าผ่าน admin_init (ก่อนส่ง header) แล้ว redirect กลับหน้าตั้งค่า
 */
function idb_wpe_admin_maybe_save() {
    if ( ! isset( $_GET['page'] ) || 'idb-wp-elements' !== $_GET['page'] ) {
        return;
    }

    $saved = idb_wpe_admin_handle_save();

    if ( ! $saved ) {
        return;
    }

    if ( 'cache' === $saved ) {
        wp_safe_redirect( add_query_arg( 'force-check', '1', admin_url( 'plugins.php' ) ) );
        exit;
    }

    $args = array( 'page' => 'idb-wp-elements' );

    if ( 'git' === $saved ) {
        $args['git-settings-updated'] = 'true';
        $args['tab']                  = 'git';
    } else {
        $args['settings-updated'] = 'true';
        $args['tab']              = 'elements';
    }

    wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
    exit;
}
add_action( 'admin_init', 'idb_wpe_admin_maybe_save' );

/* -------------------------------------------------
   3. ดึงรายการ element slugs ทั้งหมด (key = slug, value = ชื่อแสดง)
   ------------------------------------------------- */
function idb_wpe_get_all_element_slugs() {
    return array(
        'icon'              => 'Icon',
        'icon-box'          => 'Icon Box',
        'image-box'         => 'Image Box',
        'button'            => 'Button',
        'logo-grid'         => 'Logo Grid',
        'pricing-table'     => 'Pricing Table',
        'statistics'        => 'Statistics',
        'post-grid'         => 'Post Grid',
        'image-grid'        => 'Image Grid',
        'card-grid'         => 'Card Box Grid',
        'related-posts'     => 'Related Posts',
        'breadcrumb'        => 'Breadcrumb',
        'table-of-contents' => 'Table of Contents',
        'tabs'              => 'Tabs',
        'modal-popup'       => 'Modal Popup',
        'copy-to-clipboard' => 'Copy to Clipboard',
        'image-slider'      => 'Image Slider',
        'hero'              => 'Hero Section',
    );
}

/* -------------------------------------------------
   4. ตรวจสอบว่า element เปิดใช้งานหรือไม่
   (ใช้โดย element files แต่ละตัว และ admin page)
   ------------------------------------------------- */
function idb_wpe_is_element_enabled( $slug ) {
    $settings = get_option( 'idb_wpe_elements_settings', array() );

    // ค่าเริ่มต้น: เปิดใช้งานทุก element (ถ้ายังไม่มีการตั้งค่าในฐานข้อมูล)
    if ( ! isset( $settings[ $slug ] ) ) {
        return true;
    }

    return (bool) $settings[ $slug ];
}

/**
 * แสดง Icon Picker สำหรับหน้า Shortcode Generator
 *
 * @param string $field_id ID ของ hidden input
 * @param string $selected ไอคอนที่เลือกอยู่
 * @param string $attr     ชื่อ attribute ใน shortcode
 * @param string $default  ค่าเริ่มต้นเมื่อกด Reset
 */
function idb_wpe_admin_render_icon_picker( $field_id, $selected = 'star', $attr = 'icon', $default = 'star' ) {
    $icons = idb_wpe_get_icon_library();

    echo '<div class="idb-wpe-icon-picker" data-icon-picker>';
    echo '<input type="hidden" id="' . esc_attr( $field_id ) . '" data-attr="' . esc_attr( $attr ) . '" data-default="' . esc_attr( $default ) . '" value="' . esc_attr( $selected ) . '">';
    echo '<input type="search" class="idb-wpe-icon-picker__search" placeholder="' . esc_attr__( 'ค้นหาไอคอน...', 'idb-wp-elements' ) . '" aria-label="' . esc_attr__( 'ค้นหาไอคอน', 'idb-wp-elements' ) . '">';
    echo '<div class="idb-wpe-icon-picker__grid" role="listbox" aria-label="' . esc_attr__( 'เลือกไอคอน', 'idb-wp-elements' ) . '">';

    foreach ( $icons as $name => $data ) {
        $is_selected = ( $name === $selected );
        $classes     = 'idb-wpe-icon-picker__item' . ( $is_selected ? ' is-selected' : '' );

        echo '<button type="button" class="' . esc_attr( $classes ) . '" data-icon="' . esc_attr( $name ) . '" title="' . esc_attr( $data['label'] ) . '" role="option" aria-selected="' . ( $is_selected ? 'true' : 'false' ) . '">';
        echo idb_wpe_render_icon( $name, array( 'class' => 'idb-wpe-icon-picker__svg' ) );
        echo '<span class="idb-wpe-icon-picker__name">' . esc_html( $name ) . '</span>';
        echo '</button>';
    }

    echo '</div>';
    echo '</div>';
}

/* -------------------------------------------------
   5. Render หน้าตั้งค่า
   ------------------------------------------------- */
function idb_wpe_admin_page_render() {
    $element_slugs = idb_wpe_get_all_element_slugs();

    $git_settings   = get_option( 'idb_wpe_git_update_settings', array() );
    $has_git_config = ! empty( $git_settings['github_owner'] ) && ! empty( $git_settings['github_repo'] );

    // กำหนด Tab เริ่มต้น (รองรับ redirect หลังบันทึก)
    $active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'generator';

    if ( isset( $_GET['settings-updated'] ) ) {
        $active_tab = 'elements';
    } elseif ( isset( $_GET['git-settings-updated'] ) ) {
        $active_tab = 'git';
    }

    if ( ! in_array( $active_tab, array( 'generator', 'elements', 'git' ), true ) ) {
        $active_tab = 'generator';
    }

    $tabs = array(
        'generator' => __( 'Shortcode Generator', 'idb-wp-elements' ),
        'elements'  => __( 'Elements', 'idb-wp-elements' ),
        'git'       => __( 'Git Update', 'idb-wp-elements' ),
    );

    $elements_updated = isset( $_GET['settings-updated'] ) ? true : false;
    $git_updated      = isset( $_GET['git-settings-updated'] ) ? true : false;
    ?>
    <div class="wrap idb-wpe-admin-wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        <p class="idb-wpe-admin-intro">
            <?php echo esc_html__( 'สร้าง Shortcode, เปิด/ปิดการใช้งาน Elements และตั้งค่าการอัปเดตผ่าน Git Repository ได้จากแท็บด้านล่าง', 'idb-wp-elements' ); ?>
        </p>

        <div class="idb-wpe-tabs" data-idb-wpe-tabs>
            <div class="idb-wpe-tabs__nav" role="tablist" aria-label="<?php echo esc_attr__( 'เมนูตั้งค่าปลั๊กอิน', 'idb-wp-elements' ); ?>">
                <?php foreach ( $tabs as $tab_key => $tab_label ) : ?>
                    <?php $is_active = ( $active_tab === $tab_key ); ?>
                    <button
                        type="button"
                        class="idb-wpe-tabs__tab<?php echo $is_active ? ' is-active' : ''; ?>"
                        id="idb-wpe-tab-<?php echo esc_attr( $tab_key ); ?>"
                        role="tab"
                        aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>"
                        aria-controls="idb-wpe-panel-<?php echo esc_attr( $tab_key ); ?>"
                        tabindex="<?php echo $is_active ? '0' : '-1'; ?>"
                        data-tab="<?php echo esc_attr( $tab_key ); ?>"
                    ><?php echo esc_html( $tab_label ); ?></button>
                <?php endforeach; ?>
            </div>

            <!-- =========================================================
                 TAB 1: Shortcode Generator
                 ========================================================= -->
            <div
                class="idb-wpe-panel<?php echo 'generator' === $active_tab ? ' is-active' : ''; ?>"
                id="idb-wpe-panel-generator"
                role="tabpanel"
                aria-labelledby="idb-wpe-tab-generator"
                <?php echo 'generator' === $active_tab ? '' : 'hidden'; ?>
            >
                <div class="idb-wpe-card">
                    <h2 class="idb-wpe-card__title"><?php echo esc_html__( 'Shortcode Generator', 'idb-wp-elements' ); ?></h2>
                    <p class="idb-wpe-card__desc"><?php echo esc_html__( 'เลือก Element แล้วกรอกค่า ระบบจะสร้าง Shortcode ให้ทันทีด้วย Vanilla JS (ไม่มีการส่งข้อมูลไปเซิร์ฟเวอร์)', 'idb-wp-elements' ); ?></p>

                    <div class="idb-wpe-generator" id="idb-wpe-generator">
                        <div class="idb-wpe-gen-notice">
                            <strong><?php echo esc_html__( 'ขนาดภาพแนะนำ:', 'idb-wp-elements' ); ?></strong>
                            <?php echo esc_html__( '4:3 = 800×600 px (หรือ 1200×900 px), 16:9 = 1280×720 px, 1:1 = 800×800 px', 'idb-wp-elements' ); ?>
                        </div>

                        <div class="idb-wpe-gen-field idb-wpe-gen-field--element">
                            <label for="idb-wpe-gen-element"><?php echo esc_html__( 'เลือก Element', 'idb-wp-elements' ); ?></label>
                            <select id="idb-wpe-gen-element" data-default="post-grid">
                                <option value="post-grid" selected>Post Grid</option>
                                <option value="image-slider">Image Slider</option>
                                <option value="hero">Hero Section</option>
                                <option value="icon">Icon</option>
                                <option value="icon-box">Icon Box</option>
                                <option value="image-grid">Image Grid</option>
                                <option value="card-grid">Card Box Grid</option>
                            </select>
                        </div>

                        <!-- Post Grid -->
                        <div class="idb-wpe-gen-group" data-element="post-grid">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-layout">Layout</label>
                                    <select id="idb-wpe-gen-pg-layout" data-attr="layout" data-default="grid">
                                        <option value="grid" selected>grid</option>
                                        <option value="masonry">masonry</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-columns">Columns</label>
                                    <input type="number" id="idb-wpe-gen-pg-columns" data-attr="columns" data-default="3" value="3" min="1" max="4">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-ratio">Aspect ratio</label>
                                    <select id="idb-wpe-gen-pg-ratio" data-attr="aspect_ratio" data-default="4-3">
                                        <option value="4-3" selected>4:3</option>
                                        <option value="16-9">16:9</option>
                                        <option value="1-1">1:1</option>
                                        <option value="auto">auto</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-count">Posts per page</label>
                                    <input type="number" id="idb-wpe-gen-pg-count" data-attr="posts_per_page" data-default="6" value="6" min="1" max="24">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-category">Category (slug หรือ ID)</label>
                                    <input type="text" id="idb-wpe-gen-pg-category" data-attr="category" data-default="">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-orderby">Order by</label>
                                    <select id="idb-wpe-gen-pg-orderby" data-attr="orderby" data-default="date">
                                        <option value="date" selected>date</option>
                                        <option value="title">title</option>
                                        <option value="rand">rand</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-order">Order</label>
                                    <select id="idb-wpe-gen-pg-order" data-attr="order" data-default="DESC">
                                        <option value="DESC" selected>DESC</option>
                                        <option value="ASC">ASC</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-image">Show image</label>
                                    <select id="idb-wpe-gen-pg-image" data-attr="show_image" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-date">Show date</label>
                                    <select id="idb-wpe-gen-pg-date" data-attr="show_date" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-excerpt">Show excerpt</label>
                                    <select id="idb-wpe-gen-pg-excerpt" data-attr="show_excerpt" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-excerpt-length">Excerpt length</label>
                                    <input type="number" id="idb-wpe-gen-pg-excerpt-length" data-attr="excerpt_length" data-default="18" value="18" min="1" max="100">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-pg-more">Read more text</label>
                                    <input type="text" id="idb-wpe-gen-pg-more" data-attr="read_more_text" data-default="อ่านต่อ" value="อ่านต่อ">
                                </div>
                            </div>
                        </div>

                        <!-- Image Slider -->
                        <div class="idb-wpe-gen-group" data-element="image-slider">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-is-images">Images (1 บรรทัด = 1 รูป)</label>
                                    <textarea id="idb-wpe-gen-is-images" data-attr="images" data-default="https://example.com/slide-1.jpg|สไลด์ที่ 1|https://example.com;https://example.com/slide-2.jpg|สไลด์ที่ 2|" rows="4">https://example.com/slide-1.jpg|สไลด์ที่ 1|https://example.com;https://example.com/slide-2.jpg|สไลด์ที่ 2|</textarea>
                                    <p class="description"><?php echo esc_html__( 'รูปแบบ: url|คำอธิบาย|ลิงก์;url|คำอธิบาย|ลิงก์', 'idb-wp-elements' ); ?></p>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-is-autoplay">Autoplay</label>
                                    <select id="idb-wpe-gen-is-autoplay" data-attr="autoplay" data-default="no">
                                        <option value="no" selected>no</option>
                                        <option value="yes">yes</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-is-interval">Interval (ms)</label>
                                    <input type="number" id="idb-wpe-gen-is-interval" data-attr="interval" data-default="5000" value="5000" min="1000" step="500">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-is-dots">Show dots</label>
                                    <select id="idb-wpe-gen-is-dots" data-attr="show_dots" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-is-arrows">Show arrows</label>
                                    <select id="idb-wpe-gen-is-arrows" data-attr="show_arrows" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-is-loop">Loop</label>
                                    <select id="idb-wpe-gen-is-loop" data-attr="loop" data-default="yes">
                                        <option value="yes" selected>yes</option>
                                        <option value="no">no</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Hero Section -->
                        <div class="idb-wpe-gen-group" data-element="hero">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-layout">Layout</label>
                                    <select id="idb-wpe-gen-hero-layout" data-attr="layout" data-default="split">
                                        <option value="split" selected>split</option>
                                        <option value="center">center</option>
                                        <option value="minimal">minimal</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-title-tag">Title tag</label>
                                    <select id="idb-wpe-gen-hero-title-tag" data-attr="title_tag" data-default="h1">
                                        <option value="h1" selected>h1</option>
                                        <option value="h2">h2</option>
                                        <option value="h3">h3</option>
                                        <option value="h4">h4</option>
                                        <option value="h5">h5</option>
                                        <option value="h6">h6</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-badge">Badge</label>
                                    <input type="text" id="idb-wpe-gen-hero-badge" data-attr="badge" data-default="" placeholder="โปรโมชั่น">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-title">Title</label>
                                    <input type="text" id="idb-wpe-gen-hero-title" data-attr="title" data-default="" placeholder="หัวข้อ Hero">
                                </div>
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-hero-subtitle">Subtitle</label>
                                    <textarea id="idb-wpe-gen-hero-subtitle" data-attr="subtitle" data-default="" rows="2" placeholder="คำโปรยสั้น ๆ"></textarea>
                                </div>
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-hero-image">Image (Attachment ID หรือ URL)</label>
                                    <input type="text" id="idb-wpe-gen-hero-image" data-attr="image" data-default="" placeholder="12 หรือ https://example.com/hero.jpg">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-btn-text">Button text</label>
                                    <input type="text" id="idb-wpe-gen-hero-btn-text" data-attr="btn_text" data-default="" placeholder="อ่านต่อ">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-btn-url">Button URL</label>
                                    <input type="url" id="idb-wpe-gen-hero-btn-url" data-attr="btn_url" data-default="" placeholder="https://example.com">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-btn2-text">Button 2 text</label>
                                    <input type="text" id="idb-wpe-gen-hero-btn2-text" data-attr="btn2_text" data-default="" placeholder="ติดต่อเรา">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-btn2-url">Button 2 URL</label>
                                    <input type="url" id="idb-wpe-gen-hero-btn2-url" data-attr="btn2_url" data-default="" placeholder="https://example.com/contact">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-overlay">Overlay (0 - 1)</label>
                                    <input type="number" id="idb-wpe-gen-hero-overlay" data-attr="overlay" data-default="0.5" value="0.5" min="0" max="1" step="0.1">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-min-height">Min height</label>
                                    <input type="text" id="idb-wpe-gen-hero-min-height" data-attr="min_height" data-default="420px" value="420px" placeholder="420px">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-bg">Background color (hex)</label>
                                    <input type="text" id="idb-wpe-gen-hero-bg" data-attr="bg_color" data-default="" placeholder="#0f172a">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-hero-text">Text color (hex)</label>
                                    <input type="text" id="idb-wpe-gen-hero-text" data-attr="text_color" data-default="" placeholder="#ffffff">
                                </div>
                            </div>
                        </div>

                        <!-- Icon -->
                        <div class="idb-wpe-gen-group" data-element="icon">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-icon"><?php echo esc_html__( 'เลือกไอคอน', 'idb-wp-elements' ); ?></label>
                                    <?php idb_wpe_admin_render_icon_picker( 'idb-wpe-gen-icon', 'star', 'icon', 'star' ); ?>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-icon-size">Size</label>
                                    <select id="idb-wpe-gen-icon-size" data-attr="size" data-default="md">
                                        <option value="sm">sm</option>
                                        <option value="md" selected>md</option>
                                        <option value="lg">lg</option>
                                        <option value="xl">xl</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-icon-color">Color (hex)</label>
                                    <input type="text" id="idb-wpe-gen-icon-color" data-attr="color" data-default="" placeholder="#0073aa">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-icon-link">Link</label>
                                    <input type="url" id="idb-wpe-gen-icon-link" data-attr="link" data-default="" placeholder="https://example.com">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-icon-label">Label (aria-label)</label>
                                    <input type="text" id="idb-wpe-gen-icon-label" data-attr="label" data-default="">
                                </div>
                            </div>
                        </div>

                        <!-- Icon Box -->
                        <div class="idb-wpe-gen-group" data-element="icon-box">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-box-icon"><?php echo esc_html__( 'เลือกไอคอน', 'idb-wp-elements' ); ?></label>
                                    <?php idb_wpe_admin_render_icon_picker( 'idb-wpe-gen-box-icon', 'star', 'icon', 'star' ); ?>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-title">Title</label>
                                    <input type="text" id="idb-wpe-gen-box-title" data-attr="title" data-default="หัวข้อ" value="หัวข้อ">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-text">Text</label>
                                    <input type="text" id="idb-wpe-gen-box-text" data-attr="text" data-default="คำอธิบาย" value="คำอธิบาย">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-link">Link</label>
                                    <input type="url" id="idb-wpe-gen-box-link" data-attr="link" data-default="" placeholder="https://example.com">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-link-text">Link Text</label>
                                    <input type="text" id="idb-wpe-gen-box-link-text" data-attr="link_text" data-default="อ่านต่อ">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-color">Color (hex)</label>
                                    <input type="text" id="idb-wpe-gen-box-color" data-attr="color" data-default="" placeholder="#0073aa">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-size">Size</label>
                                    <select id="idb-wpe-gen-box-size" data-attr="size" data-default="md">
                                        <option value="sm">sm</option>
                                        <option value="md" selected>md</option>
                                        <option value="lg">lg</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-box-align">Align</label>
                                    <select id="idb-wpe-gen-box-align" data-attr="align" data-default="left">
                                        <option value="left" selected>left</option>
                                        <option value="center">center</option>
                                        <option value="right">right</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Image Grid -->
                        <div class="idb-wpe-gen-group" data-element="image-grid">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-ig-ids">Attachment IDs (คั่นด้วย comma)</label>
                                    <input type="text" id="idb-wpe-gen-ig-ids" data-attr="ids" data-default="" placeholder="1,2,3,4">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-ig-layout">Layout</label>
                                    <select id="idb-wpe-gen-ig-layout" data-attr="layout" data-default="grid">
                                        <option value="grid" selected>grid</option>
                                        <option value="masonry">masonry</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-ig-columns">Columns</label>
                                    <input type="number" id="idb-wpe-gen-ig-columns" data-attr="columns" data-default="3" value="3" min="1" max="6">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-ig-size">Image size</label>
                                    <select id="idb-wpe-gen-ig-size" data-attr="size" data-default="medium_large">
                                        <option value="thumbnail">thumbnail</option>
                                        <option value="medium">medium</option>
                                        <option value="medium_large" selected>medium_large</option>
                                        <option value="large">large</option>
                                        <option value="full">full</option>
                                        <option value="idb_wpe_4x3">idb_wpe_4x3</option>
                                        <option value="idb_wpe_16x9">idb_wpe_16x9</option>
                                        <option value="idb_wpe_1x1">idb_wpe_1x1</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-ig-link">Link</label>
                                    <select id="idb-wpe-gen-ig-link" data-attr="link" data-default="none">
                                        <option value="none" selected>none</option>
                                        <option value="file">file</option>
                                        <option value="attachment">attachment</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-ig-ratio">Aspect ratio</label>
                                    <select id="idb-wpe-gen-ig-ratio" data-attr="aspect_ratio" data-default="4-3">
                                        <option value="4-3" selected>4:3</option>
                                        <option value="16-9">16:9</option>
                                        <option value="1-1">1:1</option>
                                        <option value="auto">auto</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Card Box Grid -->
                        <div class="idb-wpe-gen-group" data-element="card-grid">
                            <div class="idb-wpe-gen-grid">
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-cg-layout">Layout</label>
                                    <select id="idb-wpe-gen-cg-layout" data-attr="layout" data-default="grid">
                                        <option value="grid" selected>grid</option>
                                        <option value="masonry">masonry</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-cg-columns">Columns</label>
                                    <input type="number" id="idb-wpe-gen-cg-columns" data-attr="columns" data-default="3" value="3" min="1" max="6">
                                </div>
                                <div class="idb-wpe-gen-field">
                                    <label for="idb-wpe-gen-cg-ratio">Aspect ratio</label>
                                    <select id="idb-wpe-gen-cg-ratio" data-attr="aspect_ratio" data-default="4-3">
                                        <option value="4-3" selected>4:3</option>
                                        <option value="16-9">16:9</option>
                                        <option value="1-1">1:1</option>
                                        <option value="auto">auto</option>
                                    </select>
                                </div>
                                <div class="idb-wpe-gen-field idb-wpe-gen-field--wide">
                                    <label for="idb-wpe-gen-cg-items">Card items (1 บรรทัด = 1 การ์ด)</label>
                                    <textarea id="idb-wpe-gen-cg-items" data-attr="items" data-default="/wp-content/uploads/service.jpg|star|ชื่อการ์ด|คำอธิบายการ์ด|https://example.com|อ่านต่อ" rows="5">/wp-content/uploads/service.jpg|star|ชื่อการ์ด|คำอธิบายการ์ด|https://example.com|อ่านต่อ</textarea>
                                    <p class="description"><?php echo esc_html__( 'รูปแบบ: image|icon|title|text|link|link_text', 'idb-wp-elements' ); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="idb-wpe-gen-output">
                            <label for="idb-wpe-gen-output"><?php echo esc_html__( 'Shortcode ที่สร้าง', 'idb-wp-elements' ); ?></label>
                            <textarea id="idb-wpe-gen-output" rows="5" readonly></textarea>
                            <div class="idb-wpe-gen-output__actions">
                                <button type="button" class="button button-primary" id="idb-wpe-gen-copy"><?php echo esc_html__( 'Copy', 'idb-wp-elements' ); ?></button>
                                <button type="button" class="button" id="idb-wpe-gen-reset"><?php echo esc_html__( 'Reset', 'idb-wp-elements' ); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =========================================================
                 TAB 2: Elements
                 ========================================================= -->
            <div
                class="idb-wpe-panel<?php echo 'elements' === $active_tab ? ' is-active' : ''; ?>"
                id="idb-wpe-panel-elements"
                role="tabpanel"
                aria-labelledby="idb-wpe-tab-elements"
                <?php echo 'elements' === $active_tab ? '' : 'hidden'; ?>
            >
                <div class="idb-wpe-card">
                    <h2 class="idb-wpe-card__title"><?php echo esc_html__( 'เปิด/ปิดการใช้งาน Elements', 'idb-wp-elements' ); ?></h2>
                    <p class="idb-wpe-card__desc"><?php echo esc_html__( 'ปิดการใช้งาน Element ที่ไม่ต้องการ จะทำให้ไม่โหลด CSS/JS ของ Element นั้น และ Shortcode จะไม่แสดงผลบนหน้าเว็บ', 'idb-wp-elements' ); ?></p>

                    <?php if ( $elements_updated ) : ?>
                        <div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'บันทึกการตั้งค่าเรียบร้อยแล้ว', 'idb-wp-elements' ); ?></p></div>
                    <?php endif; ?>

                    <form method="post" action="">
                        <?php wp_nonce_field( 'idb_wpe_settings', 'idb_wpe_settings_nonce' ); ?>
                        <input type="hidden" name="idb_wpe_save_settings" value="1">

                        <div class="idb-wpe-table-scroll">
                            <table class="widefat idb-wpe-elements-table">
                                <thead>
                                <tr>
                                    <th scope="col" class="idb-wpe-cell-check"><?php echo esc_html__( 'เปิดใช้งาน', 'idb-wp-elements' ); ?></th>
                                    <th scope="col" class="idb-wpe-cell-name"><?php echo esc_html__( 'Element', 'idb-wp-elements' ); ?></th>
                                    <th scope="col" class="idb-wpe-cell-shortcode"><?php echo esc_html__( 'Shortcode', 'idb-wp-elements' ); ?></th>
                                    <th scope="col" class="idb-wpe-cell-status"><?php echo esc_html__( 'สถานะ', 'idb-wp-elements' ); ?></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ( $element_slugs as $slug => $label ) : ?>
                                    <?php $is_enabled = idb_wpe_is_element_enabled( $slug ); ?>
                                    <tr>
                                        <td class="idb-wpe-cell-check">
                                            <input type="checkbox" name="idb_wpe_element_<?php echo esc_attr( $slug ); ?>" value="1"<?php checked( $is_enabled, true ); ?>>
                                        </td>
                                        <td class="idb-wpe-cell-name"><?php echo esc_html( $label ); ?></td>
                                        <td class="idb-wpe-cell-shortcode"><code class="idb-wpe-code">idb_wpe_<?php echo esc_html( str_replace( '-', '_', $slug ) ); ?></code></td>
                                        <td class="idb-wpe-cell-status">
                                            <?php if ( $is_enabled ) : ?>
                                                <span class="idb-wpe-badge idb-wpe-badge--on"><?php echo esc_html__( 'เปิด', 'idb-wp-elements' ); ?></span>
                                            <?php else : ?>
                                                <span class="idb-wpe-badge idb-wpe-badge--off"><?php echo esc_html__( 'ปิด', 'idb-wp-elements' ); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="idb-wpe-card__footer">
                            <?php submit_button( __( 'บันทึกการตั้งค่า', 'idb-wp-elements' ), 'primary', 'idb_wpe_save_settings', false ); ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- =========================================================
                 TAB 3: Git Update
                 ========================================================= -->
            <div
                class="idb-wpe-panel<?php echo 'git' === $active_tab ? ' is-active' : ''; ?>"
                id="idb-wpe-panel-git"
                role="tabpanel"
                aria-labelledby="idb-wpe-tab-git"
                <?php echo 'git' === $active_tab ? '' : 'hidden'; ?>
            >
                <div class="idb-wpe-card">
                    <h2 class="idb-wpe-card__title"><?php echo esc_html__( 'การตั้งค่าอัปเดตผ่าน Git Repository', 'idb-wp-elements' ); ?></h2>
                    <p class="idb-wpe-card__desc"><?php echo esc_html__( 'ระบุข้อมูล Git Repository ของปลั๊กอินเพื่อรับการแจ้งเตือนเวอร์ชันใหม่และอัปเดตผ่านหน้า Plugins ของ WordPress ได้โดยตรง', 'idb-wp-elements' ); ?></p>

                    <?php if ( $git_updated ) : ?>
                        <div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'บันทึกการตั้งค่า Git เรียบร้อยแล้ว', 'idb-wp-elements' ); ?></p></div>
                    <?php endif; ?>

                    <form method="post" action="">
                        <?php wp_nonce_field( 'idb_wpe_git_settings', 'idb_wpe_git_settings_nonce' ); ?>
                        <input type="hidden" name="idb_wpe_save_git_settings" value="1">

                        <table class="widefat idb-wpe-git-table">
                            <tbody>
                            <tr>
                                <th scope="row"><?php echo esc_html__( 'เจ้าของ repository (GitHub Owner)', 'idb-wp-elements' ); ?></th>
                                <td>
                                    <input type="text" name="idb_wpe_git_owner" class="regular-text idb-wpe-git-table__field"
                                           value="<?php echo esc_attr( isset( $git_settings['github_owner'] ) ? $git_settings['github_owner'] : '' ); ?>">
                                    <p class="description"><?php echo esc_html__( 'เช่น ชื่อผู้ใช้หรือองค์กรบน GitHub', 'idb-wp-elements' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php echo esc_html__( 'ชื่อ repository', 'idb-wp-elements' ); ?></th>
                                <td>
                                    <input type="text" name="idb_wpe_git_repo" class="regular-text idb-wpe-git-table__field"
                                           value="<?php echo esc_attr( isset( $git_settings['github_repo'] ) ? $git_settings['github_repo'] : '' ); ?>">
                                    <p class="description"><?php echo esc_html__( 'ชื่อ repository ที่โฮสต์ปลั๊กอินนี้ (เช่น idb-wp-elements)', 'idb-wp-elements' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php echo esc_html__( 'Access Token (สำหรับ Private Repo)', 'idb-wp-elements' ); ?></th>
                                <td>
                                    <input type="password" name="idb_wpe_git_token" class="regular-text idb-wpe-git-table__field"
                                           value="<?php echo esc_attr( isset( $git_settings['access_token'] ) ? $git_settings['access_token'] : '' ); ?>">
                                    <p class="description"><?php echo esc_html__( 'ถ้า repository เป็นแบบ Private ให้สร้าง Personal Access Token และวางไว้ที่นี่ ถ้าเป็น Public Repo สามารถเว้นว่างไว้ได้', 'idb-wp-elements' ); ?></p>
                                </td>
                            </tr>
                            <tr>
                                <th scope="row"><?php echo esc_html__( 'สถานะการตั้งค่า', 'idb-wp-elements' ); ?></th>
                                <td>
                                    <?php if ( $has_git_config ) : ?>
                                        <span class="idb-wpe-status-ok"><?php echo esc_html__( 'กำหนดค่า Git Repository แล้ว', 'idb-wp-elements' ); ?></span>
                                    <?php else : ?>
                                        <span class="idb-wpe-status-warn"><?php echo esc_html__( 'ยังไม่ได้กำหนดค่า Git Repository', 'idb-wp-elements' ); ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            </tbody>
                        </table>

                        <div class="idb-wpe-card__footer">
                            <?php submit_button( __( 'บันทึกการตั้งค่า Git', 'idb-wp-elements' ), 'primary', 'idb_wpe_save_git_settings', false ); ?>
                        </div>
                    </form>
                </div>

                <div class="idb-wpe-card">
                    <h2 class="idb-wpe-card__title"><?php echo esc_html__( 'ล้างแคชและตรวจหาอัปเดตใหม่', 'idb-wp-elements' ); ?></h2>
                    <p class="idb-wpe-card__desc"><?php echo esc_html__( 'ใช้เมื่อเพิ่งมี Release ใหม่แต่หน้า Plugins ยังไม่แสดงอัปเดต ระบบจะล้าง transient และพาไปหน้า Plugins พร้อมตรวจหาอัปเดตใหม่ทันที', 'idb-wp-elements' ); ?></p>

                    <form method="post" action="">
                        <?php wp_nonce_field( 'idb_wpe_clear_update_cache', 'idb_wpe_clear_update_cache_nonce' ); ?>
                        <input type="hidden" name="idb_wpe_clear_update_cache" value="1">
                        <p class="idb-wpe-inline-actions">
                            <button type="submit" class="button"><?php echo esc_html__( 'ล้างแคชและตรวจหาอัปเดตใหม่', 'idb-wp-elements' ); ?></button>
                        </p>
                    </form>
                </div>
            </div>
        </div>

        <div class="idb-wpe-admin-footer">
            <p>
                <span class="idb-wpe-admin-footer__strong">IDB WP Elements</span> —
                <?php echo esc_html__( 'รวม Website Elements ที่ใช้งานบ่อยไว้ในปลั๊กอินเดียว โหลด Asset เฉพาะหน้าที่ใช้งานจริง รองรับ Responsive Design และอัปเดตผ่าน Git Repository', 'idb-wp-elements' ); ?>
            </p>
            <p>
                <strong><?php echo esc_html__( 'เวอร์ชัน:', 'idb-wp-elements' ); ?></strong> <?php echo esc_html( IDB_WPE_VERSION ); ?> ·
                <strong><?php echo esc_html__( 'Text Domain:', 'idb-wp-elements' ); ?></strong> idb-wp-elements
            </p>
        </div>
    </div>
    <?php
}
