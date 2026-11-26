<?php
/*
    Plugin Name: Bible Verses References
    Version: 1.2.0
    Description: This plugin adds a popup to all bible references present in the content.
    Author: Klaylton Fernando
    Author URI: https://github.com/klaylton
    Plugin URI: https://blogdosemeador.com
    License: GPL-2.0+
    License URI: http://www.gnu.org/licenses/gpl-2.0.txt
    Requires at least: 5.0
    Requires PHP: 7.0
    Text Domain: bible-verses-refs
    Domain Path: /languages
*/

if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'BIBLE_VERSES_REFERENCES_VERSION', '1.2.0' );
define( 'BIBLE_VERSES_REFERENCES_API_URL', 'https://blogdosemeador.com/wp-json/bible/v1/reference' );

require_once plugin_dir_path( __FILE__ ) . 'includes/bible-verses-refs-activate.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/bible-verses-refs-deactivate.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/class-bible-reference-detector.php';
require_once plugin_dir_path( __FILE__ ) . 'includes/bible-verses-refs-settings.php';

class Bible_Verses_References {

	/**
	 * Instância singleton.
	 *
	 * @var Bible_Verses_References|null
	 */
	private static $instance = null;

	/**
	 * Detector de referências bíblicas.
	 *
	 * @var Bible_Reference_Detector
	 */
	private $detector;

	/**
	 * Construtor privado.
	 */
	private function __construct() {
		$this->detector = new Bible_Reference_Detector();

		register_activation_hook( __FILE__, 'bible_verses_references_activate' );
		register_deactivation_hook( __FILE__, 'bible_verses_references_deactivate' );

		add_action( 'init', array( $this, 'load_plugin_textdomain' ) );
		add_action( 'init', array( $this, 'register_shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

		add_filter( 'the_content', array( $this, 'process_content' ), 20 );

		$settings = self::get_settings();
		if ( ! empty( $settings['enable_excerpt'] ) ) {
			add_filter( 'the_excerpt', array( $this, 'process_content' ), 20 );
		}
		if ( ! empty( $settings['enable_comments'] ) ) {
			add_filter( 'comment_text', array( $this, 'process_content' ), 20 );
		}
	}

	/**
	 * Retorna a instância única da classe.
	 *
	 * @return Bible_Verses_References
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Retorna os valores padrão das configurações do plugin.
	 *
	 * @return array
	 */
	public static function get_default_settings() {
		$locale = function_exists( 'get_locale' ) ? get_locale() : 'en_US';
		$default_translation = ( 0 === strpos( $locale, 'pt' ) ) ? 'almeida' : 'web';

		return array(
			'translations'    => $default_translation,
			'theme'           => 'light',
			'show_icon'       => 1,
			'enable_excerpt'  => 0,
			'enable_comments' => 0,
		);
	}

	/**
	 * Retorna as configurações salvas mescladas com os valores padrão.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( 'bible_verses_refs_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_default_settings() );
	}

	/**
	 * Registra estilos e scripts (enfileirados condicionalmente apenas quando houver referências).
	 */
	public function register_assets() {
		$settings = self::get_settings();
		$locale   = function_exists( 'get_locale' ) ? get_locale() : 'en_US';
		$api_lang = ( 0 === strpos( $locale, 'pt' ) ) ? 'pt_BR' : 'en_US';

		$data = array(
			'apiUrl'      => BIBLE_VERSES_REFERENCES_API_URL,
			'translation' => $settings['translations'],
			'lang'        => $api_lang,
			'theme'       => $settings['theme'],
			'i18n'        => array(
				'loading'  => __( 'Loading...', 'bible-verses-refs' ),
				'error'    => __( 'Could not load the biblical text. Please try again.', 'bible-verses-refs' ),
				'notFound' => __( 'Reference not found in this translation.', 'bible-verses-refs' ),
				'copy'     => __( 'Copy', 'bible-verses-refs' ),
				'copied'   => __( 'Copied!', 'bible-verses-refs' ),
				'close'    => __( 'Close', 'bible-verses-refs' ),
			),
		);

		wp_register_style(
			'bible-verses-refs-css',
			plugin_dir_url( __FILE__ ) . 'includes/css/bible-verses-refs.css',
			array(),
			BIBLE_VERSES_REFERENCES_VERSION,
			'all'
		);

		wp_register_script(
			'bible-verses-refs-js',
			plugin_dir_url( __FILE__ ) . 'includes/js/bible-verses-refs.js',
			array(),
			BIBLE_VERSES_REFERENCES_VERSION,
			true
		);

		wp_localize_script( 'bible-verses-refs-js', 'bible_verses_refs', $data );
	}

	/**
	 * Processa o conteúdo procurando referências bíblicas e enfileira os assets se houver ocorrências.
	 *
	 * @param string $content Conteúdo do post/resumo/comentário.
	 * @return string
	 */
	public function process_content( $content ) {
		if ( is_admin() || is_feed() || ! is_string( $content ) || '' === $content ) {
			return $content;
		}

		$settings  = self::get_settings();
		$show_icon = ! empty( $settings['show_icon'] );
		$result    = $this->detector->process_html( $content, $show_icon );

		if ( $result['count'] > 0 ) {
			wp_enqueue_style( 'bible-verses-refs-css' );
			wp_enqueue_script( 'bible-verses-refs-js' );
		}

		return $result['content'];
	}

	/**
	 * Registra shortcodes do plugin.
	 */
	public function register_shortcodes() {
		add_shortcode( 'bvr_ignore', array( $this, 'ignore_shortcode' ) );
	}

	/**
	 * Shortcode [bvr_ignore]...[/bvr_ignore] para excluir trechos da detecção automática.
	 *
	 * @param array       $atts    Atributos do shortcode.
	 * @param string|null $content Conteúdo interno.
	 * @return string
	 */
	public function ignore_shortcode( $atts, $content = null ) {
		if ( null === $content ) {
			return '';
		}
		return '<span class="no-bible-ref">' . do_shortcode( $content ) . '</span>';
	}

	/**
	 * Carrega o textdomain de tradução do plugin.
	 */
	public function load_plugin_textdomain() {
		load_plugin_textdomain(
			'bible-verses-refs',
			false,
			dirname( plugin_basename( __FILE__ ) ) . '/languages/'
		);
	}
}

Bible_Verses_References::get_instance();
