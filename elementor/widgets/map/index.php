<?php

class EyeOn_Map_Widget extends \Elementor\Widget_Base {
  public function get_name() {
      return 'eyeon_map_widget';
  }

  public function get_title() {
      return __( 'EyeOn Map', EYEON_NAMESPACE );
  }

  public function get_icon() {
      return 'eicon-map-pin';
  }

  public function get_categories() {
      return ['eyeon'];
  }

  /**
   * The map bundle (V1 `eyeon-map` or V2 `eyeon-map-v2`) is intentionally NOT
   * declared here. Elementor (3.24+) snapshots get_script_depends() and
   * get_style_depends() into the `_elementor_page_assets` post meta the first
   * time a page is saved/rendered and reuses it forever, so a page saved while
   * the center was on V1 kept enqueueing the V1 bundle after the center moved
   * to V2. render.php enqueues the correct bundle for the center's current
   * map version, and eyeon_elementor_dequeue_stale_map_bundle() (see
   * elementor/RegisterWidgets.php) removes a stale one from old snapshots.
   */
  public function get_script_depends() {
    return [];
  }

  public function get_style_depends() {
    return [
      'eyeon-elementor-style'
    ];
  }

  protected function render() {
    global $mcd_settings;
    include dirname(__FILE__) . '/render.php';
  }

  protected function register_controls() {

    $this->start_controls_section(
      'map_settings',
      [
        'label' => esc_html__( 'Settings', EYEON_NAMESPACE ),
        'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
      ]
    );

    $this->add_responsive_control(
      'map_height',
      [
        'label' => esc_html__( 'Map Height', EYEON_NAMESPACE ),
        'type' => \Elementor\Controls_Manager::SLIDER,
        'range' => [
          'px' => [
            'min' => 0,
            'max' => 1000,
            'step' => 1
          ],
        ],
        'size_units' => ['px'],
        'default' => [
          'unit' => 'px',
          'size' => 600,
        ],
        'selectors' => [
          '{{WRAPPER}} .eyeon-map .eyeon-wrapper #root' => 'height: {{SIZE}}{{UNIT}}; position: relative;',
        ],
      ]
    );

    $this->add_control(
			'custom_center_id',
			[
				'label' => esc_html__( 'CENTER ID', EYEON_NAMESPACE ),
				'type' => \Elementor\Controls_Manager::TEXT,
        'description' => 'Override the Center ID you have in plugin settings.'
			]
		);

    $this->end_controls_section();

  }

}
