jQuery(document).ready(function ($) {

    $('.bgp-container').each(function () {
        const $container = $(this);
        const $slider = $container.find('.bgp-slider');

        if ($container.find('.bgp-nav').length === 0) {
            $container.append('<button class="bgp-nav left">&#10094;</button>');
            $container.append('<button class="bgp-nav right">&#10095;</button>');
        }

        const leftBtn = $container.find('.bgp-nav.left');
        const rightBtn = $container.find('.bgp-nav.right');
        const scrollAmount = 320;

        leftBtn.on('click', function () {
            $slider.animate({ scrollLeft: '-=' + scrollAmount }, 400);
        });

        rightBtn.on('click', function () {
            $slider.animate({ scrollLeft: '+=' + scrollAmount }, 400);
        });
    });

    function refreshBlogGrid() {
        $('.bgp-container').each(function () {
            const $container = $(this);
            const type = $container.data('type');
            const category = $container.data('category');
            const number = $container.data('number');

            if (!['latest', 'category', 'all'].includes(type)) return;

            $.ajax({
                url: bgp_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'bgp_refresh_posts',
                    type: type,
                    category: category,
                    number: number
                },
                success: function (response) {
                    if (response.success && response.data !== 'no-refresh') {
                        $container.find('.bgp-slider').html(response.data);
                    }
                }
            });
        });
    }

    setInterval(refreshBlogGrid, 5000);


});
