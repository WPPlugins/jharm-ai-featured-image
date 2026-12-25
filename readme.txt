=== jharm AI Featured Image ===
Contributors: jharm
Tags: featured image, ai, image generation, ai image, block editor
Requires at least: 6.4
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate featured images for your posts using AI. Bring your own API key. Lightweight, focused, no bloat.

== Description ==

Tired of searching stock photo sites for every blog post? AI Featured Image Generator lets you create a fitting featured image with one click — directly from the post editor.

**Key features:**

* One-click generation from the Block Editor sidebar
* Bring Your Own API Key — supports OpenAI (GPT-Image-2.6 Sunburst) and Ideogram
* Use a custom prompt or generate one from the saved title and first paragraph block
* Generated images are stored in your Media Library and automatically set as Featured Image
* Regenerate variations with a single click
* Lightweight — no tracking, no telemetry, no admin notice spam

**Why "Bring Your Own Key"?**

Connect your own API key. Image generation is billed by the selected provider at its current rates.

**Supported providers:**

* OpenAI GPT Image (`gpt-image-2.6-sunburst`) — sign up at platform.openai.com
* Ideogram (ideogram.ai) — alternative provider

**What this plugin is NOT:**

* Not a 50-feature AI suite
* Not a stock photo replacement (you control the prompts)
* No telemetry or tracking. The plugin contacts your chosen provider when you request an image or test the connection.

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/jharm-ai-featured-image` directory, or install through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to Settings → jharm AI Featured Image, select your provider and enter your API key.
4. Open any post in the Block Editor — you'll find the "AI Featured Image" panel in the sidebar.

== Source Code ==

The readable JavaScript in `assets/js/sidebar.js` and `assets/js/admin/settings.js` runs directly with WordPress. No build step or npm installation is required.

== Frequently Asked Questions ==

= Where do I get an API key? =

The plugin supports two providers:

* **OpenAI (GPT-Image-2.6 Sunburst)** — Sign up at platform.openai.com and create an API key.
* **Ideogram:** Sign up at ideogram.ai and create an API key in your account settings.

= Is my data sent anywhere? =

When you click Generate or Regenerate, the plugin sends a prompt to the selected provider (OpenAI or Ideogram). A custom prompt replaces the automatic one, even if you collapse the field. If the field is empty after WordPress cleans the text, the plugin combines the saved post title and the first available top-level Paragraph block, strips HTML from the paragraph and limits the combined text to 200 characters. This also applies to unpublished drafts. Check the text for confidential information before generating an image.

The connection test uses your saved API key without sending post content or generating an image. See External Services below for details.

= How much does it cost? =

The plugin is free. Check the pricing of your selected provider before generating an image. Each generation or regeneration can incur a charge.

= What happens if generation fails? =

You'll see a clear error message in the editor with the reason (invalid key, content policy violation, rate limit, etc.). No image is created until generation succeeds.

= Can I edit the generated image? =

Yes. Once generated, the image lives in your Media Library like any other upload. You can crop, edit, or replace it as usual.

= Does it work with the Classic Editor? =

This plugin requires the WordPress Block Editor.

== Screenshots ==

1. Generate panel in the Block Editor sidebar
2. Settings page for API key and defaults
3. Generated image set as Featured Image
4. Generated image in Media Library

== Changelog ==

= 1.1.1 =
* Switch OpenAI image generation to GPT-Image-2.6 Sunburst and check access to the configured model.
* Restore the Block Editor panel on WordPress 6.4 and 6.5. Use native WordPress scripts without a build step.
* Bundle German editor translations and clarify data sharing, including drafts and custom prompts.
* Keep provider error details out of the editor.

= 1.1.0 =
* Fixed: Image generation failed with OpenAI due to removed `style` parameter in the DALL-E 3 API
* Removed: Style preset selector (Realistic, Illustration, Minimal) — no longer supported by providers
* Tested with WordPress 7.0

= 1.0.0 =
* Initial release
* OpenAI DALL-E 3 provider support
* Ideogram provider support
* Block Editor sidebar integration
* Custom prompt support
* Regenerate variations

== Upgrade Notice ==

= 1.1.1 =
Updates the retired OpenAI model, restores the panel on WordPress 6.4 and 6.5 and explains which content is sent to the provider.

= 1.0.0 =
Initial release.

== External Services ==

The plugin contacts the selected service only when you request an image or run Test Connection. Opening, saving or publishing a post does not trigger a request. Each request to the API uses your saved key for authentication.

For image generation, the prompt is either your custom text or the saved title and first available top-level Paragraph block as plain text (up to 200 characters combined). The limit applies only to the automatic prompt. Draft content can be included.

= OpenAI (GPT-Image-2.6 Sunburst) =

For image generation, the plugin sends the prompt, model (`gpt-image-2.6-sunburst`) and image size to OpenAI. OpenAI returns image data. Test Connection checks access to the configured model without sending a prompt or post content.

* Service URL: https://api.openai.com/
* Terms of Use: https://openai.com/policies/terms-of-use
* Privacy Policy: https://openai.com/policies/privacy-policy

= Ideogram =

For image generation, the plugin sends the prompt and image settings (model, aspect ratio, style and Magic Prompt option) to Ideogram. The plugin downloads the generated image from the URL returned by Ideogram. Test Connection sends an authenticated account request without a prompt or post content.

* Service URL: https://api.ideogram.ai/
* Terms of Use: https://ideogram.ai/about/terms-of-service
* Privacy Policy: https://ideogram.ai/about/privacy-policy

WordPress stores the generated image in your Media Library and saves the prompt, provider and generation date as attachment metadata. The plugin sends no data to the plugin author and collects no telemetry.
