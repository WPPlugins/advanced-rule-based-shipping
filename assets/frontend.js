(function ($) {
	wp.data.subscribe(() => {
		const total_label_items = $('.wp-block-woocommerce-checkout-order-summary-shipping-block .wc-block-components-totals-item__label');
		total_label_items.each(function () {
			$(this).html($(this).html().replace('&amp;#8211;', '-'));
		});
	})



})(jQuery)