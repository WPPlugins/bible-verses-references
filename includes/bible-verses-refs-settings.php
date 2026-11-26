<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Bible_Verses_References_Settings {

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'create_plugin_settings_page' ) );
		add_action( 'admin_init', array( $this, 'setup_sections' ) );
		add_action( 'admin_init', array( $this, 'setup_fields' ) );
	}

	/**
	 * Retorna as traduções suportadas pelo Bible API.
	 *
	 * @return array<string, string>
	 */
	public static function get_available_translations() {
		return array(
			'almeida'    => __( 'João Ferreira de Almeida (Portuguese)', 'bible-verses-refs' ),
			'kjv'        => __( 'King James Version (English)', 'bible-verses-refs' ),
			'web'        => __( 'World English Bible (English)', 'bible-verses-refs' ),
			'asv'        => __( 'American Standard Version 1901 (English)', 'bible-verses-refs' ),
			'bbe'        => __( 'Bible in Basic English (English)', 'bible-verses-refs' ),
			'darby'      => __( 'Darby Bible (English)', 'bible-verses-refs' ),
			'dra'        => __( 'Douay-Rheims 1899 American Edition (English)', 'bible-verses-refs' ),
			'oeb-cw'     => __( 'Open English Bible Commonwealth Edition (English - UK)', 'bible-verses-refs' ),
			'webbe'      => __( 'World English Bible British Edition (English - UK)', 'bible-verses-refs' ),
			'oeb-us'     => __( 'Open English Bible US Edition (English - US)', 'bible-verses-refs' ),
			'ylt'        => __( "Young's Literal Translation (English)", 'bible-verses-refs' ),
			'clementine' => __( 'Clementine Latin Vulgate (Latin)', 'bible-verses-refs' ),
			'bkr'        => __( 'Bible kralická (Czech)', 'bible-verses-refs' ),
			'rccv'       => __( 'Protestant Romanian Corrected Cornilescu Version (Romanian)', 'bible-verses-refs' ),
			'cherokee'   => __( 'Cherokee New Testament (Cherokee)', 'bible-verses-refs' ),
		);
	}

	public function create_plugin_settings_page() {
		add_options_page(
			__( 'Bible Verses References', 'bible-verses-refs' ),
			__( 'Bible Verses Refs', 'bible-verses-refs' ),
			'manage_options',
			'bible_verses_references',
			array( $this, 'plugin_settings_page_content' )
		);
	}

	public function plugin_settings_page_content() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'bible_verses_refs_fields' );
				do_settings_sections( 'bible_verses_refs_fields' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public function setup_sections() {
		add_settings_section(
			'bible_verses_refs_translation_section',
			__( 'Translation settings', 'bible-verses-refs' ),
			array( $this, 'section_callback' ),
			'bible_verses_refs_fields'
		);

		add_settings_section(
			'bible_verses_refs_display_section',
			__( 'Display and scope settings', 'bible-verses-refs' ),
			array( $this, 'section_callback' ),
			'bible_verses_refs_fields'
		);
	}

	public function section_callback( $arguments ) {
		switch ( $arguments['id'] ) {
			case 'bible_verses_refs_translation_section':
				echo '<p>' . esc_html__( 'Set the translation of the biblical text according to your language.', 'bible-verses-refs' ) . '</p>';
				break;
			case 'bible_verses_refs_display_section':
				echo '<p>' . esc_html__( 'Customize the popup appearance and where biblical references are detected. Use [bvr_ignore]...[/bvr_ignore] or the CSS class "no-bible-ref" to skip specific blocks.', 'bible-verses-refs' ) . '</p>';
				break;
		}
	}

	public function setup_fields() {
		$defaults = Bible_Verses_References::get_default_settings();

		$fields = array(
			array(
				'uid'          => 'translations',
				'label'        => __( 'Translation', 'bible-verses-refs' ),
				'section'      => 'bible_verses_refs_translation_section',
				'type'         => 'select',
				'options'      => self::get_available_translations(),
				'default'      => $defaults['translations'],
				'supplemental' => __( 'Version used when fetching biblical passages.', 'bible-verses-refs' ),
			),
			array(
				'uid'          => 'theme',
				'label'        => __( 'Popup theme', 'bible-verses-refs' ),
				'section'      => 'bible_verses_refs_display_section',
				'type'         => 'select',
				'options'      => array(
					'light' => __( 'Light', 'bible-verses-refs' ),
					'dark'  => __( 'Dark', 'bible-verses-refs' ),
					'auto'  => __( 'Automatic (follow system)', 'bible-verses-refs' ),
				),
				'default'      => $defaults['theme'],
				'supplemental' => __( 'Color scheme applied to the floating verse popup.', 'bible-verses-refs' ),
			),
			array(
				'uid'          => 'show_icon',
				'label'        => __( 'Reference indicator icon', 'bible-verses-refs' ),
				'section'      => 'bible_verses_refs_display_section',
				'type'         => 'checkbox_single',
				'checkbox_lbl' => __( 'Show a small icon after each detected biblical reference', 'bible-verses-refs' ),
				'default'      => $defaults['show_icon'],
			),
			array(
				'uid'          => 'enable_excerpt',
				'label'        => __( 'Excerpts', 'bible-verses-refs' ),
				'section'      => 'bible_verses_refs_display_section',
				'type'         => 'checkbox_single',
				'checkbox_lbl' => __( 'Detect biblical references inside post excerpts', 'bible-verses-refs' ),
				'default'      => $defaults['enable_excerpt'],
			),
			array(
				'uid'          => 'enable_comments',
				'label'        => __( 'Comments', 'bible-verses-refs' ),
				'section'      => 'bible_verses_refs_display_section',
				'type'         => 'checkbox_single',
				'checkbox_lbl' => __( 'Detect biblical references inside reader comments', 'bible-verses-refs' ),
				'default'      => $defaults['enable_comments'],
			),
		);

		foreach ( $fields as $field ) {
			add_settings_field(
				$field['uid'],
				$field['label'],
				array( $this, 'field_callback' ),
				'bible_verses_refs_fields',
				$field['section'],
				$field
			);
		}

		register_setting(
			'bible_verses_refs_fields',
			'bible_verses_refs_settings',
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitiza e valida todas as opções antes de salvar no banco.
	 *
	 * @param mixed $input Dados enviados pelo formulário.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults  = Bible_Verses_References::get_default_settings();
		$sanitized = array();

		if ( ! is_array( $input ) ) {
			return $defaults;
		}

		$allowed_translations = array_keys( self::get_available_translations() );
		$translation          = isset( $input['translations'] ) ? sanitize_key( $input['translations'] ) : $defaults['translations'];
		$sanitized['translations'] = in_array( $translation, $allowed_translations, true ) ? $translation : $defaults['translations'];

		$allowed_themes     = array( 'light', 'dark', 'auto' );
		$theme              = isset( $input['theme'] ) ? sanitize_key( $input['theme'] ) : $defaults['theme'];
		$sanitized['theme'] = in_array( $theme, $allowed_themes, true ) ? $theme : $defaults['theme'];

		$sanitized['show_icon']       = ! empty( $input['show_icon'] ) ? 1 : 0;
		$sanitized['enable_excerpt']  = ! empty( $input['enable_excerpt'] ) ? 1 : 0;
		$sanitized['enable_comments'] = ! empty( $input['enable_comments'] ) ? 1 : 0;

		return $sanitized;
	}

	public function field_callback( $arguments ) {
		$settings = Bible_Verses_References::get_settings();
		$uid      = $arguments['uid'];
		$value    = isset( $settings[ $uid ] ) ? $settings[ $uid ] : $arguments['default'];
		$field_id = 'bible_verses_refs_settings_' . $uid;

		switch ( $arguments['type'] ) {
			case 'select':
				if ( ! empty( $arguments['options'] ) && is_array( $arguments['options'] ) ) {
					printf(
						'<select name="bible_verses_refs_settings[%1$s]" id="%2$s">',
						esc_attr( $uid ),
						esc_attr( $field_id )
					);
					foreach ( $arguments['options'] as $key => $label ) {
						printf(
							'<option value="%1$s" %2$s>%3$s</option>',
							esc_attr( $key ),
							selected( (string) $value, (string) $key, false ),
							esc_html( $label )
						);
					}
					echo '</select>';
				}
				break;

			case 'checkbox_single':
				printf(
					'<label for="%1$s"><input type="checkbox" id="%1$s" name="bible_verses_refs_settings[%2$s]" value="1" %3$s /> %4$s</label>',
					esc_attr( $field_id ),
					esc_attr( $uid ),
					checked( 1, (int) $value, false ),
					esc_html( $arguments['checkbox_lbl'] )
				);
				break;
		}

		if ( ! empty( $arguments['supplemental'] ) ) {
			printf( '<p class="description">%s</p>', esc_html( $arguments['supplemental'] ) );
		}
	}
}

new Bible_Verses_References_Settings();
