<?php

namespace Advanced_Rule_Based_Shipping;


if (!defined('ABSPATH')) {
	exit;
}

/**
 * Rule Item View
 */
final class Rule_Item_View {

	/**
	 * Hold the current instance of plugin
	 * 
	 * @since 1.0.0
	 * @var Rule_Item_View
	 */
	private static $instance = null;

	/**
	 * Get instance of current class
	 * 
	 * @since 1.0.0
	 * @return Rule_Item_View
	 */
	public static function get_instance() {
		if (is_null(self::$instance)) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action('advanced_rule_based_shipping/rule_item_view', array($this, 'additional_adjustment'), 2);
		add_action('advanced_rule_based_shipping/rule_item_view', array($this, 'shipping_cost_calculate'), 1);
	}

	/**
	 * Calculate shipping cost type in cart, shipping class, taxonomy, etc
	 * 
	 * @since 1.1.1
	 * @return void
	 */
	public function shipping_cost_calculate() { ?>
		<tr v-if="['based_on_weight', 'based_on_quantity', 'based_on_subtotal'].includes(shipping_cost_type)">
			<th>
				{{shipping_cost_type_calculate_title}}
			</th>
			<td class="column-field-row calcaulte_in_field_row">
				<select v-model="calculate_in">
					<option value=""><?php esc_html_e('In Cart', 'advanced-rule-based-shipping'); ?></option>
					<?php foreach (Utils::get_product_taxonomies() as $taxonomy_data) : ?>
						<option disabled><?php esc_html_e(sprintf(__('In %s (pro)', 'advanced-rule-based-shipping'), $taxonomy_data->label)); ?></option>
					<?php endforeach; ?>
				</select>

				<div class="field-note">
					<?php esc_html_e('Shipping cost will be calculated according to the selected option.', 'advanced-rule-based-shipping'); ?>
				</div>
			</td>
		</tr>

	<?php
	}

	/**
	 * Additional adjustment for calculate shipping cost
	 * 
	 * @since 1.1.1
	 * @return void
	 */
	public function additional_adjustment() { ?>
		<tr v-if="['based_on_weight', 'based_on_quantity', 'based_on_subtotal'].includes(shipping_cost_type)">
			<th class="vcenter"><?php esc_html_e('Additional Adjustment', 'advanced-rule-based-shipping'); ?></th>
			<td class="column-field-row">
				<label v-if="['based_on_weight', 'based_on_quantity', 'based_on_subtotal'].includes(shipping_cost_type)">
					<input type="checkbox" v-model="shipping_cost_exclude_virtual_products">
					<?php esc_html_e('Exclude Virtual Products', 'advanced-rule-based-shipping'); ?>
				</label>

				<template v-if="'based_on_subtotal' == shipping_cost_type">
					<label style="margin-left: 8px;">
						<input type="checkbox" v-model="shipping_cost_including_tax">
						<?php esc_html_e('Including Tax', 'advanced-rule-based-shipping'); ?>
					</label>

					<label style="margin-left: 8px;" v-if="!calculate_in || !calculate_in.length">
						<input type="checkbox" v-model="shipping_cost_exclude_discount">
						<?php esc_html_e('Exclude Discount', 'advanced-rule-based-shipping'); ?>
					</label>
				</template>


			</td>
		</tr>
<?php
	}
}

Rule_Item_View::get_instance();
