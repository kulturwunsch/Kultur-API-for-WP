<?php

namespace Elementor;

class Controls_Manager
{
	const TAB_CONTENT = 'content';
	const SELECT2 = 'select2';
	const SELECT = 'select';
	const SWITCHER = 'switcher';
	const NUMBER = 'number';
}

class Widget_Base
{
	public $controls = [];
	private $settings;

	public function __construct($data = [], $args = null)
	{
		$this->settings = $data['settings'] ?? [];
	}

	protected function start_controls_section($name, $args) {}
	protected function end_controls_section() {}
	protected function add_control($name, $args) { $this->controls[$name] = $args; }
	protected function get_settings_for_display() { return $this->settings; }
	public function test_register_controls() { $this->register_controls(); }
	public function test_render() { $this->render(); }
}
