/*
 * IDB WP Elements – Copy to Clipboard (Vanilla JS)
 * คัดลอกข้อความไปยัง Clipboard โดยใช้ Clipboard API แบบดั้งเดิมของเบราว์เซอร์
 */

( function() {
    'use strict';

    var Copy = {
        init: function() {
            var buttons = document.querySelectorAll( '.idb-wpe-copy-to-clipboard__btn' );

            buttons.forEach( function( btn ) {
                btn.addEventListener( 'click', function() {
                    Copy.handleClick( btn );
                });
            });
        },

        handleClick: function( btn ) {
            var text = btn.getAttribute( 'data-clipboard-text' ) || '';

            if ( ! text ) {
                return;
            }

            this.copy( btn, text );
        },

        copy: function( btn, text ) {
            var success = false;

            // ใช้ Clipboard API แบบทันสมัย (ต้องมาจาก HTTPS หรือ localhost)
            if ( navigator.clipboard && window.isSecureContext ) {
                navigator.clipboard.writeText( text ).then(
                    function() {
                        success = true;
                        Copy.showCopiedState( btn );
                    },
                    function() {
                        Copy.fallbackCopy( btn, text );
                    }
                );
            } else {
                Copy.fallbackCopy( btn, text );
            }

            return success;
        },

        fallbackCopy: function( btn, text ) {
            var textarea = document.createElement( 'textarea' );
            textarea.value = text;
            textarea.setAttribute( 'readonly', '' );
            textarea.style.position = 'absolute';
            textarea.style.left = '-9999px';
            textarea.style.top = '-9999px';
            document.body.appendChild( textarea );

            var selected = false;
            try {
                textarea.select();
                textarea.setSelectionRange( 0, textarea.value.length );
                selected = document.execCommand( 'copy' );
            } catch ( err ) {
                selected = false;
            }

            document.body.removeChild( textarea );

            if ( selected ) {
                Copy.showCopiedState( btn );
            }
        },

        showCopiedState: function( btn ) {
            var copiedText = btn.getAttribute( 'data-copied-text' ) || 'คัดลอกแล้ว';

            if ( ! btn.dataset.originalLabel ) {
                btn.dataset.originalLabel = btn.getAttribute( 'aria-label' ) || '';
            }

            btn.classList.add( 'is-copied' );
            btn.setAttribute( 'aria-label', copiedText );

            // คืนสภาพปุ่มหลังจาก 2 วินาที
            setTimeout( function() {
                btn.classList.remove( 'is-copied' );
                btn.setAttribute( 'aria-label', btn.dataset.originalLabel || '' );
            }, 2000 );
        }
    };

    // รันเมื่อ DOM พร้อม
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', function() {
            Copy.init();
        });
    } else {
        Copy.init();
    }

} )();
