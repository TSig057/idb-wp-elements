/*
 * IDB WP Elements – Admin UI (Vanilla JS)
 * - Tabs: Shortcode Generator / Elements / Git Update
 * - Shortcode Generator (สร้าง Shortcode สด ๆ ไม่ยิง AJAX)
 * โหลดเฉพาะหน้า Admin ของปลั๊กอินนี้เท่านั้น
 */

( function() {
    'use strict';

    var strings = window.idbWpeAdmin || {};

    function copyTextToClipboard( text, onSuccess, onFallback ) {
        if ( navigator.clipboard && window.isSecureContext ) {
            navigator.clipboard.writeText( text ).then( onSuccess, onFallback );
            return;
        }

        onFallback();
    }

    function fallbackCopyText( text ) {
        var textarea = document.createElement( 'textarea' );

        textarea.value = text;
        textarea.setAttribute( 'readonly', 'readonly' );
        textarea.style.position = 'fixed';
        textarea.style.top = '-9999px';
        textarea.style.left = '-9999px';
        document.body.appendChild( textarea );
        textarea.select();
        textarea.setSelectionRange( 0, textarea.value.length );

        var copied = false;

        try {
            copied = document.execCommand( 'copy' );
        } catch ( err ) {
            copied = false;
        }

        document.body.removeChild( textarea );

        return copied;
    }

    /* -------------------------------------------------
       1. Tabs
       ------------------------------------------------- */
    function initTabs() {
        var root = document.querySelector( '[data-idb-wpe-tabs]' );

        if ( ! root ) {
            return;
        }

        var tabs   = Array.prototype.slice.call( root.querySelectorAll( '.idb-wpe-tabs__tab' ) );
        var panels = Array.prototype.slice.call( root.querySelectorAll( '.idb-wpe-panel' ) );

        if ( ! tabs.length ) {
            return;
        }

        function activate( tab, moveFocus ) {
            var target = tab.getAttribute( 'data-tab' );

            for ( var i = 0; i < tabs.length; i++ ) {
                var isActive = tabs[ i ] === tab;

                tabs[ i ].classList.toggle( 'is-active', isActive );
                tabs[ i ].setAttribute( 'aria-selected', isActive ? 'true' : 'false' );
                tabs[ i ].setAttribute( 'tabindex', isActive ? '0' : '-1' );
            }

            for ( var j = 0; j < panels.length; j++ ) {
                var isTarget = panels[ j ].id === 'idb-wpe-panel-' + target;

                panels[ j ].classList.toggle( 'is-active', isTarget );
                panels[ j ].hidden = ! isTarget;
            }

            if ( moveFocus ) {
                tab.focus();
            }

            if ( window.history && window.history.replaceState && window.URL ) {
                try {
                    var url = new URL( window.location.href );

                    url.searchParams.set( 'tab', target );
                    window.history.replaceState( null, '', url.toString() );
                } catch ( err ) {
                    // ไม่เป็นไร: URL ยังใช้งานได้ตามปกติ
                }
            }
        }

        for ( var i = 0; i < tabs.length; i++ ) {
            ( function( tab, index ) {
                tab.addEventListener( 'click', function() {
                    activate( tab, false );
                } );

                tab.addEventListener( 'keydown', function( event ) {
                    var next = null;

                    if ( 'ArrowRight' === event.key ) {
                        next = tabs[ ( index + 1 ) % tabs.length ];
                    } else if ( 'ArrowLeft' === event.key ) {
                        next = tabs[ ( index - 1 + tabs.length ) % tabs.length ];
                    } else if ( 'Home' === event.key ) {
                        next = tabs[ 0 ];
                    } else if ( 'End' === event.key ) {
                        next = tabs[ tabs.length - 1 ];
                    }

                    if ( next ) {
                        event.preventDefault();
                        activate( next, true );
                    }
                } );
            } )( tabs[ i ], i );
        }
    }

    /* -------------------------------------------------
       2. Shortcode Generator
       ------------------------------------------------- */
    function initGenerator() {
        var generator = document.getElementById( 'idb-wpe-generator' );

        if ( ! generator ) {
            return;
        }

        var elementSelect = document.getElementById( 'idb-wpe-gen-element' );
        var output        = document.getElementById( 'idb-wpe-gen-output' );
        var copyButton    = document.getElementById( 'idb-wpe-gen-copy' );
        var resetButton   = document.getElementById( 'idb-wpe-gen-reset' );
        var copyLabel     = copyButton ? copyButton.textContent : '';
        var groups        = generator.querySelectorAll( '.idb-wpe-gen-group' );

        var shortcodeMap = {
            'post-grid'   : 'idb_wpe_post_grid',
            'image-slider': 'idb_wpe_image_slider',
            'hero'        : 'idb_wpe_hero',
            'icon'        : 'idb_wpe_icon',
            'icon-box'    : 'idb_wpe_icon_box',
            'image-grid'  : 'idb_wpe_image_grid',
            'card-grid'   : 'idb_wpe_card_grid'
        };

        function escapeAttr( value ) {
            return String( value )
                .replace( /"/g, '&quot;' )
                .replace( /</g, '&lt;' )
                .replace( />/g, '&gt;' );
        }

        function normalizeValue( value ) {
            return String( value ).replace( /\s*\r?\n\s*/g, ' ' ).trim();
        }

        function getActiveGroup() {
            return generator.querySelector( '.idb-wpe-gen-group[data-element="' + elementSelect.value + '"]' );
        }

        function toggleGroups() {
            for ( var i = 0; i < groups.length; i++ ) {
                groups[ i ].classList.toggle( 'is-active', groups[ i ].getAttribute( 'data-element' ) === elementSelect.value );
            }
        }

        function buildAttrs( group ) {
            var attrs  = [];
            var fields = group.querySelectorAll( '[data-attr]' );

            for ( var i = 0; i < fields.length; i++ ) {
                var field = fields[ i ];
                var attr  = field.getAttribute( 'data-attr' );

                if ( ! attr || 'items' === attr ) {
                    continue;
                }

                var value = normalizeValue( field.value );

                if ( '' === value ) {
                    continue;
                }

                attrs.push( attr + '="' + escapeAttr( value ) + '"' );
            }

            return attrs.join( ' ' );
        }

        function buildCardItems( raw ) {
            var keys  = [ 'image', 'icon', 'title', 'text', 'link', 'link_text' ];
            var lines = String( raw ).split( /\r?\n/ );
            var items = [];

            for ( var i = 0; i < lines.length; i++ ) {
                var line = lines[ i ].trim();

                if ( '' === line ) {
                    continue;
                }

                var parts = line.split( '|' );
                var attrs = [];

                for ( var j = 0; j < keys.length; j++ ) {
                    var value = parts[ j ] ? normalizeValue( parts[ j ] ) : '';

                    if ( '' !== value ) {
                        attrs.push( keys[ j ] + '="' + escapeAttr( value ) + '"' );
                    }
                }

                if ( attrs.length ) {
                    items.push( '[idb_wpe_card_item ' + attrs.join( ' ' ) + ']' );
                }
            }

            return items;
        }

        function buildShortcode() {
            var element = elementSelect.value;
            var group   = getActiveGroup();
            var attrs   = group ? buildAttrs( group ) : '';
            var tag     = shortcodeMap[ element ] || '';

            if ( ! tag ) {
                return '';
            }

            if ( 'card-grid' === element ) {
                var itemsField = document.getElementById( 'idb-wpe-gen-cg-items' );
                var items      = itemsField ? buildCardItems( itemsField.value ) : [];

                if ( ! items.length ) {
                    return '';
                }

                return '[idb_wpe_card_grid' + ( attrs ? ' ' + attrs : '' ) + ']\n'
                    + items.join( '\n' )
                    + '\n[/idb_wpe_card_grid]';
            }

            return '[' + tag + ( attrs ? ' ' + attrs : '' ) + ']';
        }

        function syncIconPickers() {
            var pickers = generator.querySelectorAll( '[data-icon-picker]' );

            for ( var i = 0; i < pickers.length; i++ ) {
                var picker = pickers[ i ];
                var input  = picker.querySelector( 'input[type="hidden"][data-attr]' );
                var search = picker.querySelector( '.idb-wpe-icon-picker__search' );
                var items  = picker.querySelectorAll( '.idb-wpe-icon-picker__item' );
                var value  = input ? input.value : '';

                if ( search ) {
                    search.value = '';
                }

                for ( var j = 0; j < items.length; j++ ) {
                    var isSelected = items[ j ].getAttribute( 'data-icon' ) === value;
                    items[ j ].classList.toggle( 'is-selected', isSelected );
                    items[ j ].setAttribute( 'aria-selected', isSelected ? 'true' : 'false' );
                    items[ j ].hidden = false;
                }
            }
        }

        function initIconPickers() {
            var pickers = generator.querySelectorAll( '[data-icon-picker]' );

            for ( var i = 0; i < pickers.length; i++ ) {
                ( function( picker ) {
                    var input  = picker.querySelector( 'input[type="hidden"][data-attr]' );
                    var search = picker.querySelector( '.idb-wpe-icon-picker__search' );
                    var items  = picker.querySelectorAll( '.idb-wpe-icon-picker__item' );

                    if ( ! input ) {
                        return;
                    }

                    for ( var j = 0; j < items.length; j++ ) {
                        items[ j ].addEventListener( 'click', function() {
                            input.value = this.getAttribute( 'data-icon' );

                            for ( var k = 0; k < items.length; k++ ) {
                                var selected = items[ k ] === this;
                                items[ k ].classList.toggle( 'is-selected', selected );
                                items[ k ].setAttribute( 'aria-selected', selected ? 'true' : 'false' );
                            }

                            input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
                            input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
                        } );
                    }

                    if ( search ) {
                        search.addEventListener( 'input', function() {
                            var term = search.value.toLowerCase().trim();

                            for ( var k = 0; k < items.length; k++ ) {
                                var name = items[ k ].getAttribute( 'data-icon' ).toLowerCase();
                                items[ k ].hidden = ( '' !== term && name.indexOf( term ) === -1 );
                            }
                        } );
                    }
                } )( pickers[ i ] );
            }

            syncIconPickers();
        }

        function update() {
            output.value = buildShortcode();
        }

        function reset() {
            elementSelect.value = elementSelect.getAttribute( 'data-default' ) || 'post-grid';

            for ( var i = 0; i < groups.length; i++ ) {
                var fields = groups[ i ].querySelectorAll( '[data-attr]' );

                for ( var j = 0; j < fields.length; j++ ) {
                    var field = fields[ j ];
                    var def   = field.getAttribute( 'data-default' );

                    if ( null !== def ) {
                        field.value = def;
                    }
                }
            }

            toggleGroups();
            syncIconPickers();
            update();
        }

        function copiedState() {
            copyButton.textContent = strings.copiedText || 'คัดลอกแล้ว';
            window.setTimeout( function() {
                copyButton.textContent = copyLabel || strings.copyText || 'Copy';
            }, 1500 );
        }

        function copyOutput() {
            var text = output.value;

            if ( ! text ) {
                return;
            }

            copyTextToClipboard(
                text,
                copiedState,
                function() {
                    output.focus();
                    output.select();
                    output.setSelectionRange( 0, output.value.length );

                    if ( fallbackCopyText( text ) ) {
                        copiedState();
                    }
                }
            );
        }

        elementSelect.addEventListener( 'change', function() {
            toggleGroups();
            syncIconPickers();
            update();
        } );

        generator.addEventListener( 'input', update );
        generator.addEventListener( 'change', update );

        copyButton.addEventListener( 'click', copyOutput );
        resetButton.addEventListener( 'click', reset );
        output.addEventListener( 'focus', function() {
            output.select();
        } );

        initIconPickers();
        toggleGroups();
        update();
    }

    /* -------------------------------------------------
       3. Boot
       ------------------------------------------------- */
    function init() {
        initTabs();
        initGenerator();
    }

    if ( 'loading' === document.readyState ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
