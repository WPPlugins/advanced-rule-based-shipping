<?php

namespace Advanced_Rule_Based_Shipping\Condition;

use Advanced_Rule_Based_Shipping\Utils;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Date Condition class
 */
final class Date {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter('advanced_rule_based_shipping/condition_matched', array($this, 'filters'), 10, 2);
		add_filter('advanced_rule_based_shipping/condition_values', array($this, 'condition_values'));

		add_action('advanced_rule_based_shipping/condition_templates', array($this, 'weekly_days'));
		add_action('advanced_rule_based_shipping/condition_templates', array($this, 'between_dates'));
		add_action('advanced_rule_based_shipping/condition_templates', array($this, 'between_times'));
	}

	/**
	 * Date condition values
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function condition_values($values) {
		return array_merge($values, array(
			'weekly_days' => [],
		));
	}


	/**
	 * Date related condition filters
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function filters($matched, $condition) {
		$operator = $condition['operator'];

		if ('date:weekly_days' === $condition['type']) {
			$weekly_days = isset($condition['weekly_days']) && is_array($condition['weekly_days']) ? $condition['weekly_days'] : array();
			$current_day = strtolower(current_time('l'));

			if ('any_in_list' == $operator && in_array($current_day, $weekly_days)) {
				return true;
			}

			if ('not_in_list' == $operator && !in_array($current_day, $weekly_days)) {
				return true;
			}
		}

		return $matched;
	}

	/**
	 * Add weekly days template of condition
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function weekly_days() { ?>
		<template v-if="type == 'date:weekly_days'">
			<select v-model="operator">
				<?php Utils::get_operators_options(array('any_in_list', 'not_in_list')); ?>
			</select>

			<select v-model="weekly_days" data-model="weekly_days" ref="select2_dropdown" data-placeholder="<?php esc_attr_e('Select days', 'advanced-rule-based-shipping'); ?>" multiple>
				<option value="sunday"><?php esc_html_e('Sunday', 'advanced-rule-based-shipping'); ?></option>
				<option value="monday"><?php esc_html_e('Monday', 'advanced-rule-based-shipping'); ?></option>
				<option value="tuesday"><?php esc_html_e('Tuesday', 'advanced-rule-based-shipping'); ?></option>
				<option value="wednesday"><?php esc_html_e('Wednesday', 'advanced-rule-based-shipping'); ?></option>
				<option value="thursday"><?php esc_html_e('Thursday', 'advanced-rule-based-shipping'); ?></option>
				<option value="friday"><?php esc_html_e('Friday', 'advanced-rule-based-shipping'); ?></option>
				<option value="saturday"><?php esc_html_e('Saturday', 'advanced-rule-based-shipping'); ?></option>
			</select>
		</template>
	<?php
	}

	/**
	 * Add between dates template of condition
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function between_dates() { ?>
		<div class="advanced-rule-based-shipping-locked-fields" v-if="type == 'date:between_dates'">
			<input type="datetime-local">
			<input type="datetime-local">

			<?php Utils::field_lock_message(); ?>
		</div>
	<?php
	}

	/**
	 * Add between times template of condition template
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function between_times() { ?>
		<div class="advanced-rule-based-shipping-locked-fields" v-if="type == 'date:between_times'">
			<input type="time">
			<input type="time">

			<?php Utils::field_lock_message(); ?>
		</div>
<?php
	}
}
