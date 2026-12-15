<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The HTML layout of e-mails (template email/email-template.php, can be overridden in the theme: d2g/email/).
 *
 * - The plugin's own e-mails always use it (d2gc_html_email()).
 * - With "Use this layout for all e-mails of the website" (Settings → E-mail) every other e-mail gets it too,
 *   e.g. Contact Form 7 and the WordPress e-mails. Works via the wp_mail filter, so also with mail plugins that
 *   replace wp_mail (e.g. SendGrid). E-mails that already have their own layout (a full HTML document) stay as they are.
 * - The footer text can be translated with Polylang / WPML.
 */
class D2GC_Email {

	const OPT_FOOTER   = 'd2gc_email_footer';
	const OPT_WRAP_ALL = 'd2gc_email_wrap_all';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_footer' ) );
		if ( '1' === (string) get_option( self::OPT_WRAP_ALL ) ) {
			// late, so other plugins have changed the message first
			add_filter( 'wp_mail', array( __CLASS__, 'wrap_mail' ), 999 );
			// Contact Form 7 puts its HTML e-mails into an empty HTML document, which would count as an own layout
			add_filter( 'wpcf7_mail_html_header', '__return_empty_string' );
			add_filter( 'wpcf7_mail_html_footer', '__return_empty_string' );
		}
	}

	/**
	 * (admin_init) The footer text can be translated with Polylang / WPML.
	 */
	public static function register_footer() {
		D2GC_Translations::register_string( self::OPT_FOOTER, (string) get_option( self::OPT_FOOTER, '' ), true );
	}

	/**
	 * The footer text in a language.
	 *
	 * @param string $language e.g. nl, empty = the current language
	 * @return string HTML
	 */
	public static function footer( $language = '' ) {
		$footer = trim( (string) get_option( self::OPT_FOOTER, '' ) );
		if ( '' === $footer ) {
			return '';
		}
		return wpautop( make_clickable( D2GC_Translations::translate_string( self::OPT_FOOTER, $footer, $language ) ) );
	}

	/**
	 * Puts content into the e-mail layout.
	 *
	 * @param string $content  HTML
	 * @param string $language language of the footer, e.g. nl, empty = the current language
	 * @return string full HTML document
	 */
	public static function render( $content, $language = '' ) {
		$logo     = wp_get_attachment_image_src( (int) get_option( 'd2gc_logo' ), 'full' );
		$logo_url = $logo ? $logo[0] : '';
		$site_url = home_url( '/' );
		$footer   = self::footer( $language );

		add_filter( 'safe_style_css', array( __CLASS__, 'allowed_css' ) );
		ob_start();
		include d2gc_locate_template( 'email/email-template.php' );
		$html = (string) ob_get_clean();
		remove_filter( 'safe_style_css', array( __CLASS__, 'allowed_css' ) );
		return $html;
	}

	/**
	 * HTML that is allowed in the content of an e-mail (wp_kses() in the template): as in posts, and what e-mails of
	 * other plugins use for their layout. No scripts or forms.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		$allowed          = wp_kses_allowed_html( 'post' );
		$allowed['style'] = array( 'type' => true, 'media' => true );
		foreach ( array( 'table', 'tbody', 'thead', 'tfoot', 'tr', 'td', 'th' ) as $tag ) {
			$allowed[ $tag ] = array_merge( $allowed[ $tag ] ?? array(), array_fill_keys( array( 'align', 'valign', 'bgcolor', 'width', 'height', 'border', 'cellpadding', 'cellspacing', 'background' ), true ) );
		}
		$allowed['center'] = array( 'style' => true, 'class' => true );
		return $allowed;
	}

	/** @return string[] protocols in links and images, cid: = images inside the e-mail */
	public static function allowed_protocols() {
		return array_merge( wp_allowed_protocols(), array( 'cid' ) );
	}

	/** (safe_style_css, only while an e-mail is rendered) */
	public static function allowed_css( $properties ) {
		return array_merge( $properties, array( 'display', 'word-wrap', 'overflow-wrap', 'word-break', 'mso-line-height-rule', 'mso-table-lspace', 'mso-table-rspace', '-webkit-text-size-adjust' ) );
	}

	/**
	 * (wp_mail) Puts every e-mail without its own layout into the e-mail layout and sends it as HTML.
	 *
	 * @param array $args to, subject, message, headers, attachments
	 * @return array
	 */
	public static function wrap_mail( $args ) {
		$message = (string) ( $args['message'] ?? '' );
		if ( '' === trim( $message ) || preg_match( '/<html[\s>]|<body[\s>]/i', $message ) ) {
			return $args;
		}

		$headers = $args['headers'] ?? array();
		$headers = is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );

		$is_html = false;
		foreach ( $headers as $key => $header ) {
			if ( preg_match( '/^\s*content-type\s*:/i', (string) $header ) ) {
				$is_html = false !== stripos( (string) $header, 'html' );
				unset( $headers[ $key ] );
			}
		}
		// e.g. a plugin that sets text/html via the wp_mail_content_type filter and sends HTML without a header
		if ( ! $is_html ) {
			$is_html = (bool) preg_match( '/<\/?(p|br|a|div|table|span|strong|b|em|h[1-6]|ul|ol|li|img)\b/i', $message );
		}

		if ( ! $is_html ) {
			// plain text: links like <https://…> (WordPress e-mails) become normal links, line breaks stay
			$message = preg_replace( '/<(https?:\/\/[^>\s]+)>/i', '$1', $message );
			$message = wpautop( make_clickable( esc_html( $message ) ) );
		}

		$headers[]       = 'Content-Type: text/html; charset=UTF-8';
		$args['headers'] = array_values( array_filter( array_map( 'trim', $headers ) ) );
		$args['message'] = self::render( $message );
		return $args;
	}
}
