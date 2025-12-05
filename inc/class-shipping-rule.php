<?php

namespace Advanced_Rule_Based_Shipping;

use WP_Post;

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Class for Shipping Rule
 */
final class Shipping_Rule {

	/**
	 * Get quote from ID
	 * 
	 * @since 1.1.1
	 * @return Shipping_Rule
	 */
	public static function get($id) {
		$shipping_rule = get_post(absint($id));
		if (!isset($shipping_rule->post_type) || self::POST_TYPE !== $shipping_rule->post_type) {
			return new self();
		}

		return new self($shipping_rule);
	}

	/**
	 * Post type of shipping rule
	 * 
	 * @since 1.0.0
	 * @var string
	 */
	const POST_TYPE = 'shipping_rule';

	/**
	 * Shipping Rule ID
	 * 
	 * @since 1.0.0
	 * @var int
	 */
	public $id = 0;

	/**
	 * Title of Shipping Rule
	 * 
	 * @since 1.0.0
	 * @var string
	 */
	public $title = '';

	/**
	 * Rules of current Shipping Rule
	 * 
	 * @since 1.0.0
	 * @var array
	 */
	public $rules = [];

	/**
	 * Hold the shipping rule post object
	 * 
	 * @since 1.0.0
	 * @var object
	 */
	public $post = null;

	/**
	 * Hold the shipping rule settings
	 * 
	 * @since 1.1.1
	 * @var array
	 */
	public $settings = array();

	/**
	 * Hold the meta data
	 * 
	 * @since 1.1.1
	 * @var array
	 */
	public $meta_data = array();

	/**
	 * Constructor.
	 */
	public function __construct($shipping_rule = null) {
		$shipping_rule = (object) wp_parse_args($shipping_rule, array(
			'ID' => 0,
		));

		$shipping_rule = new \WP_Post($shipping_rule);
		if (self::POST_TYPE !== $shipping_rule->post_type) {
			return;
		}

		$this->id = absint($shipping_rule->ID);
		$this->sanitize_data($shipping_rule);

		$settings = get_post_meta($this->id, 'rule_settings', true);
		if (is_scalar($settings)) {
			$settings = json_decode($settings, true);
		}

		if (is_array($settings)) {
			$this->settings = $settings;
		}
	}

	/**
	 * Set rules
	 * 
	 * @since 1.1.2
	 * @return void
	 */
	public function set_rules($rules) {
		$languages = Utils::get_languages();
		if ($languages && $languages['current'] !== $languages['default']) {
			$lang_meta_key = 'rules_' . $languages['current'];
			$this->meta_data[$lang_meta_key] = $rules;
		} else {
			$this->rules = $rules;
		}
	}

	/**
	 * Sanitize rules data
	 * 
	 * @since 1.1.2
	 * @return array
	 */
	public function get_translated_rules($rules) {
		if (!is_array($rules)) {
			return $rules;
		}

		$languages = Utils::get_languages();
		foreach ($rules as $rule_key => $rule) {
			$conditions = isset($rule['conditions']) && is_array($rule['conditions']) ? $rule['conditions'] : [];

			$conditions = array_map(function ($condition) use ($languages) {
				$condition = wp_parse_args($condition, Utils::get_condition_values());

				$type_values = explode(':', $condition['type']);
				if (empty($type_values[1])) {
					return $condition;
				}

				$data_key = 'cart_products_' . $type_values[1];
				if (!isset($condition[$data_key]) || !is_array($condition[$data_key])) {
					return $condition;
				}

				$taxonomy = str_replace('___', '-', $type_values[1]);				

				$term_ids = $condition[$data_key];
				if ($languages && $languages['current'] !== $languages['default']) {
					$translated_term_ids = array();
					foreach ($term_ids as $term_id) {
						$translated_term_ids[] = apply_filters('wpml_object_id', $term_id, $taxonomy, false, $languages['current']);
					}
					$term_ids = $translated_term_ids;
				}

				$condition[$data_key] = $term_ids;

				return $condition;
			}, $conditions);

			$rules[$rule_key]['conditions'] = $conditions;
		}

		return $rules;
	}

	/**
	 * Sanitize rules data
	 * 
	 * @since 1.1.2
	 * @return array
	 */
	public function sanitize_rules($rules) {
		if (!is_array($rules)) {
			return $rules;
		}

		foreach ($rules as $rule_key => $rule) {
			$conditions = isset($rule['conditions']) && is_array($rule['conditions']) ? $rule['conditions'] : [];

			$conditions = array_map(function ($condition) {
				$condition = wp_parse_args($condition, Utils::get_condition_values());
				if ('between_values' === $condition['operator']) {
					$condition['operator'] = 'between';
				}

				if ('cart_products:categories' === $condition['type']) {
					$condition['type'] = 'cart_products:product_cat';
					if (isset($condition['categories']) && is_array($condition['categories'])) {
						$condition['cart_products_product_cat'] = $condition['categories'];
					}
				}

				if ('cart_products:tags' === $condition['type']) {
					$condition['type'] = 'cart_products:product_tag';
					if (isset($condition['tags']) && is_array($condition['tags'])) {
						$condition['cart_products_product_tag'] = $condition['tags'];
					}
				}

				if ('cart_products:shipping_classes' === $condition['type']) {
					$condition['type'] = 'cart_products:product_shipping_class';
					if (isset($condition['shipping_classes']) && is_array($condition['shipping_classes'])) {
						$condition['cart_products_product_shipping_class'] = $condition['shipping_classes'];
					}
				}

				return apply_filters('advanced_rule_based_shipping/migrate_data', $condition);
			}, $conditions);

			$rules[$rule_key]['conditions'] = $conditions;
		}

		return $rules;
	}

	/**
	 * Sanitize post data for rule
	 * 
	 * @since 1.0.0
	 * @return void
	 */
	public function sanitize_data($shipping_rule) {
		$this->post = $shipping_rule;
		$this->title = $shipping_rule->post_title;

		if (is_array($shipping_rule->post_content)) {
			$rules = $shipping_rule->post_content;
		}

		if (is_scalar($shipping_rule->post_content)) {
			$rules = json_decode($shipping_rule->post_content, true);
		}

		if (!is_array($rules)) {
			$rules = [];
		}

		$this->rules = $this->sanitize_rules($rules);

		$languages = Utils::get_languages();
		if ($languages && $languages['current'] !== $languages['default']) {
			$lang_meta_key = 'rules_' . $languages['current'];

			if (is_array($shipping_rule->{$lang_meta_key})) {
				$lang_rules = $this->sanitize_rules($shipping_rule->{$lang_meta_key}, true);
			} else {
				$lang_rules = $this->sanitize_rules(json_decode($shipping_rule->{$lang_meta_key}, true));
			}

			if (empty($lang_rules)) {
				$lang_rules = $this->get_translated_rules($this->rules);
			}

			$this->meta_data[$lang_meta_key] = $lang_rules;
		}
	}

	/**
	 * Get metadata from post
	 * 
	 * @since 1.0.0
	 * @return mixed
	 */
	public function get_meta($key) {
		if (!is_null($this->post)) {
			return $this->post->$key;
		}

		return null;
	}

	/**
	 * Save current shipping rule
	 * 
	 * @since 1.0.0
	 * @return int|WP_Error
	 */
	public function save() {
		$meta_data = $this->meta_data;
		$meta_data['rule_settings'] = wp_json_encode($this->settings);

		$shipping_rule_data = array(
			'ID' => $this->id,
			'post_type' => self::POST_TYPE,
			'post_title' => $this->title,
			'post_date' => gmdate('Y-m-d H:i:s'),
			'post_content' => wp_json_encode($this->rules, JSON_UNESCAPED_UNICODE),
			'meta_input' => $meta_data
		);

		if (!is_null($this->post)) {
			$shipping_rule_data['post_date'] = $this->get_meta('post_date');
			$shipping_rule_data['post_date_gmt'] = $this->get_meta('post_date_gmt');
		}

		return wp_insert_post($shipping_rule_data);
	}

	/**
	 * Check if shipping rule exists
	 * 
	 * @since 1.0.0
	 * @return boolean
	 */
	public function exists() {
		return $this->id > 0;
	}

	/**
	 * Get id of current shipping rule
	 * 
	 * @since 1.0.0
	 * @return int
	 */
	public function get_id() {
		return $this->id;
	}

	/**
	 * Get rules of current shipping rule
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_rules() {
		$languages = Utils::get_languages();
		if (isset($languages['current'])) {
			$lang_meta_key = 'rules_' . $languages['current'];
			if (isset($this->meta_data[$lang_meta_key])) {
				return $this->meta_data[$lang_meta_key];
			}
		}

		return $this->rules;
	}

	/**
	 * Get sanitize rules of current shipping rule
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_sanitize_rules() {
		return array_map(function ($rule) {
			return wp_parse_args($rule, Utils::get_rule_values());
		}, $this->get_rules());
	}

	/**
	 * Get active rules of current shipping rule
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_active_rules() {
		$rules = array_filter($this->get_sanitize_rules(), function ($rule) {
			if ('start_after_date' === $rule['active_on']) {
				$active_on_date = strtotime($rule['start_after_date']);
				if ($active_on_date && $active_on_date > current_time('timestamp')) {
					return false;
				}
			}

			return false == $rule['disabled'] && $rule['conditions'] > 0;
		});

		return $rules;
	}

	/**
	 * Get attached shipping rates
	 * 
	 * @since 1.0.0
	 * @return array
	 */
	public function get_attached_shipping_rates() {
		$zones = \WC_Shipping_Zones::get_zones();
		$rest_world_zone = new \WC_Shipping_Zone(0);

		$zones[] = array(
			'zone_name' => esc_html__('Rest World', 'advanced-rule-based-shipping'),
			'shipping_methods' => $rest_world_zone->get_shipping_methods(false, 'admin')
		);

		$shipping_methods = array();
		foreach ($zones as $zone) {
			foreach ($zone['shipping_methods'] as $shipping_method) {
				if ('advanced_rule_based_shipping' == $shipping_method->id) {
					if ($this->get_id() == $shipping_method->get_option('shipping_rule')) {
						$shipping_methods[$zone['zone_name']][] = $shipping_method;
					}
				}
			}
		}

		return $shipping_methods;
	}

	/**
	 * Get settings
	 * 
	 * @since 1.1.1
	 * @return array
	 */
	public function get_settings() {
		return wp_parse_args($this->settings, Utils::get_shipping_rule_settings());
	}

	/**
	 * Get value from settings
	 * 
	 * @since 1.1.1
	 * @return mixed
	 */
	public function get_setting($key, $default = null) {
		return array_key_exists($key, $this->get_settings()) ? $this->settings[$key] : $default;
	}

	/**
	 * Get export data
	 * 
	 * @since 1.1.1
	 * @return array
	 */
	public function get_export_data() {

		$rules = array_map(function ($rule) {
			if (!isset($rule['conditions']) || !is_array($rule['conditions']) || count($rule['conditions']) == 0) {
				return $rule;
			}

			array_walk($rule['conditions'], function (&$condition) {
				if (isset($condition['cart_product_shipping_class']) && is_array($condition['cart_product_shipping_class'])) {
					$shipping_class_slugs = array();
					foreach ($condition['cart_product_shipping_class'] as $shipping_class_id) {
						$term = get_term($shipping_class_id, 'product_shipping_class');
						if (!is_wp_error($term)) {
							$shipping_class_slugs[] = $term->slug;
						}
					}

					$condition['cart_product_shipping_class'] = $shipping_class_slugs;
				}

				if (isset($condition['cart_products_product_shipping_class']) && is_array($condition['cart_products_product_shipping_class'])) {
					$shipping_class_slugs = array();
					foreach ($condition['cart_products_product_shipping_class'] as $shipping_class_id) {
						$term = get_term($shipping_class_id, 'product_shipping_class');
						if (!is_wp_error($term)) {
							$shipping_class_slugs[] = $term->slug;
						}
					}

					$condition['cart_products_product_shipping_class'] = $shipping_class_slugs;
				}
			});

			return $rule;
		}, $this->rules);

		return array(
			'post_title' => $this->title,
			'post_type' => self::POST_TYPE,
			'post_content' => $rules,
			'meta_input' => array(
				'rule_settings' => $this->settings,
				'original_rule_id' => $this->id
			)
		);
	}
}
