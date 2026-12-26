=== AskaiWP ===
Contributors:      bhargavbhandari90, biliplugins
Donate link:       https://www.paypal.me/BnB90/20
Tags:              ai, chat, gemini, askai, chatbot
Requires at least: 7.0
Tested up to:      7.2
Stable tag:        1.0.0
License:           GPL-2.0-or-later
Requires PHP:      7.4
License URI:       https://www.gnu.org/licenses/gpl-2.0.html

Summarize, explain, and chat — directly on your WordPress site.

== Description ==

AskaiWP adds an AI-powered chat assistant to the bottom-right corner of your WordPress site. It works with the AI providers in Settings > Connectors, such as Claude, Gemini and GPT. Visitors can use it to:

- Get a short summary of the current page.
- Ask questions about the content.
- Get explanations, highlights, and follow-up answers.

Perfect for blogs, tutorials, and knowledge bases — AskaiWP brings AI to the front of your content.

https://www.youtube.com/watch?v=t7OKGhaTC_Q

== Features ==

* Floating AI chat icon.
* Slide-out chat panel with full-screen height.
* AI-powered page summarization.
* Works with any text AI provider in Settings > Connectors.
* Keeps API keys on your server.
* Limits how many questions visitors can ask, to control costs.
* Abilities for AI agents and other plugins: ask about a post, and summarize a post.
* Automatically reads page content.
* Responsive and mobile-friendly UI.
* Escape key and outside click support to close chat.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/askaiwp` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Set up an AI provider in Settings > Connectors.
4. You're all set! Click the floating icon on any single post to start chatting.

== Screenshots ==

1. Chat Bubble.
2. Opened AI chat window with summary interaction.
3. Chatbot Setting.

== External Services ==

This plugin sends data to an AI provider to answer questions about your content.

When a visitor uses the chat, or a user or AI agent runs one of the plugin's abilities, your site sends:
- The question.
- The title and content of the post, read from your site's database.

The data goes from your server to the AI provider that you set up in Settings > Connectors, for example Anthropic, Google or OpenAI. You can choose which one in Settings > AskaiWP.

The data is sent over HTTPS. Visitors' IP addresses are not sent. To limit how often a visitor can ask, a hash of the IP address is stored on your site for one minute.

Without an AI provider, no data is sent and the chat is hidden.

Terms and privacy policies:
- Anthropic: https://www.anthropic.com/legal/commercial-terms and https://www.anthropic.com/legal/privacy
- Google: https://ai.google.dev/gemini-api/terms and https://policies.google.com/privacy
- OpenAI: https://openai.com/policies/services-agreement/ and https://openai.com/policies/privacy-policy/

If you use another provider, read its own terms and privacy policy.

== GitHub Repo ==
[https://github.com/BhargavBhandari90/askaiwp](https://github.com/BhargavBhandari90/askaiwp)

== Changelog ==

= 1.0.0 =
* Initial Release.
