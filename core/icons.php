<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * IDB WP Elements — Central Inline SVG Icon Library
 *
 * ไอคอนทั้งหมดเป็น SVG เส้น (stroke="currentColor") viewBox 24x24
 * ไม่โหลด Font Library ภายนอก และใช้ร่วมกันได้ทุก Element
 */

if ( ! function_exists( 'idb_wpe_get_icon_library' ) ) {
    function idb_wpe_get_icon_library() {
        static $icons = null;

        if ( null !== $icons ) {
            return $icons;
        }

        $icons = array(
            // UI & Navigation
            'home'            => array( 'label' => 'Home', 'svg' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>' ),
            'search'          => array( 'label' => 'Search', 'svg' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>' ),
            'menu'            => array( 'label' => 'Menu', 'svg' => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>' ),
            'close'           => array( 'label' => 'Close', 'svg' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>' ),
            'check'           => array( 'label' => 'Check', 'svg' => '<path d="M20 6 9 17l-5-5"/>' ),
            'check-circle'    => array( 'label' => 'Check Circle', 'svg' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>' ),
            'plus'            => array( 'label' => 'Plus', 'svg' => '<path d="M5 12h14"/><path d="M12 5v14"/>' ),
            'minus'           => array( 'label' => 'Minus', 'svg' => '<path d="M5 12h14"/>' ),
            'arrow-right'     => array( 'label' => 'Arrow Right', 'svg' => '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>' ),
            'arrow-left'      => array( 'label' => 'Arrow Left', 'svg' => '<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>' ),
            'chevron-down'    => array( 'label' => 'Chevron Down', 'svg' => '<path d="m6 9 6 6 6-6"/>' ),
            'chevron-right'   => array( 'label' => 'Chevron Right', 'svg' => '<path d="m9 18 6-6-6-6"/>' ),
            'external-link'   => array( 'label' => 'External Link', 'svg' => '<path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>' ),
            'link'            => array( 'label' => 'Link', 'svg' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>' ),
            'copy'            => array( 'label' => 'Copy', 'svg' => '<rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>' ),
            'download'        => array( 'label' => 'Download', 'svg' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>' ),
            'upload'          => array( 'label' => 'Upload', 'svg' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" x2="12" y1="3" y2="15"/>' ),
            'share'           => array( 'label' => 'Share', 'svg' => '<path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/><polyline points="16 6 12 2 8 6"/><line x1="12" x2="12" y1="2" y2="15"/>' ),
            'filter'          => array( 'label' => 'Filter', 'svg' => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>' ),
            'settings'        => array( 'label' => 'Settings', 'svg' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>' ),

            // Contact & Social
            'phone'           => array( 'label' => 'Phone', 'svg' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>' ),
            'mail'            => array( 'label' => 'Mail', 'svg' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>' ),
            'map-pin'         => array( 'label' => 'Map Pin', 'svg' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>' ),
            'clock'           => array( 'label' => 'Clock', 'svg' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>' ),
            'calendar'        => array( 'label' => 'Calendar', 'svg' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>' ),
            'globe'           => array( 'label' => 'Globe', 'svg' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>' ),
            'message-circle'  => array( 'label' => 'Message Circle', 'svg' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>' ),
            'send'            => array( 'label' => 'Send', 'svg' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>' ),
            'user'            => array( 'label' => 'User', 'svg' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>' ),
            'users'           => array( 'label' => 'Users', 'svg' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' ),

            // Business & Features
            'star'            => array( 'label' => 'Star', 'svg' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>' ),
            'heart'           => array( 'label' => 'Heart', 'svg' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>' ),
            'shield-check'    => array( 'label' => 'Shield Check', 'svg' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>' ),
            'award'           => array( 'label' => 'Award', 'svg' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>' ),
            'zap'             => array( 'label' => 'Zap', 'svg' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>' ),
            'sparkles'        => array( 'label' => 'Sparkles', 'svg' => '<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/><path d="M5 3v4"/><path d="M19 17v4"/><path d="M3 5h4"/><path d="M17 19h4"/>' ),
            'thumbs-up'       => array( 'label' => 'Thumbs Up', 'svg' => '<path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>' ),
            'rocket'          => array( 'label' => 'Rocket', 'svg' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>' ),
            'target'          => array( 'label' => 'Target', 'svg' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>' ),
            'trending-up'     => array( 'label' => 'Trending Up', 'svg' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>' ),
            'briefcase'       => array( 'label' => 'Briefcase', 'svg' => '<rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>' ),
            'layers'          => array( 'label' => 'Layers', 'svg' => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 17.65-9.17 4.16a2 2 0 0 1-1.66 0L2 17.65"/><path d="m22 12.65-9.17 4.16a2 2 0 0 1-1.66 0L2 12.65"/>' ),
            'grid'            => array( 'label' => 'Grid', 'svg' => '<rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/>' ),

            // Commerce & Content
            'shopping-cart'   => array( 'label' => 'Shopping Cart', 'svg' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>' ),
            'shopping-bag'    => array( 'label' => 'Shopping Bag', 'svg' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>' ),
            'tag'             => array( 'label' => 'Tag', 'svg' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>' ),
            'credit-card'     => array( 'label' => 'Credit Card', 'svg' => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>' ),
            'gift'            => array( 'label' => 'Gift', 'svg' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>' ),
            'image'           => array( 'label' => 'Image', 'svg' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>' ),
            'video'           => array( 'label' => 'Video', 'svg' => '<path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5"/><rect x="2" y="6" width="14" height="12" rx="2"/>' ),
            'file-text'       => array( 'label' => 'File Text', 'svg' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/><line x1="10" x2="8" y1="9" y2="9"/>' ),
            'book-open'       => array( 'label' => 'Book Open', 'svg' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>' ),
            'help-circle'     => array( 'label' => 'Help Circle', 'svg' => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>' ),
            'info'            => array( 'label' => 'Info', 'svg' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>' ),
            'alert-circle'    => array( 'label' => 'Alert Circle', 'svg' => '<circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/>' ),
        );

        return $icons;
    }
}

if ( ! function_exists( 'idb_wpe_get_icon_label' ) ) {
    function idb_wpe_get_icon_label( $name, $fallback = '' ) {
        $icons = idb_wpe_get_icon_library();
        $key   = strtolower( trim( (string) $name ) );

        if ( isset( $icons[ $key ]['label'] ) ) {
            return $icons[ $key ]['label'];
        }

        return '' !== $fallback ? $fallback : $key;
    }
}

if ( ! function_exists( 'idb_wpe_sanitize_svg' ) ) {
    /**
     * Sanitize custom SVG แบบจำกัด tag/attribute
     */
    function idb_wpe_sanitize_svg( $svg ) {
        $svg = (string) $svg;

        // ตัด script/style/foreignObject และ event attributes ก่อน
        $svg = preg_replace( '#<(script|style|foreignObject)\b[^>]*>.*?</\1>#is', '', $svg );
        $svg = preg_replace( '/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $svg );

        $allowed = array(
            'svg'        => array( 'xmlns' => true, 'viewbox' => true, 'viewBox' => true, 'width' => true, 'height' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'class' => true, 'role' => true, 'aria-hidden' => true, 'aria-label' => true, 'focusable' => true ),
            'path'       => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'fill-rule' => true, 'clip-rule' => true ),
            'circle'     => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
            'rect'       => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'ry' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
            'line'       => array( 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true ),
            'polyline'   => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true ),
            'polygon'    => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true ),
            'g'          => array( 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'transform' => true ),
            'title'      => array(),
        );

        return wp_kses( $svg, $allowed );
    }
}

if ( ! function_exists( 'idb_wpe_render_icon' ) ) {
    /**
     * Render ไอคอนจากชื่อใน Library, Custom SVG หรือข้อความ/Emoji
     *
     * @param string $icon ชื่อไอคอน, SVG หรือข้อความ
     * @param array  $args class, label
     * @return string
     */
    function idb_wpe_render_icon( $icon, $args = array() ) {
        $args = wp_parse_args(
            $args,
            array(
                'class' => '',
                'label' => '',
            )
        );

        $icon  = trim( (string) $icon );
        $icons = idb_wpe_get_icon_library();
        $key   = strtolower( $icon );

        if ( isset( $icons[ $key ] ) ) {
            $aria = '';

            if ( ! empty( $args['label'] ) ) {
                $aria = ' role="img" aria-label="' . esc_attr( $args['label'] ) . '"';
            } else {
                $aria = ' aria-hidden="true" focusable="false"';
            }

            return '<svg class="idb-wpe-icon-svg ' . esc_attr( $args['class'] ) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' . $aria . '>' . $icons[ $key ]['svg'] . '</svg>';
        }

        if ( preg_match( '/<svg[\s>]/i', $icon ) ) {
            return idb_wpe_sanitize_svg( $icon );
        }

        return esc_html( $icon );
    }
}
