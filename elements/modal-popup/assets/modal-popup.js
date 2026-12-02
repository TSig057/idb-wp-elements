/*
 * IDB WP Elements – Modal Popup (Vanilla JS)
 * เปิด/ปิดหน้าต่างโพลอัป, รองรับแป้นพิมพ์ (Esc), คลิกนอกกรอบเพื่อปิด, Trap Focus
 */

( function() {
    'use strict';

    var Modal = {
        lastFocused: null,

        init: function() {
            var triggers = document.querySelectorAll( '[data-modal-target]' );

            triggers.forEach( function( trigger ) {
                var modalId = trigger.getAttribute( 'data-modal-target' );
                var modal   = document.getElementById( modalId );

                if ( ! modal ) {
                    return;
                }

                // เปิดเมื่อคลิกปุ่ม
                trigger.addEventListener( 'click', function() {
                    Modal.lastFocused = trigger;
                    Modal.open( modal );
                });

                // ปุ่มปิดภายใน modal
                var closeBtns = modal.querySelectorAll( '[data-modal-close]' );
                closeBtns.forEach( function( btn ) {
                    btn.addEventListener( 'click', function() {
                        Modal.close( modal );
                    });
                });

                // คลิกพื้นหลัง overlay เพื่อปิด (ถ้าอนุญาต)
                var overlay = modal.querySelector( '.idb-wpe-modal-popup__overlay' );
                if ( overlay && modal.getAttribute( 'data-close-backdrop' ) === 'yes' ) {
                    overlay.addEventListener( 'click', function( event ) {
                        if ( event.target === overlay ) {
                            Modal.close( modal );
                        }
                    });
                }
            });

            // ปิดเมื่อกด Esc + Trap Focus ภายใน modal
            document.addEventListener( 'keydown', function( event ) {
                var openModal = document.querySelector( '.idb-wpe-modal-popup.is-open' );

                if ( ! openModal ) {
                    return;
                }

                if ( event.key === 'Escape' && openModal.getAttribute( 'data-close-esc' ) === 'yes' ) {
                    Modal.close( openModal );
                    return;
                }

                if ( event.key === 'Tab' ) {
                    Modal.trapFocus( event, openModal );
                }
            });
        },

        getFocusable: function( modal ) {
            return modal.querySelectorAll(
                'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])'
            );
        },

        trapFocus: function( event, modal ) {
            var focusable = Modal.getFocusable( modal );

            if ( ! focusable.length ) {
                return;
            }

            var first = focusable[0];
            var last  = focusable[ focusable.length - 1 ];

            if ( event.shiftKey && document.activeElement === first ) {
                event.preventDefault();
                last.focus();
            } else if ( ! event.shiftKey && document.activeElement === last ) {
                event.preventDefault();
                first.focus();
            }
        },

        open: function( modal ) {
            if ( ! modal ) {
                return;
            }

            // ปิด modal อื่นที่เปิดอยู่ก่อน (รองรับทีละอัน)
            var currentlyOpen = document.querySelector( '.idb-wpe-modal-popup.is-open' );
            if ( currentlyOpen && currentlyOpen !== modal ) {
                this.close( currentlyOpen );
            }

            var trigger = document.querySelector( '[data-modal-target="' + modal.id + '"]' );
            if ( trigger ) {
                trigger.setAttribute( 'aria-expanded', 'true' );
            }

            modal.classList.add( 'is-open' );
            modal.setAttribute( 'aria-hidden', 'false' );
            document.body.style.overflow = 'hidden';

            // โฟกัสไปที่ปุ่มปิดเป็นอันดับแรก
            var closeBtn = modal.querySelector( '.idb-wpe-modal-popup__close' );
            if ( closeBtn ) {
                closeBtn.focus();
            }
        },

        close: function( modal ) {
            if ( ! modal ) {
                return;
            }

            var trigger = document.querySelector( '[data-modal-target="' + modal.id + '"]' );
            if ( trigger ) {
                trigger.setAttribute( 'aria-expanded', 'false' );
            }

            modal.classList.remove( 'is-open' );
            modal.setAttribute( 'aria-hidden', 'true' );
            document.body.style.overflow = '';

            // คืน focus กลับไปยังปุ่มที่เปิด modal
            if ( Modal.lastFocused && typeof Modal.lastFocused.focus === 'function' ) {
                Modal.lastFocused.focus();
            } else if ( trigger ) {
                trigger.focus();
            }
        }
    };

    // รันเมื่อ DOM พร้อม
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', function() {
            Modal.init();
        });
    } else {
        Modal.init();
    }

} )();
