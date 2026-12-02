/*
 * IDB WP Elements – Tabs (Vanilla JS)
 * รองรับการสลับแท็บด้วยเมาส์และแป้นพิมพ์ (Accessibility)
 */

( function() {
    'use strict';

    var Tabs = {
        init: function() {
            var tabGroups = document.querySelectorAll( '.idb-wpe-tabs' );

            tabGroups.forEach( function( group ) {
                Tabs.bindGroup( group );
            });
        },

        bindGroup: function( group ) {
            var nav         = group.querySelector( '.idb-wpe-tabs__nav' );
            var tabButtons  = nav ? nav.querySelectorAll( '.idb-wpe-tabs__nav-item' ) : [];
            var panels      = group.querySelectorAll( '.idb-wpe-tabs__panel' );

            if ( tabButtons.length === 0 ) {
                return;
            }

            tabButtons.forEach( function( button, index ) {
                // Click
                button.addEventListener( 'click', function() {
                    Tabs.activate( group, index );
                });

                // Keyboard navigation
                button.addEventListener( 'keydown', function( event ) {
                    Tabs.handleKeydown( event, tabButtons, group, index );
                });
            });
        },

        activate: function( group, index ) {
            var nav         = group.querySelector( '.idb-wpe-tabs__nav' );
            var tabButtons  = nav ? nav.querySelectorAll( '.idb-wpe-tabs__nav-item' ) : [];
            var panels      = group.querySelectorAll( '.idb-wpe-tabs__panel' );

            // อัปเดตปุ่มแท็บ
            tabButtons.forEach( function( button, i ) {
                var isActive = ( i === index );

                if ( isActive ) {
                    button.classList.add( 'idb-wpe-tabs__nav-item--active' );
                    button.setAttribute( 'aria-selected', 'true' );
                    button.removeAttribute( 'tabindex' );
                } else {
                    button.classList.remove( 'idb-wpe-tabs__nav-item--active' );
                    button.setAttribute( 'aria-selected', 'false' );
                    button.setAttribute( 'tabindex', '-1' );
                }
            });

            // อัปเดต panel
            panels.forEach( function( panel, i ) {
                if ( i === index ) {
                    panel.classList.add( 'idb-wpe-tabs__panel--active' );
                } else {
                    panel.classList.remove( 'idb-wpe-tabs__panel--active' );
                }
            });
        },

        handleKeydown: function( event, buttons, group, currentIndex ) {
            var total = buttons.length;
            var next  = currentIndex;

            switch ( event.key ) {
                case 'ArrowRight':
                case 'ArrowDown':
                    event.preventDefault();
                    next = ( currentIndex + 1 ) % total;
                    break;

                case 'ArrowLeft':
                case 'ArrowUp':
                    event.preventDefault();
                    next = ( currentIndex - 1 + total ) % total;
                    break;

                case 'Home':
                    event.preventDefault();
                    next = 0;
                    break;

                case 'End':
                    event.preventDefault();
                    next = total - 1;
                    break;

                default:
                    return;
            }

            buttons[next].focus();
            Tabs.activate( group, next );
        }
    };

    // รันเมื่อ DOM พร้อม
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', Tabs.init );
    } else {
        Tabs.init();
    }

} )();
