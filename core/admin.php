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

/* -------------------------------------------------
   2. ประมวลผลการบันทึกการตั้งค่า
   ------------------------------------------------- */
function idb_wpe_admin_handle_save() {
    $is_git_form      = isset( $_POST['idb_wpe_save_git_settings'] );
    $is_elements_form = isset( $_POST['idb_wpe_save_settings'] );

    if ( ! $is_git_form && ! $is_elements_form ) {
        return '';
    }

    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( __( 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้', 'idb-wp-elements' ) );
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
        'icon-box'          => 'Icon Box',
        'image-box'         => 'Image Box',
        'button'            => 'Button',
        'logo-grid'         => 'Logo Grid',
        'pricing-table'     => 'Pricing Table',
        'statistics'        => 'Statistics',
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
        'icon-box'          => array( 'idb_wpe_icon_box',          'ไอคอน + หัวข้อ + คำอธิบาย', '[idb_wpe_icon_box icon="★" title="บริการ" text="คำอธิบาย" color="#0073aa" align="center"]' ),
        'image-box'         => array( 'idb_wpe_image_box',         'รูปภาพ + หัวข้อ + คำอธิบาย + ลิงก์', '[idb_wpe_image_box image="img.jpg" title="หัวข้อ" link="https://example.com" size="md"]' ),
        'button'            => array( 'idb_wpe_button',            'ปุ่มกดหลายรูปแบบ', '[idb_wpe_button text="อ่านต่อ" link="https://example.com" style="primary" size="lg" shape="pill"]' ),
        'logo-grid'         => array( 'idb_wpe_logo_grid',         'โลโก้หลายอันเรียงเป็นกริด', '[idb_wpe_logo_grid logos="a.png|แบรนด์A|https://a.com;b.png|แบรนด์B|https://b.com" cols="4" filter="grayscale" hover="color"]' ),
        'pricing-table'     => array( 'idb_wpe_pricing_table',     'ตารางราคาหลายแผน', '[idb_wpe_pricing_table plans="เบสิก|99|คำอธิบาย|เลือก|https://a.com;โปร|199|คำอธิบาย|เลือก|https://b.com" highlight="โปร" cols="3"]' ),
        'statistics'        => array( 'idb_wpe_statistics',        'สถิติแสดงตัวเลขใหญ่', '[idb_wpe_statistics stats="10|ปีประสบการณ์|500|โครงการ|99|ลูกค้าพึงพอใจ" cols="4"]' ),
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
        <p><strong><?php echo esc_html__( 'เวอร์ชัน:', 'idb-wp-elements' ); ?></strong> 2.0.1</p>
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
