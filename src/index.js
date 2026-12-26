/* global AskaiWP */

import { __ } from '@wordpress/i18n';
import { Button, Icon, TextareaControl } from '@wordpress/components';
import { useState, createRoot, useRef, useEffect } from '@wordpress/element';
import { closeSmall, send } from '@wordpress/icons';
import chatIcon from './ai-bubble.png';
import Loader from './components/loader';
import { parse } from 'marked';
import DOMPurify from 'dompurify';
import BubbleMessage from './components/bubble-message';

function AskaiWPChat() {
	const [ isOpen, setIsOpen ] = useState( false );
	const [ input, setInput ] = useState( '' );
	const [ messages, setMessages ] = useState( [] );
	const [ loading, setLoading ] = useState( false );
	const [ displayedText, setDisplayedText ] = useState( '' );
	const [ showBubbleMessage, setShowBubbleMessage ] = useState( true );
	const greeting = __( 'How can I help you today?', 'askaiwp' );
	const aiName = AskaiWP.aiName || __( 'AI', 'askaiwp' );
	const messagesEndRef = useRef( null );
	const chatboxRef = useRef( null );

	// Close chat on Esc.
	useEffect( () => {
		const handleEsc = ( e ) => {
			if ( e.key === 'Escape' ) {
				setIsOpen( false );
			}
		};

		window.addEventListener( 'keydown', handleEsc );

		return () => window.removeEventListener( 'keydown', handleEsc );
	}, [] );

	useEffect( () => {
		if ( isOpen ) {
			let index = 0;
			setDisplayedText( '' ); // reset
			const interval = setInterval( () => {
				setDisplayedText( greeting.slice( 0, index + 1 ) );
				index++;
				if ( index === greeting.length ) {
					clearInterval( interval );
				}
			}, 50 );
			return () => clearInterval( interval );
		}
	}, [ isOpen, greeting ] );

	const sendMessage = async ( e ) => {
		if ( 'Enter' === e.key ) {
			e.preventDefault();
			handleSend();
		}
	};

	const handleSend = async () => {
		const question = input.trim();

		if ( ! question || loading ) {
			return;
		}

		setMessages( ( prev ) => [
			...prev,
			{ sender: 'user', text: question },
		] );
		setInput( '' );
		setLoading( true );

		let text = __(
			'AI is not available at the moment. Please try again later!',
			'askaiwp'
		);

		try {
			// No cookies or nonce: the chat is the same for every visitor.
			const response = await window.fetch( AskaiWP.endpoint, {
				method: 'POST',
				credentials: 'omit',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( {
					post_id: Number( AskaiWP.postId ),
					question,
				} ),
			} );
			const data = await response.json();

			text = ( response.ok ? data.answer : data.message ) || text;
		} catch ( error ) {
			// Keep the default message.
		}

		setMessages( ( prev ) => [ ...prev, { sender: 'ai', text } ] );
		setLoading( false );
	};

	useEffect( () => {
		if ( messagesEndRef.current ) {
			messagesEndRef.current.scrollIntoView( { behavior: 'smooth' } );
		}
	}, [ messages, loading ] );

	// Handle outside click
	useEffect( () => {
		const handleClickOutside = ( e ) => {
			if (
				chatboxRef.current &&
				! chatboxRef.current.contains( e.target )
			) {
				setIsOpen( false );
			}
		};

		if ( isOpen ) {
			document.addEventListener( 'mousedown', handleClickOutside );
		} else {
			document.removeEventListener( 'mousedown', handleClickOutside );
		}

		return () =>
			document.removeEventListener( 'mousedown', handleClickOutside );
	}, [ isOpen ] );

	useEffect( () => {
		const timer = setTimeout( () => {
			setShowBubbleMessage( false );
		}, 5000 );

		return () => clearTimeout( timer );
	}, [] );

	return (
		<>
			<div
				ref={ chatboxRef }
				className={ `askaiwp-chat-box ${ isOpen ? 'open' : '' }` }
			>
				<div className="askaiwp-header">
					{ aiName }
					<Button
						onClick={ () => setIsOpen( false ) }
						variant="tertiary"
						icon={ closeSmall }
						className="askaiwp-close-btn"
					></Button>
				</div>
				<div className="askaiwp-body">
					{ messages.length === 0 && (
						<div className="askaiwp-greeting">
							{ displayedText }
						</div>
					) }
					<div className="askaiwp-messages">
						{ messages.map( ( msg, index ) => (
							<div
								key={ index }
								className={ `askaiwp-message askaiwp-message-${
									msg.sender === 'user' ? 'user' : 'ai'
								}` }
							>
								<div className="askaiwp-bubble">
									<strong>
										{ msg.sender === 'user'
											? 'You'
											: aiName }
										:{ ' ' }
									</strong>
									{ msg.sender === 'user' ? (
										<div className="askaiwp-text">
											{ msg.text }
										</div>
									) : (
										<div
											className="askaiwp-text"
											dangerouslySetInnerHTML={ {
												__html: DOMPurify.sanitize(
													parse( msg.text )
												),
											} }
										/>
									) }
								</div>
							</div>
						) ) }
						<div ref={ messagesEndRef }></div>
					</div>
					{ loading && <Loader /> }
					<div className="askaiwp-ask-que-wrapper">
						<TextareaControl
							__nextHasNoMarginBottom
							value={ input }
							onChange={ ( value ) => setInput( value ) }
							maxLength={ AskaiWP.maxQuestionLength }
							placeholder={ __(
								'Type your question here…',
								'askaiwp'
							) }
							help={ __( 'Press ENTER to Send', 'askaiwp' ) }
							className="askaiwp-input"
							onKeyDown={ sendMessage }
						/>
						<Button
							onClick={ handleSend }
							variant="tertiary"
							className="askaiwp-send-btn"
							label={ __( 'Send', 'askaiwp' ) }
							icon={ send }
						></Button>
					</div>
				</div>
			</div>

			{ ! isOpen && (
				<Button
					className="askaiwp-floating-icon"
					onClick={ () => setIsOpen( true ) }
				>
					{ showBubbleMessage && <BubbleMessage /> }
					<Icon
						icon={ ( { size } ) => (
							<img
								width={ size }
								height={ size }
								src={ chatIcon }
								alt={ __( 'AskaiWP', 'askaiwp' ) }
							/>
						) }
					/>
				</Button>
			) }
		</>
	);
}

window.addEventListener(
	'load',
	function () {
		const container = document.getElementById( 'askaiwp-root' );

		if ( container ) {
			createRoot( container ).render( <AskaiWPChat /> );
		}
	},
	false
);
