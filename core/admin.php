<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * IDB WP Elements Admin Page
 *
 * - หน้าเมนู "IDB WP Elements" ใน WordPress Admin
 * - เปิด/ปิดการใช้งานแต่ละ Element (ถ้าปิด จะไม่โหลด CSS/JS และ Shortcode จะไม่แสดงผล)
 * - แสดงรายการ Shortcode ตัวอย่างพร้อมปุ่มคัดลอก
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
 * โหลด JS Generator เฉพาะหน้า Admin ของปลั๊กอินนี้เท่านั้น
 */
function idb_wpe_admin_enqueue_generator( $hook_suffix ) {
    if ( 'toplevel_page_idb-wp-elements' !== $hook_suffix ) {
        return;
    }

    $js_path = IDB_WPE_DIR . 'core/assets/admin-generator.js';

    wp_enqueue_script(
        'idb-wpe-admin-generator',
        IDB_WPE_URL . 'core/assets/admin-generator.js',
        array(),
        file_exists( $js_path ) ? filemtime( $js_path ) : IDB_WPE_VERSION,
        true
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
    } else {
        $args['settings-updated'] = 'true';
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
    $settings      = get_option( 'idb_wpe_elements_settings', array() );
    $updated       = isset( $_GET['settings-updated'] ) ? true : false;
    $nonce         = wp_create_nonce( 'idb_wpe_settings' );

    // ข้อมูล Shortcode reference สำหรับแสดงในหน้า admin
    $shortcode_reference = array(
        'icon'              => array( 'idb_wpe_icon',              'ไอคอนเดี่ยวแบบเบา (Inline SVG)', '[idb_wpe_icon icon="star" size="lg" color="#0073aa"]' ),
        'icon-box'          => array( 'idb_wpe_icon_box',          'ไอคอน + หัวข้อ + คำอธิบาย + ลิงก์', '[idb_wpe_icon_box icon="star" title="บริการ" text="คำอธิบาย" link="https://example.com" link_text="อ่านต่อ" color="#0073aa" align="center"]' ),
        'image-box'         => array( 'idb_wpe_image_box',         'รูปภาพ + หัวข้อ + คำอธิบาย + ลิงก์', '[idb_wpe_image_box image="img.jpg" title="หัวข้อ" link="https://example.com" size="md"]' ),
        'button'            => array( 'idb_wpe_button',            'ปุ่มกดหลายรูปแบบ', '[idb_wpe_button text="อ่านต่อ" link="https://example.com" style="primary" size="lg" shape="pill"]' ),
        'logo-grid'         => array( 'idb_wpe_logo_grid',         'โลโก้หลายอันเรียงเป็นกริด', '[idb_wpe_logo_grid logos="a.png|แบรนด์A|https://a.com;b.png|แบรนด์B|https://b.com" cols="4" filter="grayscale" hover="color"]' ),
        'pricing-table'     => array( 'idb_wpe_pricing_table',     'ตารางราคาหลายแผน', '[idb_wpe_pricing_table plans="เบสิก|99|คำอธิบาย|เลือก|https://a.com;โปร|199|คำอธิบาย|เลือก|https://b.com" highlight="โปร" cols="3"]' ),
        'statistics'        => array( 'idb_wpe_statistics',        'สถิติแสดงตัวเลขใหญ่', '[idb_wpe_statistics stats="10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ" cols="4"]' ),
        'post-grid'         => array( 'idb_wpe_post_grid',         'Grid/Masonry บทความจาก WP_Query (รองรับ [idb_post_grid])', '[idb_wpe_post_grid layout="grid" columns="3" posts_per_page="6" category="news" aspect_ratio="4-3" show_image="yes" show_date="yes" show_excerpt="yes" read_more_text="อ่านต่อ"]' ),
        'image-grid'        => array( 'idb_wpe_image_grid',        'แกลเลอรีรูปภาพจาก Attachment IDs', '[idb_wpe_image_grid ids="1,2,3,4" layout="grid" columns="3" size="medium_large" link="none" aspect_ratio="4-3"]' ),
        'card-grid'         => array( 'idb_wpe_card_grid',         'การ์ดเนื้อหาที่กำหนดเอง (Grid/Masonry)', '[idb_wpe_card_grid layout="grid" columns="3" aspect_ratio="4-3"][idb_wpe_card_item image="img.jpg" icon="star" title="หัวข้อ" text="คำอธิบาย" link="https://example.com" link_text="อ่านต่อ"][/idb_wpe_card_grid]' ),
        'related-posts'     => array( 'idb_wpe_related_posts',     'บทความที่เกี่ยวข้อง (จากหมวดหมู่เดียวกัน)', '[idb_wpe_related_posts count="4" cols="4" excerpt_length="20"]' ),
        'breadcrumb'        => array( 'idb_wpe_breadcrumb',        'breadcrumb นำทางจากโครงสร้างหน้า/หมวดหมู่', '[idb_wpe_breadcrumb separator="›" show_home="yes" max_depth="5"]' ),
        'table-of-contents' => array( 'idb_wpe_toc',               'สารบัญจากหัวข้อ H2-H4 ในเนื้อหา', '[idb_wpe_toc levels="2,3" min_headings="2" title="สารบัญ" collapsible="yes"]' ),
        'tabs'              => array( 'idb_wpe_tabs',              'สลับเนื้อหาเป็นแท็บ', '[idb_wpe_tabs tabs="แท็บที่ 1|เนื้อหา 1;แท็บที่ 2|เนื้อหา 2" active="1" type="default"]' ),
        'modal-popup'       => array( 'idb_wpe_modal_popup',       'หน้าต่างโพลอัปแบบโต้ตอบ', '[idb_wpe_modal_popup trigger="เปิดโพลอัป" title="หัวข้อ" content="เนื้อหา" size="md"]' ),
        'copy-to-clipboard' => array( 'idb_wpe_copy_to_clipboard', 'ปุ่มคัดลอกข้อความไปคลิปบอร์ด', '[idb_wpe_copy_to_clipboard text="ข้อความที่ต้องการคัดลอก" button_text="คัดลอก"]' ),
        'image-slider'      => array( 'idb_wpe_image_slider',      'คารูเซลรูปภาพ (autoplay, จุดนำทาง, ปุ่มก่อน/ถัดไป)', '[idb_wpe_image_slider images="img1.jpg|คำอธิบาย1;img2.jpg|คำอธิบาย2" autoplay="yes" interval="5000"]' ),
    );
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

        <?php if ( $updated ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'บันทึกการตั้งค่าเรียบร้อยแล้ว', 'idb-wp-elements' ); ?></p></div>
        <?php endif; ?>

        <form method="post" action="">
            <?php wp_nonce_field( 'idb_wpe_settings', 'idb_wpe_settings_nonce' ); ?>
            <input type="hidden" name="idb_wpe_save_settings" value="1">

            <h2><?php echo esc_html__( 'เปิด/ปิดการใช้งาน Elements', 'idb-wp-elements' ); ?></h2>
            <p><?php echo esc_html__( 'ปิดการใช้งาน Element ที่ไม่ต้องการ จะทำให้ไม่โหลด CSS/JS ของ Element นั้น และ Shortcode จะไม่แสดงผลบนหน้าเว็บ', 'idb-wp-elements' ); ?></p>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                <tr>
                    <th scope="col" class="check-column"><?php echo esc_html__( 'เปิดใช้งาน', 'idb-wp-elements' ); ?></th>
                    <th scope="col"><?php echo esc_html__( 'Element', 'idb-wp-elements' ); ?></th>
                    <th scope="col"><?php echo esc_html__( 'Shortcode', 'idb-wp-elements' ); ?></th>
                    <th scope="col"><?php echo esc_html__( 'สถานะ', 'idb-wp-elements' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ( $element_slugs as $slug => $label ) : ?>
                    <?php $is_enabled = idb_wpe_is_element_enabled( $slug ); ?>
                    <tr>
                        <td class="check-column">
                            <input type="checkbox" name="idb_wpe_element_<?php echo esc_attr( $slug ); ?>" value="1"<?php checked( $is_enabled, true ); ?>>
                        </td>
                        <td><?php echo esc_html( $label ); ?></td>
                        <td><code>idb_wpe_<?php echo esc_html( str_replace( '-', '_', $slug ) ); ?></code></td>
                        <td><?php echo $is_enabled ? esc_html__( 'เปิด', 'idb-wp-elements' ) : esc_html__( 'ปิด', 'idb-wp-elements' ); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <?php submit_button( __( 'บันทึกการตั้งค่า', 'idb-wp-elements' ), 'primary', 'idb_wpe_save_settings' ); ?>
        </form>

        <hr>

        <?php
        /* -------------------------------------------------
           การตั้งค่า Git Update (Phase 5)
           ------------------------------------------------- */
        $git_settings   = get_option( 'idb_wpe_git_update_settings', array() );
        $git_updated    = isset( $_GET['git-settings-updated'] ) ? true : false;
        $git_nonce      = wp_create_nonce( 'idb_wpe_git_settings' );
        $has_git_config = ! empty( $git_settings['github_owner'] ) && ! empty( $git_settings['github_repo'] );
        ?>
        <form method="post" action="">
            <?php wp_nonce_field( 'idb_wpe_git_settings', 'idb_wpe_git_settings_nonce' ); ?>
            <input type="hidden" name="idb_wpe_save_git_settings" value="1">

            <h2><?php echo esc_html__( 'การตั้งค่าอัปเดตผ่าน Git Repository', 'idb-wp-elements' ); ?></h2>
            <p><?php echo esc_html__( 'ระบุข้อมูล Git Repository ของปลั๊กอินเพื่อรับการแจ้งเตือนเวอร์ชันใหม่และอัปเดตผ่านหน้า Plugins ของ WordPress ได้โดยตรง', 'idb-wp-elements' ); ?></p>

            <?php if ( $git_updated ) : ?>
                <div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'บันทึกการตั้งค่า Git เรียบร้อยแล้ว', 'idb-wp-elements' ); ?></p></div>
            <?php endif; ?>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                <tr>
                    <th scope="col"><?php echo esc_html__( 'รายการ', 'idb-wp-elements' ); ?></th>
                    <th scope="col"><?php echo esc_html__( 'ค่า', 'idb-wp-elements' ); ?></th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'เจ้าของ repository (GitHub Owner)', 'idb-wp-elements' ); ?></th>
                    <td>
                        <input type="text" name="idb_wpe_git_owner" class="regular-text"
                               value="<?php echo esc_attr( isset( $git_settings['github_owner'] ) ? $git_settings['github_owner'] : '' ); ?>">
                        <p class="description"><?php echo esc_html__( 'เช่น ชื่อผู้ใช้หรือองค์กรบน GitHub', 'idb-wp-elements' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'ชื่อ repository', 'idb-wp-elements' ); ?></th>
                    <td>
                        <input type="text" name="idb_wpe_git_repo" class="regular-text"
                               value="<?php echo esc_attr( isset( $git_settings['github_repo'] ) ? $git_settings['github_repo'] : '' ); ?>">
                        <p class="description"><?php echo esc_html__( 'ชื่อ repository ที่โฮสต์ปลั๊กอินนี้ (เช่น idb-wp-elements)', 'idb-wp-elements' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__( 'Access Token (สำหรับ Private Repo)', 'idb-wp-elements' ); ?></th>
                    <td>
                        <input type="password" name="idb_wpe_git_token" class="regular-text"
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

            <?php submit_button( __( 'บันทึกการตั้งค่า Git', 'idb-wp-elements' ), 'primary', 'idb_wpe_save_git_settings' ); ?>
        </form>

        <form method="post" action="">
            <?php wp_nonce_field( 'idb_wpe_clear_update_cache', 'idb_wpe_clear_update_cache_nonce' ); ?>
            <input type="hidden" name="idb_wpe_clear_update_cache" value="1">
            <p>
                <button type="submit" class="button"><?php echo esc_html__( 'ล้างแคชและตรวจหาอัปเดตใหม่', 'idb-wp-elements' ); ?></button>
                <span class="description"><?php echo esc_html__( 'ใช้เมื่อเพิ่งมี Release ใหม่แต่หน้า Plugins ยังไม่แสดงอัปเดต', 'idb-wp-elements' ); ?></span>
            </p>
        </form>

        <hr>

        <h2><?php echo esc_html__( 'Shortcode Generator', 'idb-wp-elements' ); ?></h2>
        <p><?php echo esc_html__( 'เลือก Element แล้วกรอกค่า ระบบจะสร้าง Shortcode ให้ทันที (ไม่มีการส่งข้อมูลไปเซิร์ฟเวอร์)', 'idb-wp-elements' ); ?></p>

        <div class="idb-wpe-generator" id="idb-wpe-generator">
            <div class="idb-wpe-gen-notice">
                <strong><?php echo esc_html__( 'ขนาดภาพแนะนำ:', 'idb-wp-elements' ); ?></strong>
                <?php echo esc_html__( '4:3 = 800×600 px (หรือ 1200×900 px), 16:9 = 1280×720 px, 1:1 = 800×800 px — ระบบลงทะเบียนขนาด 4:3 (800×600), 16:9 (1280×720) และ 1:1 (800×800) ไว้แล้ว', 'idb-wp-elements' ); ?>
            </div>

            <div class="idb-wpe-gen-field idb-wpe-gen-field--element">
                <label for="idb-wpe-gen-element"><?php echo esc_html__( 'เลือก Element', 'idb-wp-elements' ); ?></label>
                <select id="idb-wpe-gen-element" data-default="icon">
                    <option value="icon">Icon</option>
                    <option value="icon-box">Icon Box</option>
                    <option value="post-grid">Post Grid</option>
                    <option value="image-grid">Image Grid</option>
                    <option value="card-grid">Card Box Grid</option>
                </select>
            </div>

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
                        <label for="idb-wpe-gen-pg-count">Posts per page</label>
                        <input type="number" id="idb-wpe-gen-pg-count" data-attr="posts_per_page" data-default="6" value="6" min="1" max="24">
                    </div>
                    <div class="idb-wpe-gen-field">
                        <label for="idb-wpe-gen-pg-category">Category (slug)</label>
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
                    <div class="idb-wpe-gen-field">
                        <label for="idb-wpe-gen-pg-ratio">Aspect ratio</label>
                        <select id="idb-wpe-gen-pg-ratio" data-attr="aspect_ratio" data-default="4-3">
                            <option value="4-3" selected>4:3</option>
                            <option value="16-9">16:9</option>
                            <option value="1-1">1:1</option>
                            <option value="auto">auto</option>
                        </select>
                    </div>
                </div>
            </div>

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
                        <p class="description">รูปแบบ: <code>image|icon|title|text|link|link_text</code></p>
                    </div>
                </div>
            </div>

            <div class="idb-wpe-gen-output">
                <label for="idb-wpe-gen-output"><?php echo esc_html__( 'Shortcode ที่สร้าง', 'idb-wp-elements' ); ?></label>
                <textarea id="idb-wpe-gen-output" rows="5" readonly></textarea>
                <p>
                    <button type="button" class="button button-primary" id="idb-wpe-gen-copy"><?php echo esc_html__( 'Copy', 'idb-wp-elements' ); ?></button>
                    <button type="button" class="button" id="idb-wpe-gen-reset"><?php echo esc_html__( 'Reset', 'idb-wp-elements' ); ?></button>
                </p>
            </div>
        </div>

        <hr>

        <h2><?php echo esc_html__( 'รายการ Shortcode ตัวอย่าง', 'idb-wp-elements' ); ?></h2>
        <p><?php echo esc_html__( 'คัดลอก shortcode ด้านล่างไปวางในเนื้อหาหน้าหรือบทความได้ทันที', 'idb-wp-elements' ); ?></p>

        <div class="idb-wpe-shortcode-list">
        <?php foreach ( $shortcode_reference as $slug => $data ) : ?>
            <?php list( $shortcode_name, $description, $example ) = $data; ?>
            <div class="idb-wpe-shortcode-item">
                <div class="idb-wpe-shortcode-info">
                    <strong><?php echo esc_html( $shortcode_name ); ?></strong>
                    <p><?php echo esc_html( $description ); ?></p>
                </div>
                <div class="idb-wpe-shortcode-actions">
                    <input type="text" class="idb-wpe-shortcode-input" value="<?php echo esc_attr( $example ); ?>" readonly>
                    <button type="button" class="button button-small idb-wpe-copy-shortcode" data-clipboard-text="<?php echo esc_attr( $example ); ?>"><?php echo esc_html__( 'คัดลอก', 'idb-wp-elements' ); ?></button>
                </div>
            </div>
        <?php endforeach; ?>
        </div>

        <hr>

        <h2><?php echo esc_html__( 'เกี่ยวกับปลั๊กอิน', 'idb-wp-elements' ); ?></h2>
        <p><?php echo esc_html__( 'IDB WP Elements รวม Website Elements ที่ใช้งานบ่อยไว้ในปลั๊กอินเดียว โหลด Asset เฉพาะหน้าที่ใช้งานจริง รองรับ Responsive Design และอัปเดตผ่าน Git Repository', 'idb-wp-elements' ); ?></p>
        <p><strong><?php echo esc_html__( 'เวอร์ชัน:', 'idb-wp-elements' ); ?></strong> 2.2.1</p>
        <p><strong><?php echo esc_html__( 'Text Domain:', 'idb-wp-elements' ); ?></strong> idb-wp-elements</p>
    </div>

    <style>
    .idb-wpe-shortcode-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin-top: 1rem;
    }
    .idb-wpe-shortcode-item {
        display: flex;
        gap: 1rem;
        align-items: center;
        padding: 1rem;
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    .idb-wpe-shortcode-info {
        flex: 1;
    }
    .idb-wpe-shortcode-info strong {
        display: block;
        font-family: monospace;
        margin-bottom: 0.25rem;
    }
    .idb-wpe-shortcode-actions {
        display: flex;
        gap: 0.5rem;
        align-items: center;
    }
    .idb-wpe-shortcode-input {
        flex: 1;
        font-family: monospace;
        font-size: 0.875rem;
    }

    .idb-wpe-status-ok {
        color: #46b450;
        font-weight: 600;
    }
    .idb-wpe-status-warn {
        color: #b46546;
        font-weight: 600;
    }

    /* Shortcode Generator */
    .idb-wpe-generator {
        max-width: 980px;
        margin-top: 1rem;
        padding: 1rem 1.25rem;
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    .idb-wpe-gen-notice {
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        background: #fff;
        border-left: 4px solid #0073aa;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.04);
    }
    .idb-wpe-gen-field {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
        margin-bottom: 0.75rem;
    }
    .idb-wpe-gen-field label {
        font-weight: 600;
    }
    .idb-wpe-gen-field input[type="text"],
    .idb-wpe-gen-field input[type="url"],
    .idb-wpe-gen-field input[type="number"],
    .idb-wpe-gen-field select,
    .idb-wpe-gen-field textarea,
    .idb-wpe-gen-output textarea {
        width: 100%;
        max-width: 100%;
        font-family: monospace;
    }
    .idb-wpe-gen-field--element {
        max-width: 360px;
    }
    .idb-wpe-gen-field--wide {
        grid-column: 1 / -1;
    }
    .idb-wpe-gen-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.75rem 1rem;
    }
    .idb-wpe-gen-group {
        display: none;
    }
    .idb-wpe-gen-group.is-active {
        display: block;
    }
    .idb-wpe-gen-output {
        margin-top: 1rem;
        padding-top: 1rem;
        border-top: 1px solid #ddd;
    }

    /* Icon Picker */
    .idb-wpe-icon-picker {
        padding: 0.75rem;
        background: #fff;
        border: 1px solid #ccd0d4;
        border-radius: 4px;
    }
    .idb-wpe-icon-picker__search {
        width: 100%;
        margin-bottom: 0.75rem;
    }
    .idb-wpe-icon-picker__grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
        gap: 0.5rem;
        max-height: 320px;
        overflow-y: auto;
        padding: 0.25rem;
    }
    .idb-wpe-icon-picker__item {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.25rem;
        min-height: 72px;
        padding: 0.5rem 0.25rem;
        background: #fff;
        border: 1px solid #dcdcde;
        border-radius: 4px;
        cursor: pointer;
        color: #1d2327;
        font-size: 12px;
        line-height: 1.2;
        word-break: break-word;
    }
    .idb-wpe-icon-picker__item:hover,
    .idb-wpe-icon-picker__item:focus-visible {
        border-color: #2271b1;
        outline: 2px solid #2271b1;
        outline-offset: -2px;
    }
    .idb-wpe-icon-picker__item.is-selected {
        border-color: #2271b1;
        background: #f0f6fc;
        box-shadow: 0 0 0 1px #2271b1 inset;
    }
    .idb-wpe-icon-picker__svg {
        width: 28px;
        height: 28px;
    }
    .idb-wpe-icon-picker__name {
        display: block;
        text-align: center;
    }
    .idb-wpe-icon-picker__item[hidden] {
        display: none;
    }
    .idb-wpe-gen-output label {
        display: block;
        margin-bottom: 0.35rem;
        font-weight: 600;
    }
    @media ( max-width: 782px ) {
        .idb-wpe-gen-grid {
            grid-template-columns: 1fr;
        }
    }
    </style>

    <script>
    ( function() {
        'use strict';
        var buttons = document.querySelectorAll( '.idb-wpe-copy-shortcode' );
        buttons.forEach( function( btn ) {
            btn.addEventListener( 'click', function() {
                var text = btn.getAttribute( 'data-clipboard-text' );
                if ( ! text ) {
                    return;
                }
                if ( navigator.clipboard && window.isSecureContext ) {
                    navigator.clipboard.writeText( text ).then( function() {
                        var original = btn.textContent;
                        btn.textContent = '<?php echo esc_js( __( 'คัดลอกแล้ว', 'idb-wp-elements' ) ); ?>';
                        setTimeout( function() { btn.textContent = original; }, 1500 );
                    });
                } else {
                    var textarea = document.createElement( 'textarea' );
                    textarea.value = text;
                    document.body.appendChild( textarea );
                    textarea.select();
                    document.execCommand( 'copy' );
                    document.body.removeChild( textarea );
                    var original = btn.textContent;
                    btn.textContent = '<?php echo esc_js( __( 'คัดลอกแล้ว', 'idb-wp-elements' ) ); ?>';
                    setTimeout( function() { btn.textContent = original; }, 1500 );
                }
            });
        });
    } )();
    </script>
    <?php
}
