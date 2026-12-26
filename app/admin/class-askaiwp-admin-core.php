<?php
/**
 * Admin settings for the plugin.
 *
 * @package Askai
 */

/**
 * Exit if accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// If class is exist, then don't execute this.
if ( ! class_exists( 'AskaiWP_Admin_Core' ) ) {

	/**
	 * Class for fofc core.
	 */
	class AskaiWP_Admin_Core {

		/**
		 * Constructor for class.
		 */
		public function __construct() {

			// Plugin's setting page.
			add_action( 'admin_menu', array( $this, 'askai_settings_page' ) );

			// Register settings fields.
			add_action( 'admin_init', array( $this, 'askai_register_settings' ) );

			// Warn about a key that version 1.0.0 made public.
			add_action( 'admin_notices', array( $this, 'askai_old_key_notice' ) );
		}

		/**
		 * Add settings page.
		 *
		 * @return void
		 */
		public function askai_settings_page() {
			add_submenu_page(
				'options-general.php',
				esc_html__( 'AskaiWP Settings', 'askaiwp' ),
				esc_html__( 'AskaiWP', 'askaiwp' ),
				'manage_options',
				'askaiwp',
				array( $this, 'askai_admin_settings' ),
				80
			);
		}

		/**
		 * Settings fields.
		 *
		 * @return void
		 */
		public function askai_admin_settings() {
			?>
			<div class="wrap">
				<h1><?php esc_html_e( 'AskaiWP Settings', 'askaiwp' ); ?></h1>
				<form method="post" action="options.php" novalidate="novalidate">
					<?php settings_fields( 'askaiwp_settings' ); ?>
					<table class="form-table" role="presentation">
					<?php do_settings_sections( 'askaiwp' ); ?>
					</table>
					<?php submit_button(); ?>
				</form>
			</div>
			<?php
		}

		/**
		 * Register setting fields.
		 *
		 * @return void
		 */
		public function askai_register_settings() {

			register_setting(
				'askaiwp_settings',
				'askaiwp_setting',
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'askai_sanitize_settings' ),
				)
			);

			// General Section.
			add_settings_section(
				'askaiwp_settings_general_section',
				esc_html__( 'General', 'askaiwp' ),
				array( $this, 'askai_setting_section_cb' ),
				'askaiwp',
				array(
					'description' => esc_html__( 'General Setting for AI Chatbox.', 'askaiwp' ),
				)
			);

			// General section fields.
			add_settings_field(
				'ai_name',
				esc_html__( 'AI Name', 'askaiwp' ),
				array( $this, 'askai_setting_field_callback' ),
				'askaiwp',
				'askaiwp_settings_general_section',
				array(
					'name'        => 'ai_name',
					'class'       => 'regular-text',
					'type'        => 'text',
					'description' => __( 'Give name to your AI', 'askaiwp' ),
				)
			);

			add_settings_field(
				'gemini_prompt',
				esc_html__( 'Prompt', 'askaiwp' ),
				array( $this, 'askai_setting_field_callback' ),
				'askaiwp',
				'askaiwp_settings_general_section',
				array(
					'name'        => 'gemini_prompt',
					'class'       => 'large-text',
					'type'        => 'textarea',
					'description' => esc_html__( 'Instructions for the AI. Leave empty to use the default.', 'askaiwp' ),
				)
			);

			add_settings_field(
				'daily_limit',
				esc_html__( 'Daily limit', 'askaiwp' ),
				array( $this, 'askai_setting_field_callback' ),
				'askaiwp',
				'askaiwp_settings_general_section',
				array(
					'name'        => 'daily_limit',
					'class'       => 'small-text',
					'type'        => 'number',
					'default'     => AskaiWP_REST::DEFAULT_DAILY_LIMIT,
					'description' => esc_html__( 'How many questions all visitors together can ask per day. This protects you from high AI costs. Set 0 for no limit.', 'askaiwp' ),
				)
			);

			$this->askai_register_connector_settings();
		}

		/**
		 * Register the choice of AI connector.
		 *
		 * @return void
		 */
		private function askai_register_connector_settings() {

			$providers = AskaiWP_AI::get_providers();
			$chosen    = AskaiWP_AI::get_setting( 'ai_provider' );
			$link      = '<a href="' . esc_url( admin_url( 'options-connectors.php' ) ) . '">' . esc_html__( 'Settings > Connectors', 'askaiwp' ) . '</a>';

			if ( ! wp_supports_ai() ) {
				$status = esc_html__( 'AI features are turned off on this site, so the chat is hidden.', 'askaiwp' );
			} elseif ( $providers ) {
				/* translators: 1: Names of AI providers. 2: Link to the Connectors page. */
				$status = sprintf( esc_html__( 'Ready to use: %1$s. Manage them in %2$s.', 'askaiwp' ), esc_html( implode( ', ', $providers ) ), $link );
			} else {
				/* translators: %s: Link to the Connectors page. */
				$status = sprintf( esc_html__( 'No AI provider is ready. Install one and add its API key in %s.', 'askaiwp' ), $link );
			}

			// Keep showing a choice that stopped working, so that it can be changed.
			if ( $chosen && ! isset( $providers[ $chosen ] ) ) {
				/* translators: %s: ID of an AI provider. */
				$providers[ $chosen ] = sprintf( __( '%s (not ready)', 'askaiwp' ), $chosen );
			}

			add_settings_section(
				'askaiwp_settings_connector_section',
				esc_html__( 'AI provider', 'askaiwp' ),
				array( $this, 'askai_setting_section_cb' ),
				'askaiwp',
				array( 'description' => $status )
			);

			add_settings_field(
				'ai_provider',
				esc_html__( 'Provider', 'askaiwp' ),
				array( $this, 'askai_setting_field_callback' ),
				'askaiwp',
				'askaiwp_settings_connector_section',
				array(
					'name'        => 'ai_provider',
					'class'       => 'regular-text',
					'type'        => 'select',
					'empty'       => __( 'Automatic', 'askaiwp' ),
					'options'     => $providers,
					'description' => esc_html__( 'Questions and page content are sent to this provider. Automatic lets WordPress choose one.', 'askaiwp' ),
				)
			);
		}

		/**
		 * Tell owners who saved a Gemini key in version 1.0.0 what to do.
		 *
		 * The old key is deleted when the settings are saved, and then this notice goes away.
		 *
		 * @return void
		 */
		public function askai_old_key_notice() {

			$screen = get_current_screen();

			if (
				! AskaiWP_AI::get_setting( 'gemini_api_key' )
				|| ! current_user_can( 'manage_options' )
				|| ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'settings_page_askaiwp' ), true )
			) {
				return;
			}

			echo wp_sprintf(
				'<div class="notice notice-warning"><p><strong>%1$s</strong> %2$s</p><p><a href="https://aistudio.google.com/app/apikey" target="_blank">%3$s</a> | <a href="%4$s">%5$s</a> | <a href="%6$s">%7$s</a></p></div>',
				esc_html__( 'AskaiWP now uses the AI providers in Settings > Connectors.', 'askaiwp' ),
				esc_html__( 'Your old Gemini API key is no longer used. Version 1.0.0 included it in your public pages, where visitors could read it, so delete it in Google AI Studio. Then set up a provider in Connectors with a new key, and save the AskaiWP settings to remove the old key from this site.', 'askaiwp' ),
				esc_html__( 'Google AI Studio', 'askaiwp' ),
				esc_url( admin_url( 'options-connectors.php' ) ),
				esc_html__( 'Connectors', 'askaiwp' ),
				esc_url( admin_url( 'options-general.php?page=askaiwp' ) ),
				esc_html__( 'AskaiWP settings', 'askaiwp' )
			);
		}

		/**
		 * Sanitize setting.
		 *
		 * @param  array $input Setting array.
		 * @return array        Sanitized array.
		 */
		public function askai_sanitize_settings( $input ) {

			if ( ! is_array( $input ) ) {
				return $input;
			}

			$sanitized = array();

			foreach ( $input as $key => $value ) {

				switch ( $key ) {
					case 'gemini_api_key':
					case 'gemini_model':
						// Not used since Connectors.
						break;
					case 'gemini_prompt':
						$sanitized[ $key ] = sanitize_textarea_field( $value );
						break;
					case 'daily_limit':
						$sanitized[ $key ] = '' === trim( $value ) ? '' : (string) absint( $value );
						break;
					default:
						$sanitized[ $key ] = sanitize_text_field( $value );
				}
			}

			return $sanitized;
		}

		/**
		 * Settings description.
		 *
		 * @param  array $args array of settings parameters.
		 * @return void
		 */
		public function askai_setting_section_cb( $args ) {
			echo wp_sprintf(
				'<p>%1$s</p>',
				wp_kses_post( $args['description'] )
			);
		}

		/**
		 * Display fields.
		 *
		 * @param array $args array of settings.
		 * @return void
		 */
		public function askai_setting_field_callback( $args ) {

			$field_name = $args['name'];
			$settings   = get_option( 'askaiwp_setting' );
			$default    = isset( $args['default'] ) ? $args['default'] : '';
			$value      = isset( $settings[ $field_name ] ) && '' !== $settings[ $field_name ] ? $settings[ $field_name ] : $default;
			$class      = $args['class'];

			switch ( $args['type'] ) {

				case 'text':
				case 'number':
					echo wp_sprintf(
						'<input type="%s" name="askaiwp_setting[%s]" value="%s" class="%s" /><p class="description">%s</p>',
						esc_attr( $args['type'] ),
						esc_attr( $field_name ),
						esc_attr( $value ),
						esc_attr( $class ),
						wp_kses_post( $args['description'] )
					);
					break;

				case 'textarea':
					echo wp_sprintf(
						'<textarea name="askaiwp_setting[%s]" class="%s" rows="5" cols="50">%s</textarea><p class="description">%s</p>',
						esc_attr( $field_name ),
						esc_attr( $class ),
						esc_textarea( $value ),
						wp_kses_post( $args['description'] )
					);
					break;

				case 'select':
					$options = $args['options'];
					?>
					<select
						id="<?php echo esc_attr( $field_name ); ?>"
						name="askaiwp_setting[<?php echo esc_attr( $field_name ); ?>]"
					>
						<option value="">
							<?php echo esc_html( $args['empty'] ); ?>
						</option>
						<?php if ( ! empty( $options ) ) : ?>
							<?php foreach ( $options as $key => $option ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"
									<?php echo ! empty( $value ) ? ( selected( $value, $key, false ) ) : ( '' ); ?>
								>
									<?php echo esc_html( $option ); ?>
								</option>
							<?php endforeach; ?>
						<?php endif; ?>
					</select>
					<p class="description">
						<?php echo esc_html( $args['description'] ); ?>
					</p>
					<?php
					break;
			}
		}
	}

	new AskaiWP_Admin_Core();
}
