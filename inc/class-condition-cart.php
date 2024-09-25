<?php

namespace Advanced_Rule_Based_Shipping\Condition;

use Advanced_Rule_Based_Shipping\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Cart Condition class
 */
final class Cart {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter('advanced_rule_based_shipping/condition_values', array($this, 'condition_values'));
		add_filter('advanced_rule_based_shipping/condition_ui_values', array($this, 'condition_ui_values'));
		add_filter('advanced_rule_based_shipping/condition_matched', array($this, 'filters'), 10, 2);
		add_action('advanced_rule_based_shipping/condition_templates', array($this, 'common_templates'));
		add_action('advanced_rule_based_shipping/condition_templates', array($this, 'coupon_template'));
	}

	/**
	 * Condition values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_values($values) {
		return array_merge($values, array(
			'coupons' => [],
		));
	}

	/**
	 * Condition UI values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_ui_values($values) {
		return array_merge($values, array(
			'hold_coupons' => [],
			'loading_coupon' => false,
		));
	}

	/**
	 * Cart related condition filters
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function filters($matched, $condition) {
		$operator = $condition['operator'];
		$target_amount = floatval($condition['value']);

		if ('cart:subtotal' === $condition['type']) {
			$subtotal = (float) WC()->cart->get_subtotal();

			if ('equal_to' === $operator && $subtotal == $target_amount) {
				return true;
			}

			if ('less_than' === $operator && $subtotal < $target_amount) {
				return true;
			}

			if ('less_than_or_equal' === $operator && $subtotal <= $target_amount) {
				return true;
			}

			if ('greater_than_or_equal' === $operator && $subtotal >= $target_amount) {
				return true;
			}

			if ('greater_than' === $operator && $subtotal > $target_amount) {
				return true;
			}
		}

		if ('cart:total_quantity' === $condition['type']) {
			$quantity = WC()->cart->get_cart_contents_count();

			if ('equal_to' === $operator && $quantity == $target_amount) {
				return true;
			}

			if ('less_than' === $operator && $quantity < $target_amount) {
				return true;
			}

			if ('less_than_or_equal' === $operator && $quantity <= $target_amount) {
				return true;
			}

			if ('greater_than_or_equal' === $operator && $quantity >= $target_amount) {
				return true;
			}

			if ('greater_than' === $operator && $quantity > $target_amount) {
				return true;
			}
		}

		if ('cart:total_weight' === $condition['type']) {
			$weight = WC()->cart->cart_contents_weight;

			if ('equal_to' === $operator && $weight == $target_amount) {
				return true;
			}

			if ('less_than' === $operator && $weight < $target_amount) {
				return true;
			}

			if ('less_than_or_equal' === $operator && $weight <= $target_amount) {
				return true;
			}

			if ('greater_than_or_equal' === $operator && $weight >= $target_amount) {
				return true;
			}

			if ('greater_than' === $operator && $weight > $target_amount) {
				return true;
			}
		}

		if ('cart:coupons' === $condition['type']) {
			if (isset($condition['coupons']) || is_array($condition['coupons'])) {
				$applied_coupons = WC()->cart->applied_coupons;
				if (empty($applied_coupons)) {
					return $matched;
				}

				$coupons = array_map(function ($coupon_id) {
					return get_post_field('post_name', $coupon_id);
				}, $condition['coupons']);

				$matched_coupons = array_intersect($coupons, $applied_coupons);
				if ('any_in_list' === $operator && count($matched_coupons) > 0) {
					return true;
				}

				if ('not_in_list' === $operator && count($matched_coupons) == 0) {
					return true;
				}
			}
		}

		return $matched;
	}

	/**
	 * Add common template of cart
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function common_templates() { ?>
		<template v-if="['cart:subtotal', 'cart:total_quantity', 'cart:total_weight'].includes(type)">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('equal_to', 'less_than', 'less_than_or_equal', 'greater_than_or_equal', 'greater_than')); ?>
			</select>

			<input type="text" v-model="value" placeholder="<?php echo '0.00'; ?>">
		</template>
	<?php
	}

	/**
	 * Coupon template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function coupon_template() { ?>
		<template v-if="type == 'cart:coupons'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<div class="loading-indicator" v-if="loading_coupon"></div>
			<select class="select2-flex1" ref="select2_ajax" multiple v-else data-placeholder="<?php esc_html_e('Coupons', 'advanced-rule-based-shipping'); ?>" data-model="coupons" data-type="post_type:shop_coupon">
				<option v-for="coupon in get_ui_data_items('hold_coupons')" :value="coupon.id" :selected="coupons.includes(coupon.id.toString())">{{coupon.name}}</option>
			</select>
		</template>
<?php
	}
}
