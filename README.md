# AskaiWP

[![Lint JS](https://github.com/BhargavBhandari90/askaiwp/actions/workflows/lint-js.yml/badge.svg)](https://github.com/BhargavBhandari90/askaiwp/actions/workflows/lint-js.yml)
[![WPCS](https://github.com/BhargavBhandari90/askaiwp/actions/workflows/wpcs.yml/badge.svg)](https://github.com/BhargavBhandari90/askaiwp/actions/workflows/wpcs.yml)

**Contributors:** [bhargavbhandari90](https://profiles.wordpress.org/bhargavbhandari90/)  
**Donate link:** [https://www.paypal.me/BnB90/20](https://www.paypal.me/BnB90/20)  
**Tags:** ai, chat, gemini, askai, chatbot  
**Requires at least:** 7.0  
**Tested up to:** 7.2  
**Stable tag:** 1.0.0  
**Requires PHP:** 7.4  
**License:** GPLv2 or later  
**License URI:** [https://www.gnu.org/licenses/gpl-2.0.html](https://www.gnu.org/licenses/gpl-2.0.html)

Add an AI-powered chat box to any single page on your WordPress site. AskaiWP analyzes the content of the current page and provides intelligent, context-aware answers directly to your visitors.

## Description

**AskaiWP** is an AI chat box designed to enhance user interaction on your WordPress pages.

* Uses the AI provider you set up in **Settings → Connectors**, such as Claude, Gemini or GPT
* Keeps API keys on your server and limits how many questions visitors can ask
* Adds the abilities `askaiwp/ask-post` and `askaiwp/summarize-post` for AI agents and other plugins
* Instantly answers visitor questions based on that page's information
* Keeps users engaged without them needing to scroll or search manually

Perfect for documentation pages, product detail pages, service descriptions, or any content where visitors might need quick, personalized answers.

## Installation

1. Upload the plugin folder to the `/wp-content/plugins/` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Set up an AI provider in **Settings → Connectors**.
4. The AI chat box will automatically appear on single posts. Configure settings under **Settings → AskaiWP**.

## External Services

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

## Demo
https://www.youtube.com/watch?v=t7OKGhaTC_Q

## Prerequisites

* [Node/NPM](https://nodejs.org/en/download/)
* [NVM](https://github.com/nvm-sh/nvm)

## Development Setup

1. Go to the plugin’s root directory.
2. Run `npm install`.
3. To watch for changes, run `npm start`.

## Development

To create a publish-ready build, run:

```
npm run build
```

To format code, run:

```
npm run format
```

## Found a Bug?

Please report issues here:
[https://github.com/BhargavBhandari90/askaiwp/issues](https://github.com/BhargavBhandari90/askaiwp/issues)


## Changelog

### 1.0.0

* Initial release.
