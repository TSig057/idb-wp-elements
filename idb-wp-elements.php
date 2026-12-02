<?php
/**
 * Plugin Name: IDB WP Elements
 * Plugin URI:  https://idbthai.com/
 * Description: รวม Website Elements ที่ใช้งานบ่อยและจำเป็นต่อการสร้างเว็บไซต์ พัฒนาเป็นปลั๊กอินแยกอิสระ ไม่ต้องพึ่งพา Elementor หรือ Page Builder ภายนอก ต่อยอดพื้นฐานจาก IDB Post Grid เดิม ให้นำ Elements ไปใช้ซ้ำได้ในหลายหน้าผ่าน Shortcode
 * Version:     2.2.1
 * Author:      TSignature
 * Author URI:  https://idbthai.com/
 * Email:       t.signature89@gmail.com
 * Text Domain: idb-wp-elements
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'IDB_WPE_VERSION', '2.2.1' );
define( 'IDB_WPE_FILE', __FILE__ );
define( 'IDB_WPE_DIR', plugin_dir_path( __FILE__ ) );
define( 'IDB_WPE_URL', plugin_dir_url( __FILE__ ) );

/**
 * โหลด Core Loader ของ IDB WP Elements
 * จัดการ Shortcode ลงทะเบียน และการโหลด CSS/JS เฉพาะหน้าที่มีการใช้งาน (Conditional Asset Loading)
 */
require_once IDB_WPE_DIR . 'core/core-loader.php';

// เริ่มต้นระบบ IDB WP Elements
// (ลงทะเบียน Shared Base Assets และโหลด Element ผ่าน action hooks)
new IDB_WP_Elements_Core();

// โหลด Element files ทั้งหมดจากโฟลเดอร์ elements/ (Phase 1+)
// โครงสร้าง: elements/{element-slug}/{element-slug}.php
$elements_dir = IDB_WPE_DIR . 'elements';
if ( is_dir( $elements_dir ) ) {
    foreach ( glob( $elements_dir . '/*/*.php' ) as $element_file ) {
        // ข้ามไฟล์ security/index.php ที่ไม่ใช่ element
        if ( 'index.php' === basename( $element_file ) ) {
            continue;
        }

        require_once $element_file;
    }
}

// Phase 5: โหลดและเริ่มต้นระบบ Git Update (เช็กเวอร์ชันจาก Git Repository)
require_once IDB_WPE_DIR . 'core/updater.php';
new IDB_WP_Elements_Updater(
    plugin_basename( __FILE__ ),
    'idb-wp-elements',
    IDB_WPE_VERSION
);
