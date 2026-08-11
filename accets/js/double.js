(function ($) {
    "use strict";

    // Safely initialize everything after DOM is ready
    $(document).ready(function() {
        // Header Type = Fixed
        $(window).scroll(function() {
            var scroll = $(window).scrollTop();
            var box = $('.header-text').height();
            var header = $('header').height();

            if (box && header && scroll >= box - header) {
                $("header").addClass("background-header");
            } else {
                $("header").removeClass("background-header");
            }
        });

        // Initialize Owl Carousels only if elements exist
        if ($('.owl-banner').length) {
            $('.owl-banner').owlCarousel({
                items:1,
                loop:true,
                dots: true,
                nav: false,
                autoplay: true,
                margin:0,
                responsive:{
                    0:{ items:1 },
                    600:{ items:1 },
                    1000:{ items:1 },
                    1600:{ items:1 }
                }
            });
        }

        if ($('.owl-services').length) {
            $('.owl-services').owlCarousel({
                items:4,
                loop:true,
                dots: true,
                nav: false,
                autoplay: true,
                margin:5,
                responsive:{
                    0:{ items:1 },
                    600:{ items:2 },
                    1000:{ items:3 },
                    1600:{ items:4 }
                }
            });
        }

        if ($('.owl-portfolio').length) {
            $('.owl-portfolio').owlCarousel({
                items:4,
                loop:true,
                dots: true,
                nav: true,
                autoplay: true,
                margin:30,
                responsive:{
                    0:{ items:1 },
                    700:{ items:2 },
                    1000:{ items:3 },
                    1600:{ items:4 }
                }
            });
        }

        // Menu Dropdown Toggle with existence check
        if($('.menu-trigger').length){
            $(".menu-trigger").on('click', function() { 
                $(this).toggleClass('active');
                var $nav = $('.header-area .nav');
                if ($nav.length) {
                    $nav.slideToggle(200);
                }
            });
        }

        // Safe scroll-to-section implementation
        $('.scroll-to-section a[href*="#"]').on('click', function(e) {
            // First validate this is a same-page anchor link
            if (this.hostname === window.location.hostname && 
                this.pathname === window.location.pathname && 
                this.hash) {
                
                e.preventDefault();
                var hash = this.hash;
                
                // Basic hash validation
                if (/^#[a-zA-Z][\w\-]*$/.test(hash)) {
                    var $target = $(hash);
                    if ($target.length) {
                        var width = $(window).width();
                        if(width < 991) {
                            $('.menu-trigger').removeClass('active');
                            $('.header-area .nav').slideUp(200);  
                        }
                        $('html, body').stop().animate({
                            scrollTop: $target.offset().top + 1
                        }, 700);
                    }
                }
            }
        });

        // Page loading animation
        $(window).on('load', function() {
            var $preloader = $('#js-preloader');
            if ($preloader.length) {
                $preloader.addClass('loaded');
            }
        });

        // Mobile nav with existence checks
        function initMobileNav() {
            var $submenus = $('.submenu');
            if ($submenus.length) {
                var width = $(window).width();
                $submenus.on('click', function() {
                    if(width < 767) {
                        $('.submenu ul').removeClass('active');
                        $(this).find('ul').toggleClass('active');
                    }
                });
            }
        }
        initMobileNav();
    });

})(window.jQuery);