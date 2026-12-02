<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * IDB WP Elements Git Updater
 *
 * ระบบเช็กเวอร์ชันและอัปเดตปลั๊กอินผ่าน Git Repository (GitHub Releases API)
 * รองรับทั้ง Public Repo และ Private Repo (ผ่าน Access Token)
 *
 * หน้าที่หลัก:
 * 1. เช็กเวอร์ชันใหม่จาก GitHub API เมื่อเข้าหน้า Plugins ของ WordPress
 * 2. แจ้งเตือนอัปเดตผ่าน site_transient_update_plugins
 * 3. จัดการข้อมูลรายละเอียดเมื่อผู้ใช้คลิก "ดูรายละเอียด" (plugins_api)
 * 4. ดึง URL ของไฟล์ ZIP จาก GitHub Release asset (สำหรับกดอัปเดตอัตโนมัติ)
 */
class IDB_WP_Elements_Updater {

    /** @var string เส้นทางไฟล์ปลั๊กอิน relativementจาก plugins/ (เช่น idb-wp-elements/idb-wp-elements.php) */
    private $plugin_file;

    /** @var string Slug ของปลั๊กอิน */
    private $plugin_slug;

    /** @var string เวอร์ชันปัจจุบันของปลั๊กอิน */
    private $current_version;

    /** @var string ชื่อผู้ใช้/องค์กรบน GitHub */
    private $github_owner;

    /** @var string ชื่อ repository บน GitHub */
    private $github_repo;

    /** @var string Access Token สำหรับ Private Repo (ถ้ามี) */
    private $access_token;

    /** @var string URL ของ GitHub API สำหรับดู Release ล่าสุด */
    private $api_url;

    /** @var string ชื่อโฟลเดอร์ปลั๊กอิน (ใช้ตอนอัปเดตให้ติดตั้งทับโฟลเดอร์เดิม) */
    private $plugin_dir_name;

    /**
     * IDB_WP_Elements_Updater constructor.
     *
     * @param string $plugin_file     เส้นทางไฟล์ปลั๊กอิน
     * @param string $plugin_slug     Slug ของปลั๊กอิน
     * @param string $current_version เวอร์ชันปัจจุบัน
     */
    public function __construct( $plugin_file, $plugin_slug, $current_version ) {
        $this->plugin_file     = $plugin_file;
        $this->plugin_slug     = $plugin_slug;
        $this->current_version = $current_version;
        $this->plugin_dir_name = dirname( $plugin_file );

        // อ่านการตั้งค่า Git Update จากฐานข้อมูล (ถ้ามี)
        $settings = get_option( 'idb_wpe_git_update_settings', array() );

        $this->github_owner  = isset( $settings['github_owner'] )  ? sanitize_text_field( $settings['github_owner'] )  : '';
        $this->github_repo   = isset( $settings['github_repo'] )   ? sanitize_text_field( $settings['github_repo'] )   : '';
        $this->access_token  = isset( $settings['access_token'] )  ? sanitize_text_field( $settings['access_token'] )  : '';

        $this->api_url = empty( $this->github_owner ) || empty( $this->github_repo )
            ? ''
            : 'https://api.github.com/repos/' . $this->github_owner . '/' . $this->github_repo . '/releases/latest';

        // Hook: เช็กอัปเดตเมื่อ WordPress โหลดหน้า Plugins
        add_filter( 'site_transient_update_plugins', array( $this, 'check_update' ), 10, 1 );

        // Hook: ส่งข้อมูลรายละเอียดปลั๊กอินเมื่อคลิก "ดูรายละเอียด"
        add_filter( 'plugins_api', array( $this, 'plugins_api_info' ), 10, 3 );

        // Hook: จัดชื่อโฟลเดอร์หลังแตก ZIP ให้ตรงกับโฟลเดอร์ปลั๊กอินเดิม
        add_filter( 'upgrader_source_selection', array( $this, 'fix_source_dir' ), 10, 4 );
    }

    /**
     * ดึงข้อมูล Release จาก GitHub โดยแคชไว้ชั่วคราว (ลดการเรียก API ทุกครั้ง)
     *
     * @return array|WP_Error
     */
    private function get_release_data() {
        if ( empty( $this->api_url ) ) {
            return new WP_Error( 'idb_wpe_no_repo', __( 'ยังไม่ได้กำหนดค่า Git Repository', 'idb-wp-elements' ) );
        }

        $cache_key = 'idb_wpe_github_release_' . md5( $this->api_url . '|' . $this->access_token . '|' . get_option( 'idb_wpe_update_cache_version', '1' ) );
        $cached    = get_transient( $cache_key );

        if ( is_array( $cached ) ) {
            return $cached;
        }

        $response = $this->github_api_request( $this->api_url );

        if ( ! is_wp_error( $response ) ) {
            set_transient( $cache_key, $response, 15 * MINUTE_IN_SECONDS );
        }

        return $response;
    }

    /**
     * ตรวจสอบเวอร์ชันใหม่จาก GitHub API และเพิ่มเข้าไปใน update transient
     *
     * @param object $transient อ็อบเจกต์ transient ของ WordPress
     * @return object
     */
    public function check_update( $transient ) {
        // ถ้ายังไม่ได้ตั้งค่า Git Repo ให้ข้าม
        if ( empty( $this->api_url ) ) {
            return $transient;
        }

        /*
         * WordPress อาจส่งค่า false มาให้ filter นี้ (เช่น ระหว่างการอัปเดต
         * เมื่อ transient ถูก clear) จึงต้องแปลงเป็น object ก่อนเขียน property
         * เพื่อป้องกัน Fatal error: Attempt to modify property "response" on bool
         */
        $original_transient = $transient;
        $is_object          = is_object( $transient );

        if ( ! $is_object ) {
            $transient = (object) array( 'response' => array() );
        }

        if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
            $transient->response = array();
        }

        // ถ้ามีข้อมูลอัปเดตอยู่แล้ว ให้ข้าม
        if ( isset( $transient->response[ $this->plugin_file ] ) ) {
            return $transient;
        }

        $response = $this->get_release_data();

        if ( is_wp_error( $response ) || empty( $response['tag_name'] ) ) {
            return $is_object ? $transient : $original_transient;
        }

        $remote_version = ltrim( $response['tag_name'], 'v' );

        // เปรียบเทียบเวอร์ชัน: ถ้าเวอร์ชันใหม่มากกว่าปัจจุบัน ให้แจ้งอัปเดต
        if ( version_compare( $this->current_version, $remote_version, '<' ) ) {
            $download_url = $this->get_download_url( $response );

            $transient->response[ $this->plugin_file ] = (object) array(
                'id'           => $this->plugin_file,
                'slug'         => $this->plugin_slug,
                'plugin'       => $this->plugin_file,
                'new_version'  => $remote_version,
                'url'          => 'https://github.com/' . $this->github_owner . '/' . $this->github_repo,
                'package'      => $download_url,
                'tested'       => get_bloginfo( 'version' ),
                'requires'     => '5.0',
                'requires_php' => '7.0',
                'author'       => 'TSignature',
                'author_uri'   => 'https://idbthai.com/',
                'description'  => sprintf(
                    __( 'มีเวอร์ชันใหม่ของ IDB WP Elements (%s) พร้อมอัปเดตจาก Git Repository', 'idb-wp-elements' ),
                    $remote_version
                ),
            );

            // ล้าง no_update เดิม (ถ้ามี) เพื่อไม่ให้ WordPress คิดว่าปลั๊กอินเป็นเวอร์ชันล่าสุดแล้ว
            if ( isset( $transient->no_update ) && is_array( $transient->no_update ) ) {
                unset( $transient->no_update[ $this->plugin_file ] );
            }
        }

        // ถ้าเดิมเป็น false และไม่มีอัปเดต ให้คืนค่าเดิมเพื่อไม่ให้กระทบ flow ของ WordPress
        if ( ! $is_object && empty( $transient->response ) ) {
            return $original_transient;
        }

        return $transient;
    }

    /**
     * ดึง URL ของไฟล์ ZIP สำหรับดาวน์โหลดอัปเดต
     * จะหาจาก GitHub Release asset ก่อน ถ้าไม่มีจะใช้ที่เก็บโค้ดของ GitHub
     *
     * @param array $response ข้อมูลจาก GitHub API
     * @return string
     */
    private function get_download_url( $response ) {
        // หา asset ที่เป็นไฟล์ ZIP จาก Release
        if ( ! empty( $response['assets'] ) && is_array( $response['assets'] ) ) {
            foreach ( $response['assets'] as $asset ) {
                $name = isset( $asset['name'] ) ? $asset['name'] : '';
                if ( preg_match( '/\.zip$/i', $name ) ) {
                    return isset( $asset['browser_download_url'] ) ? $asset['browser_download_url'] : '';
                }
            }
        }

        // Fallback: ZIP ของ tag ที่ release อ้างอิง (โฟลเดอร์ข้างในจะถูก rename โดย fix_source_dir)
        if ( ! empty( $response['tag_name'] ) ) {
            return 'https://github.com/' . $this->github_owner . '/' . $this->github_repo . '/archive/refs/tags/' . rawurlencode( $response['tag_name'] ) . '.zip';
        }

        return 'https://github.com/' . $this->github_owner . '/' . $this->github_repo . '/archive/refs/heads/main.zip';
    }

    /**
     * เปลี่ยนชื่อโฟลเดอร์ที่แตกจาก ZIP ให้ตรงกับโฟลเดอร์ปลั๊กอินเดิม
     * เพื่อให้ WordPress อัปเดตทับปลั๊กอินเดิมได้ ไม่ติดตั้งเป็นปลั๊กอินใหม่
     *
     * @param string       $source        โฟลเดอร์ต้นทางหลังแตก ZIP
     * @param string       $remote_source โฟลเดอร์ทำงานของ upgrader
     * @param WP_Upgrader  $upgrader      อ็อบเจกต์ upgrader
     * @param array        $hook_extra    ข้อมูลเพิ่มเติม
     * @return string
     */
    public function fix_source_dir( $source, $remote_source, $upgrader, $hook_extra = array() ) {
        if ( empty( $hook_extra['plugin'] ) || $hook_extra['plugin'] !== $this->plugin_file ) {
            return $source;
        }

        if ( empty( $this->plugin_dir_name ) || '.' === $this->plugin_dir_name ) {
            return $source;
        }

        global $wp_filesystem;

        if ( ! $wp_filesystem ) {
            return $source;
        }

        $desired = trailingslashit( dirname( $source ) ) . $this->plugin_dir_name;

        if ( untrailingslashit( $source ) === untrailingslashit( $desired ) ) {
            return $source;
        }

        if ( $wp_filesystem->move( $source, $desired, true ) ) {
            return trailingslashit( $desired );
        }

        return $source;
    }

    /**
     * ส่งคำขอไปยัง GitHub API (รองรับ Private Repo ผ่าน Access Token)
     *
     * @param string $url URL ของ API endpoint
     * @return array|WP_Error
     */
    private function github_api_request( $url ) {
        $args = array(
            'timeout'    => 15,
            'user-agent' => 'IDB-WP-Elements-Updater/' . $this->current_version,
            'headers'    => array(
                'Accept' => 'application/vnd.github.v3+json',
            ),
        );

        if ( ! empty( $this->access_token ) ) {
            $args['headers']['Authorization'] = 'token ' . $this->access_token;
        }

        $response = wp_remote_get( $url, $args );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );

        if ( 200 !== $code ) {
            return new WP_Error( 'github_api_error', sprintf( __( 'GitHub API ตอบกลับรหัส %s', 'idb-wp-elements' ), $code ) );
        }

        $data = json_decode( $body, true );

        if ( ! is_array( $data ) ) {
            return new WP_Error( 'github_api_parse', __( 'ไม่สามารถแปลงข้อมูลจาก GitHub API ได้', 'idb-wp-elements' ) );
        }

        return $data;
    }

    /**
     * จัดการข้อมูลเมื่อผู้ใช้คลิก "ดูรายละเอียด" ในบัตรอัปเดตปลั๊กอิน
     *
     * @param mixed   $res   ผลลัพธ์เดิมจาก WordPress
     * @param string  $action กระทบ (ปกติคือ 'plugin_information')
     * @param object  $args   อาร์กิวเมนต์ที่ส่งมา
     * @return mixed|object
     */
    public function plugins_api_info( $res, $action, $args ) {
        if ( ! isset( $args->slug ) || $args->slug !== $this->plugin_slug ) {
            return $res;
        }

        if ( empty( $this->api_url ) ) {
            return $res;
        }

        $response = $this->get_release_data();

        if ( is_wp_error( $response ) || empty( $response['tag_name'] ) ) {
            return $res;
        }

        $remote_version = ltrim( $response['tag_name'], 'v' );
        $release_notes  = isset( $response['body'] ) ? $response['body'] : __( 'ไม่มีบันทึกการเปลี่ยนแปลง', 'idb-wp-elements' );

        return (object) array(
            'name'       => 'IDB WP Elements',
            'slug'       => $this->plugin_slug,
            'version'    => $remote_version,
            'author'     => 'TSignature',
            'author_uri' => 'https://idbthai.com/',
            'requires'   => '5.0',
            'requires_php' => '7.0',
            'tested'     => get_bloginfo( 'version' ),
            'homepage'   => 'https://github.com/' . $this->github_owner . '/' . $this->github_repo,
            'downloaded' => 0,
            'banners'    => array(),
            'banners_rtl'=> array(),
            'sections'   => array(
                'description' => wp_kses_post( $release_notes ),
                'changelog'   => wp_kses_post( $release_notes ),
            ),
        );
    }
}
