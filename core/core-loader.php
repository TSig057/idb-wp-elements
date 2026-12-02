<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

require_once plugin_dir_path( __FILE__ ) . 'icons.php';

/**
 * IDB WP Elements Core Loader
 *
 * - ลงทะเบียน Shared Base Asset (CSS variables, box-sizing, responsive base)
 * - รองรับการเรียก Shortcode ผ่าน do_shortcode() ในไฟล์ธีม หรือ widget
 * - Element files โหลด/ลงทะเบียน asset ของตัวเองผ่าน elements/{slug}/{slug}.php
 */

class IDB_WP_Elements_Core {

    /** @var array รายการ Elements ที่ลงทะเบียนไว้ (key = slug ของ element) */
    private $elements = array();

    public function __construct() {

        // 1. ลงทะเบียน Shared Base Asset (CSS variables, box-sizing, responsive base)
        add_action( 'wp_enqueue_scripts', array( $this, 'register_base_assets' ), 5 );

        // 2. ลงทะเบียน Asset ของทุก Element (register ไว้ล่วงหน้า, enqueue ทีหลังตามเงื่อนไข)
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ), 5 );

        // 3. Enqueue เฉพาะหน้าที่มี Shortcode (แต่ละ Element จัดการเอง)
        add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_assets' ), 20 );

        // 4. Shortcode ตัวกลางสำหรับ Elements ใหม่ (เช่น [idb_wpe_element name="icon-box"])
        add_shortcode( 'idb_wpe_element', array( $this, 'render_element_shortcode' ) );

        // 5. ลงทะเบียนขนาดภาพที่แนะนำ (ใช้กับ Post Grid / Image Grid / Card Grid)
        add_action( 'after_setup_theme', array( $this, 'register_image_sizes' ) );

        // 6. หน้า Admin Settings (Phase 4) ลงทะเบียนใน core/admin.php
    }

    /**
     * ลงทะเบียนขนาดภาพที่แนะนำสำหรับ Element ที่มีรูปภาพ
     */
    public function register_image_sizes() {
        add_image_size( 'idb_wpe_4x3', 800, 600, true );
        add_image_size( 'idb_wpe_16x9', 1280, 720, true );
        add_image_size( 'idb_wpe_1x1', 800, 800, true );
    }

    /**
     * ลงทะเบียน Shared Base Asset (CSS variables, box-sizing, responsive base)
     * Element แต่ละตัวจะ declare dependency เป็น array( 'idb-wpe-base-css' )
     */
    public function register_base_assets() {
        $base_css_path = IDB_WPE_DIR . 'elements/assets/idb-wpe-base.css';

        if ( file_exists( $base_css_path ) ) {
            wp_register_style(
                'idb-wpe-base-css',
                IDB_WPE_URL . 'elements/assets/idb-wpe-base.css',
                array(),
                filemtime( $base_css_path ),
                'all'
            );
        }
    }

    /**
     * Extension point: ลงทะเบียน Asset ของทุก Element (register เฉย ๆ ยังไม่โหลดลงหน้า)
     * ปัจจุบัน Element แต่ละไฟล์ลงทะเบียน asset ของตัวเอง
     */
    public function register_assets() {
        // ไม่มีงานส่วนกลาง: Element files เรียก wp_register_style()/wp_register_script() เอง
    }

    /**
     * Enqueue Asset เฉพาะหน้าที่มี Shortcode ของ Element นั้น (Conditional Asset Loading)
     * ปัจจุบัน Element แต่ละไฟล์ลงทะเบียนและ enqueue asset ของตัวเองที่ priority 10/20
     */
    public function maybe_enqueue_assets() {
        // ไม่มีงานส่วนกลาง: แต่ละ Element ตรวจ has_shortcode() และ enqueue เอง
    }

    /**
     * Shortcode ตัวกลางสำหรับ Render Element ใหม่
     * การใช้งาน: [idb_wpe_element name="icon-box" ...]
     * จะถูกแยกเป็น shortcode เฉพาะแต่ละ element ใน Phase 1+
     */
    public function render_element_shortcode( $atts ) {
        $atts = shortcode_atts(
            array(
                'name' => '',
            ),
            $atts,
            'idb_wpe_element'
        );

        $name = sanitize_key( $atts['name'] );

        if ( empty( $name ) || ! isset( $this->elements[ $name ] ) ) {
            return '';
        }

        $element = $this->elements[ $name ];

        // Enqueue asset ของ element นี้ (ถ้ายังไม่ได้ enqueue)
        if ( ! empty( $element['css_handle'] ) && ! wp_style_is( $element['css_handle'], 'enqueued' ) ) {
            wp_enqueue_style( $element['css_handle'] );
        }

        if ( ! empty( $element['js_handle'] ) && ! wp_script_is( $element['js_handle'], 'enqueued' ) ) {
            wp_enqueue_script( $element['js_handle'] );
        }

        if ( is_callable( $element['callback'] ) ) {
            return call_user_func( $element['callback'], $atts );
        }

        return '';
    }

    /**
     * ลงทะเบียน Element ใหม่เข้าระบบ Core (ใช้โดย Phase 1–4)
     *
     * @param string $slug         slug ของ element (เช่น 'icon-box')
     * @param array  $args         รายละเอียด element
     *                               'shortcode' => ชื่อ shortcode (เช่น 'idb_wpe_icon_box')
     *                               'callback'  => function callback สำหรับ render HTML
     *                               'css_handle'=> handle ของ CSS ที่ลงทะเบียนไว้
     *                               'js_handle' => handle ของ JS ที่ลงทะเบียนไว้ (ถ้ามี)
     */
    public function register_element( $slug, $args ) {
        $this->elements[ $slug ] = wp_parse_args( $args, array(
            'shortcode' => '',
            'callback'  => '',
            'css_handle'=> '',
            'js_handle' => '',
        ) );

        // ลงทะเบียน shortcode เฉพาะของ element นี้
        if ( ! empty( $args['shortcode'] ) && is_callable( $args['callback'] ) ) {
            add_shortcode( $args['shortcode'], $args['callback'] );
        }
    }
}

// โหลดไฟล์ Admin Page (Phase 4: Admin Dashboard & Settings UI)
require_once plugin_dir_path( __FILE__ ) . 'admin.php';

/**
 * แปลง yes/no, true/false, 1/0, on/off เป็น boolean
 * ใช้ร่วมกันในทุก Element (ป้องกันการประกาศฟังก์ชันซ้ำ)
 */
if ( ! function_exists( 'idb_wpe_sanitize_bool' ) ) {
    function idb_wpe_sanitize_bool( $value, $default = false ) {
        $value = strtolower( trim( (string) $value ) );

        if ( in_array( $value, array( '1', 'true', 'yes', 'on' ), true ) ) {
            return true;
        }

        if ( in_array( $value, array( '0', 'false', 'no', 'off' ), true ) ) {
            return false;
        }

        return $default;
    }
}

/**
 * ทำความสะอาดค่าสัดส่วนภาพ: 4-3 | 16-9 | 1-1 | auto
 */
if ( ! function_exists( 'idb_wpe_sanitize_aspect_ratio' ) ) {
    function idb_wpe_sanitize_aspect_ratio( $value, $default = '4-3' ) {
        $value = strtolower( trim( (string) $value ) );
        $value = str_replace( ':', '-', $value );

        return in_array( $value, array( '4-3', '16-9', '1-1', 'auto' ), true ) ? $value : $default;
    }
}

/**
 * แปลงค่าสัดส่วนภาพเป็นค่า CSS aspect-ratio
 */
if ( ! function_exists( 'idb_wpe_aspect_ratio_css' ) ) {
    function idb_wpe_aspect_ratio_css( $ratio ) {
        $ratio = idb_wpe_sanitize_aspect_ratio( $ratio );

        return 'auto' === $ratio ? 'auto' : str_replace( '-', ' / ', $ratio );
    }
}

/**
 * เลือกขนาดภาพที่ตรงกับสัดส่วนภาพ
 */
if ( ! function_exists( 'idb_wpe_image_size_for_ratio' ) ) {
    function idb_wpe_image_size_for_ratio( $ratio ) {
        $ratio = idb_wpe_sanitize_aspect_ratio( $ratio );

        $sizes = array(
            '4-3'  => 'idb_wpe_4x3',
            '16-9' => 'idb_wpe_16x9',
            '1-1'  => 'idb_wpe_1x1',
            'auto' => 'large',
        );

        return isset( $sizes[ $ratio ] ) ? $sizes[ $ratio ] : 'idb_wpe_4x3';
    }
}

/**
 * จำกัดจำนวนคอลัมน์
 */
if ( ! function_exists( 'idb_wpe_sanitize_columns' ) ) {
    function idb_wpe_sanitize_columns( $value, $default = 3, $min = 1, $max = 6 ) {
        $value = absint( $value );

        if ( $value < $min || $value > $max ) {
            return $default;
        }

        return $value;
    }
}

/**
 * ตัดข้อความ Excerpt ตามจำนวนคำ (Thai-aware ผ่าน PHP IntlBreakIterator)
 * ใช้ร่วมกันในทุก Element (ป้องกันการประกาศฟังก์ชันซ้ำ)
 */
if ( ! function_exists( 'idb_wpe_trim_excerpt' ) ) {
    function idb_wpe_trim_excerpt( $text, $limit = 18, $more = '...' ) {
        $text = html_entity_decode(
            wp_strip_all_tags( (string) $text ),
            ENT_QUOTES,
            get_bloginfo( 'charset' )
        );

        $text  = trim( preg_replace( '/\s+/u', ' ', $text ) );
        $limit = max( 1, absint( $limit ) );

        if ( '' === $text ) {
            return '';
        }

        // ใช้ ICU แบ่งคำตามภาษาไทย
        if ( class_exists( 'IntlBreakIterator' ) ) {
            $iterator = IntlBreakIterator::createWordInstance( 'th' );

            if ( $iterator ) {
                $iterator->setText( $text );

                $start      = $iterator->first();
                $word_count = 0;
                $result     = '';
                $truncated  = false;

                foreach ( $iterator as $end ) {
                    $segment = substr( $text, $start, $end - $start );

                    if ( preg_match( '/[\p{L}\p{N}]/u', $segment ) ) {
                        if ( $word_count >= $limit ) {
                            $truncated = true;
                            break;
                        }

                        $word_count++;
                    }

                    $result .= $segment;
                    $start   = $end;
                }

                if ( $truncated ) {
                    return rtrim( $result ) . $more;
                }

                return $result;
            }
        }

        // Fallback กรณีไม่มี PHP Intl
        return wp_trim_words( $text, $limit, $more );
    }
}
