<?php
/**
 * Native Elementor Language Switcher Widget ("MultiBasa").
 *
 * Compatible with BOTH Elementor Free and Elementor Pro (including Theme Builder Header/Footer
 * templates and Elementor v3/v4). Uses MultiBasa's zero-jQuery local SVG switcher markup and
 * exposes native Elementor Content & Style controls.
 *
 * @package MultiBasa\Integrations
 */

declare(strict_types=1);

namespace MultiBasa\Pro\Integrations;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;
use MultiBasa\Core\Plugin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
	return;
}

final class ElementorSwitcherWidget extends Widget_Base {

	public function get_name(): string {
		return 'multibasa_language_switcher';
	}

	public function get_title(): string {
		return 'MultiBasa';
	}

	public function get_icon(): string {
		return 'eicon-globe';
	}

	/**
	 * Available in Elementor Free & Pro under the standard General category.
	 *
	 * @return array<int, string>
	 */
	public function get_categories(): array {
		return array( 'general' );
	}

	/**
	 * Searchable keywords inside the Elementor widget drawer.
	 *
	 * @return array<int, string>
	 */
	public function get_keywords(): array {
		return array(
			'multibasa',
			'language',
			'bahasa',
			'switcher',
			'selector',
			'translate',
			'translator',
			'multilingual',
			'flags',
		);
	}

	/**
	 * Ensure MultiBasa's lightweight switcher CSS loads in Elementor Editor & Frontend.
	 *
	 * @return array<int, string>
	 */
	public function get_style_depends(): array {
		return array( 'mlbs-switcher' );
	}

	/**
	 * Ensure MultiBasa's zero-jQuery switcher JS loads in Elementor Editor & Frontend.
	 *
	 * @return array<int, string>
	 */
	public function get_script_depends(): array {
		return array( 'mlbs-switcher' );
	}

	protected function register_controls(): void {
		// ── CONTENT TAB ──────────────────────────────────────────────────────
		$this->start_controls_section(
			'mlbs_content_section',
			array(
				'label' => __( 'Pengaturan Pemilih Bahasa', 'multibasa' ),
				'tab'   => Controls_Manager::TAB_CONTENT,
			)
		);

		$this->add_control(
			'switcher_style',
			array(
				'label'   => __( 'Gaya Tampilan', 'multibasa' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'default',
				'options' => array(
					'default'  => __( 'Ikuti Pengaturan MultiBasa', 'multibasa' ),
					'dropdown' => __( 'Dropdown Pill (Ringkas)', 'multibasa' ),
					'inline'   => __( 'Baris Teks (Inline)', 'multibasa' ),
					'flags'    => __( 'Bendera Minimalis', 'multibasa' ),
				),
			)
		);

		$this->add_control(
			'show_flags',
			array(
				'label'        => __( 'Tampilkan Bendera SVG', 'multibasa' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Ya', 'multibasa' ),
				'label_off'    => __( 'Tidak', 'multibasa' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);

		$this->add_control(
			'show_native',
			array(
				'label'        => __( 'Tampilkan Nama Bahasa', 'multibasa' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Ya', 'multibasa' ),
				'label_off'    => __( 'Kode', 'multibasa' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => array(
					'switcher_style!' => 'flags',
				),
			)
		);

		$this->add_responsive_control(
			'alignment',
			array(
				'label'     => __( 'Perataan', 'multibasa' ),
				'type'      => Controls_Manager::CHOOSE,
				'options'   => array(
					'flex-start' => array(
						'title' => __( 'Kiri', 'multibasa' ),
						'icon'  => 'eicon-text-align-left',
					),
					'center'     => array(
						'title' => __( 'Tengah', 'multibasa' ),
						'icon'  => 'eicon-text-align-center',
					),
					'flex-end'   => array(
						'title' => __( 'Kanan', 'multibasa' ),
						'icon'  => 'eicon-text-align-right',
					),
				),
				'default'   => 'flex-start',
				'selectors' => array(
					'{{WRAPPER}} .mlbs-el-switcher-wrap' => 'display:flex;justify-content:{{VALUE}};',
				),
			)
		);

		$this->end_controls_section();

		// ── STYLE TAB: BUTTON / INLINE ITEMS ─────────────────────────────────
		$this->start_controls_section(
			'mlbs_style_trigger_section',
			array(
				'label' => __( 'Tombol & Item Bahasa', 'multibasa' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			array(
				'name'     => 'trigger_typography',
				'selector' => '{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a, {{WRAPPER}} .mlbs-switcher-link',
			)
		);

		$this->add_control(
			'trigger_text_color',
			array(
				'label'     => __( 'Warna Teks', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_bg_color',
			array(
				'label'     => __( 'Warna Latar', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_hover_text_color',
			array(
				'label'     => __( 'Warna Teks (Hover / Aktif)', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-btn:hover, {{WRAPPER}} .mlbs-switcher-inline a:hover, {{WRAPPER}} .mlbs-switcher-inline a.is-active' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'trigger_hover_bg_color',
			array(
				'label'     => __( 'Warna Latar (Hover / Aktif)', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-btn:hover, {{WRAPPER}} .mlbs-switcher-inline a:hover, {{WRAPPER}} .mlbs-switcher-inline a.is-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			array(
				'name'     => 'trigger_border',
				'selector' => '{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a',
			)
		);

		$this->add_responsive_control(
			'trigger_border_radius',
			array(
				'label'      => __( 'Radius Sudut', 'multibasa' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', '%' ),
				'selectors'  => array(
					'{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'trigger_padding',
			array(
				'label'      => __( 'Padding', 'multibasa' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => array( 'px', 'em' ),
				'selectors'  => array(
					'{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				),
			)
		);

		$this->add_responsive_control(
			'flag_width',
			array(
				'label'      => __( 'Ukuran Bendera (px)', 'multibasa' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array(
					'px' => array(
						'min' => 12,
						'max' => 36,
					),
				),
				'selectors'  => array(
					'{{WRAPPER}} .mlbs-flag' => 'width: {{SIZE}}{{UNIT}};height: auto;',
				),
			)
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			array(
				'name'     => 'trigger_shadow',
				'selector' => '{{WRAPPER}} .mlbs-switcher-btn, {{WRAPPER}} .mlbs-switcher-inline a',
			)
		);

		$this->end_controls_section();

		// ── STYLE TAB: DROPDOWN MENU ─────────────────────────────────────────
		$this->start_controls_section(
			'mlbs_style_dropdown_section',
			array(
				'label' => __( 'Menu Dropdown', 'multibasa' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$this->add_control(
			'dropdown_bg_color',
			array(
				'label'     => __( 'Warna Latar Dropdown', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-menu' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_text_color',
			array(
				'label'     => __( 'Warna Teks Item', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-menu .mlbs-switcher-link' => 'color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_hover_bg_color',
			array(
				'label'     => __( 'Warna Hover Item', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-menu .mlbs-switcher-link:hover, {{WRAPPER}} .mlbs-switcher-menu .mlbs-switcher-link.is-active' => 'background-color: {{VALUE}};',
				),
			)
		);

		$this->add_control(
			'dropdown_active_text_color',
			array(
				'label'     => __( 'Warna Teks Aktif', 'multibasa' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array(
					'{{WRAPPER}} .mlbs-switcher-menu .mlbs-switcher-link.is-active' => 'color: {{VALUE}};',
				),
			)
		);

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings    = $this->get_settings_for_display();
		$plugin      = Plugin::instance();
		$style       = (string) ( $settings['switcher_style'] ?? 'default' );
		if ( 'default' === $style || '' === $style ) {
			$style = (string) $plugin->settings()->get( 'switcher_style', 'dropdown' );
		}

		$show_flags  = 'yes' === (string) ( $settings['show_flags'] ?? 'yes' );
		$show_native = 'yes' === (string) ( $settings['show_native'] ?? 'yes' );

		$html = $plugin->switcher()->render(
			array(
				'style'       => $style,
				'show_flags'  => $show_flags,
				'show_native' => $show_native,
				'source'      => 'elementor',
			)
		);

		echo '<div class="mlbs-el-switcher-wrap">';
		if ( '' !== trim( $html ) ) {
			// Output generated by Switcher::render() with full escaping on all URLs, attributes, and labels.
			echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		} elseif ( class_exists( '\Elementor\Plugin' ) && \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			printf(
				'<div style="display:inline-flex;align-items:center;gap:8px;padding:7px 12px;border:1px dashed #cbd5e1;border-radius:8px;background:#f8fafc;color:#475569;font-size:12.5px;"><strong>MultiBasa</strong> — %s</div>',
				esc_html__( 'Tambahkan minimal 1 bahasa target di MultiBasa → Bahasa & URL.', 'multibasa' )
			);
		}
		echo '</div>';
	}
}
