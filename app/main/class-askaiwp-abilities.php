<?php
/**
 * Abilities for AI agents and other plugins.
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
if ( ! class_exists( 'AskaiWP_Abilities' ) ) {

	/**
	 * Registers the plugin's abilities.
	 */
	class AskaiWP_Abilities {

		/**
		 * Constructor for class.
		 */
		public function __construct() {
			add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
			add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
		}

		/**
		 * Register the category of the abilities.
		 *
		 * @return void
		 */
		public function register_category() {
			wp_register_ability_category(
				'askaiwp',
				array(
					'label'       => __( 'AskaiWP', 'askaiwp' ),
					'description' => __( 'Ask questions about the content of this site.', 'askaiwp' ),
				)
			);
		}

		/**
		 * Register the abilities.
		 *
		 * @return void
		 */
		public function register_abilities() {

			$post_id = array(
				'type'        => 'integer',
				'description' => __( 'ID of the post.', 'askaiwp' ),
				'minimum'     => 1,
			);

			$this->register(
				'askaiwp/ask-post',
				__( 'Ask about a post', 'askaiwp' ),
				__( 'Answers a question from the content of one post, using the AI provider of this site.', 'askaiwp' ),
				array(
					'post_id'  => $post_id,
					'question' => array(
						'type'        => 'string',
						'description' => __( 'The question to answer.', 'askaiwp' ),
						'minLength'   => 1,
						'maxLength'   => AskaiWP_REST::MAX_QUESTION_LENGTH,
					),
				),
				'answer',
				array( $this, 'ask_post' )
			);

			$this->register(
				'askaiwp/summarize-post',
				__( 'Summarize a post', 'askaiwp' ),
				__( 'Writes a short summary of one post, using the AI provider of this site.', 'askaiwp' ),
				array( 'post_id' => $post_id ),
				'summary',
				array( $this, 'summarize_post' )
			);
		}

		/**
		 * Register one ability. All its inputs are required, and it returns one text.
		 *
		 * @param  string   $name        Ability name.
		 * @param  string   $label       Label.
		 * @param  string   $description Description.
		 * @param  array    $properties  JSON schema of each input.
		 * @param  string   $output      Name of the returned text.
		 * @param  callable $callback    Function that runs the ability.
		 * @return void
		 */
		private function register( $name, $label, $description, $properties, $output, $callback ) {
			wp_register_ability(
				$name,
				array(
					'label'               => $label,
					'description'         => $description,
					'category'            => 'askaiwp',
					'input_schema'        => array(
						'type'                 => 'object',
						'properties'           => $properties,
						'required'             => array_keys( $properties ),
						'additionalProperties' => false,
					),
					'output_schema'       => array(
						'type'       => 'object',
						'properties' => array( $output => array( 'type' => 'string' ) ),
						'required'   => array( $output ),
					),
					'execute_callback'    => $callback,
					'permission_callback' => array( $this, 'can_use' ),
					'meta'                => array(
						'public'       => true,
						'show_in_rest' => true, // WordPress 7.0 doesn't know `public`.
						// Not marked read-only: that would need GET requests, and each run costs money.
						'annotations'  => array( 'destructive' => false ),
					),
				)
			);
		}

		/**
		 * Whether the current user can use the abilities on a post.
		 *
		 * Anyone who can view the post can, including visitors who are not logged in.
		 *
		 * @param  array $input Ability input.
		 * @return bool
		 */
		public function can_use( $input ) {

			$post = isset( $input['post_id'] ) ? get_post( (int) $input['post_id'] ) : null;

			if ( ! $post || ! is_post_type_viewable( $post->post_type ) ) {
				return false;
			}

			if ( '' !== $post->post_password ) {
				return current_user_can( 'edit_post', $post->ID );
			}

			return is_post_publicly_viewable( $post ) || current_user_can( 'read_post', $post->ID );
		}

		/**
		 * Answer a question about a post.
		 *
		 * @param  array $input Ability input.
		 * @return array|WP_Error
		 */
		public function ask_post( $input ) {

			$answer = AskaiWP_REST::ask_within_limits( get_post( $input['post_id'] ), $input['question'] );

			return is_wp_error( $answer ) ? $answer : array( 'answer' => $answer );
		}

		/**
		 * Summarize a post.
		 *
		 * @param  array $input Ability input.
		 * @return array|WP_Error
		 */
		public function summarize_post( $input ) {

			$summary = AskaiWP_REST::ask_within_limits( get_post( $input['post_id'] ), 'Summarize this page in one short paragraph.' );

			return is_wp_error( $summary ) ? $summary : array( 'summary' => $summary );
		}
	}

	new AskaiWP_Abilities();
}
