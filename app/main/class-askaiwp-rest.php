<?php
/**
 * REST endpoint for the visitor chat.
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
if ( ! class_exists( 'AskaiWP_REST' ) ) {

	/**
	 * Registers POST askaiwp/v1/chat.
	 */
	class AskaiWP_REST {

		/**
		 * Longest question, in characters.
		 */
		const MAX_QUESTION_LENGTH = 1000;

		/**
		 * Questions that all visitors together can ask per day, unless the setting says otherwise.
		 */
		const DEFAULT_DAILY_LIMIT = 500;

		/**
		 * Constructor for class.
		 */
		public function __construct() {
			add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		}

		/**
		 * Register the chat route.
		 *
		 * @return void
		 */
		public function register_routes() {
			register_rest_route(
				'askaiwp/v1',
				'/chat',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'chat' ),
					// Visitors have no account, and nonces expire on cached pages.
					// chat() only reads public posts and limits the number of requests.
					'permission_callback' => '__return_true',
					'args'                => array(
						'post_id'  => array(
							'type'     => 'integer',
							'required' => true,
							'minimum'  => 1,
						),
						'question' => array(
							'type'              => 'string',
							'required'          => true,
							'minLength'         => 1,
							'maxLength'         => self::MAX_QUESTION_LENGTH,
							'validate_callback' => 'rest_validate_request_arg',
							'sanitize_callback' => 'sanitize_textarea_field',
						),
					),
				)
			);
		}

		/**
		 * Answer a visitor's question.
		 *
		 * @param  WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 */
		public function chat( $request ) {

			$post = get_post( $request['post_id'] );

			if ( ! AskaiWP_AI::is_public_post( $post ) ) {
				return new WP_Error(
					'askaiwp_post_not_found',
					__( 'This content is not available.', 'askaiwp' ),
					array( 'status' => 404 )
				);
			}

			if ( '' === $request['question'] ) {
				return new WP_Error(
					'askaiwp_empty_question',
					__( 'Please type a question.', 'askaiwp' ),
					array( 'status' => 400 )
				);
			}

			$answer = self::ask_within_limits( $post, $request['question'] );

			return is_wp_error( $answer ) ? $answer : rest_ensure_response( array( 'answer' => $answer ) );
		}

		/**
		 * Answer a question if the limits allow it. Shared by the chat and the abilities.
		 *
		 * The caller must check that the user may read the post.
		 *
		 * @param  WP_Post $post     Post object.
		 * @param  string  $question The question.
		 * @return string|WP_Error   The answer as Markdown, or an error that is safe to show to visitors.
		 */
		public static function ask_within_limits( $post, $question ) {

			if ( ! AskaiWP_AI::is_available() ) {
				return self::unavailable();
			}

			if ( ! self::is_within_limits() ) {
				return self::too_many_requests();
			}

			$answer = AskaiWP_AI::ask( $post, $question );

			if ( is_wp_error( $answer ) ) {
				// Provider messages can describe the owner's account, so visitors don't see them.
				$data = $answer->get_error_data();
				return is_array( $data ) && isset( $data['status'] ) && 429 === $data['status']
					? self::too_many_requests()
					: self::unavailable();
			}

			return $answer;
		}

		/**
		 * Count this request, and check the visitor's and the site's limits.
		 *
		 * @return bool Whether the request may go ahead.
		 */
		private static function is_within_limits() {

			$address = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : ''; // phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__

			/**
			 * Filters the address that identifies a visitor for the rate limit.
			 *
			 * Use it if the site is behind a proxy that hides the visitor's address.
			 *
			 * @param string $address IP address.
			 */
			$address = apply_filters( 'askaiwp_visitor_address', $address );

			/**
			 * Filters how many questions one visitor can ask per minute.
			 *
			 * @param int $limit Number of questions.
			 */
			$per_minute = (int) apply_filters( 'askaiwp_visitor_limit', 10 );

			$saved   = AskaiWP_AI::get_setting( 'daily_limit' );
			$per_day = '' === $saved ? self::DEFAULT_DAILY_LIMIT : (int) $saved;

			// Only a hash of the address is stored, for one minute.
			$visitor_key = 'askaiwp_visitor_' . substr( wp_hash( $address . floor( time() / MINUTE_IN_SECONDS ) ), 0, 20 );

			return self::count( $visitor_key, $per_minute, MINUTE_IN_SECONDS )
				&& ( 0 === $per_day || self::count( 'askaiwp_day_' . gmdate( 'Ymd' ), $per_day, DAY_IN_SECONDS ) );
		}

		/**
		 * Add one to a counter, unless it has reached its limit.
		 *
		 * @param  string $key     Transient name.
		 * @param  int    $limit   Highest allowed count.
		 * @param  int    $seconds How long to keep the counter.
		 * @return bool            False if the limit was already reached.
		 */
		private static function count( $key, $limit, $seconds ) {

			$count = (int) get_transient( $key );

			if ( $count >= $limit ) {
				return false;
			}

			set_transient( $key, $count + 1, $seconds );

			return true;
		}

		/**
		 * Error for a visitor or site that reached a limit.
		 *
		 * @return WP_Error
		 */
		private static function too_many_requests() {
			return new WP_Error(
				'askaiwp_too_many_requests',
				__( 'Too many questions have been asked. Please try again later.', 'askaiwp' ),
				array( 'status' => 429 )
			);
		}

		/**
		 * Error for every other problem with the AI provider.
		 *
		 * @return WP_Error
		 */
		private static function unavailable() {
			return new WP_Error(
				'askaiwp_unavailable',
				__( 'AI is not available at the moment. Please try again later!', 'askaiwp' ),
				array( 'status' => 503 )
			);
		}
	}

	new AskaiWP_REST();
}
