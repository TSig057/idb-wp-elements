/*
 * IDB WP Elements – Image Slider (Vanilla JS)
 * คารูเซลรูปภาพ: รองรับ autoplay, ปุ่มก่อน/ถัดไป, จุดนำทาง, โหมดวนลูป, และสัมผัสบนมือถือ
 */

( function() {
    'use strict';

    var Slider = {
        init: function() {
            var sliders = document.querySelectorAll( '.idb-wpe-image-slider' );

            sliders.forEach( function( slider ) {
                Slider.bindSlider( slider );
            });
        },

        bindSlider: function( slider ) {
            var track    = slider.querySelector( '.idb-wpe-image-slider__track' );
            var slides   = slider.querySelectorAll( '.idb-wpe-image-slider__slide' );
            var dots     = slider.querySelectorAll( '.idb-wpe-image-slider__dot' );
            var prevBtn  = slider.querySelector( '.idb-wpe-image-slider__arrow--prev' );
            var nextBtn  = slider.querySelector( '.idb-wpe-image-slider__arrow--next' );
            var autoplay = slider.dataset.autoplay === 'yes';
            var interval = parseInt( slider.dataset.interval || '5000', 10 );
            var loop     = slider.dataset.loop === 'yes';

            var current = 0;
            var total   = slides.length;
            var timer   = null;
            var isTouch = false;
            var touchStartX = 0;
            var touchCurrentX = 0;

            if ( total <= 1 ) {
                // ถ้ามีรูปเดียว ซ่อนปุ่ม navigation ทั้งหมด
                if ( prevBtn ) prevBtn.style.display = 'none';
                if ( nextBtn ) nextBtn.style.display = 'none';
                if ( dots.length ) {
                    var dotsNav = slider.querySelector( '.idb-wpe-image-slider__dots' );
                    if ( dotsNav ) dotsNav.style.display = 'none';
                }
                return;
            }

            // ฟังก์ชันไปยังสไลด์ที่ระบุ
            function goTo( index ) {
                if ( index < 0 ) {
                    index = loop ? total - 1 : 0;
                }
                if ( index >= total ) {
                    index = loop ? 0 : total - 1;
                }

                current = index;

                // เลื่อน track
                track.style.transform = 'translateX( -' + ( current * 100 ) + '%';

                // อัปเดต dots
                dots.forEach( function( dot, i ) {
                    if ( i === current ) {
                        dot.classList.add( 'idb-wpe-image-slider__dot--active' );
                        dot.setAttribute( 'aria-current', 'true' );
                    } else {
                        dot.classList.remove( 'idb-wpe-image-slider__dot--active' );
                        dot.setAttribute( 'aria-current', 'false' );
                    }
                });
            }

            // ปุ่มก่อนหน้า
            if ( prevBtn ) {
                prevBtn.addEventListener( 'click', function() {
                    goTo( current - 1 );
                    resetTimer();
                });
            }

            // ปุ่มถัดไป
            if ( nextBtn ) {
                nextBtn.addEventListener( 'click', function() {
                    goTo( current + 1 );
                    resetTimer();
                });
            }

            // จุดนำทาง
            dots.forEach( function( dot ) {
                dot.addEventListener( 'click', function() {
                    var index = parseInt( dot.getAttribute( 'data-slide-index' ), 10 );
                    goTo( index );
                    resetTimer();
                });
            });

            // Autoplay timer
            function startTimer() {
                if ( ! autoplay ) {
                    return;
                }
                timer = setInterval( function() {
                    goTo( current + 1 );
                }, interval );
            }

            function resetTimer() {
                if ( timer ) {
                    clearInterval( timer );
                }
                startTimer();
            }

            // หยุด autoplay เมื่อเมาส์ชี้ค้าง
            slider.addEventListener( 'mouseenter', function() {
                if ( timer ) {
                    clearInterval( timer );
                    timer = null;
                }
            });

            slider.addEventListener( 'mouseleave', function() {
                startTimer();
            });

            // รองรับการสไลด์ด้วยนิ้วบนมือถือ
            slider.addEventListener( 'touchstart', function( event ) {
                isTouch = true;
                touchStartX = event.touches[0].clientX;
                touchCurrentX = touchStartX;
                if ( timer ) {
                    clearInterval( timer );
                    timer = null;
                }
            }, { passive: true });

            slider.addEventListener( 'touchmove', function( event ) {
                touchCurrentX = event.touches[0].clientX;
            }, { passive: true });

            slider.addEventListener( 'touchend', function() {
                if ( ! isTouch ) {
                    return;
                }
                var diff = touchStartX - touchCurrentX;
                var threshold = 50; // พิกเซลที่ต้องลากก่อนจะนับเป็นการสไลด์

                if ( diff > threshold ) {
                    goTo( current + 1 );
                } else if ( diff < -threshold ) {
                    goTo( current - 1 );
                }

                isTouch = false;
                startTimer();
            });

            // เริ่มต้น
            goTo( 0 );
            startTimer();
        }
    };

    // รันเมื่อ DOM พร้อม
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', function() {
            Slider.init();
        });
    } else {
        Slider.init();
    }

} )();
