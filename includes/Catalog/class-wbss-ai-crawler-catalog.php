<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Wbss_Ai_Crawler_Catalog {

	const VERSION = '2026.12.15';

	public static function get_groups() {
		return array(
			'openai'        => __( 'OpenAI', 'webfydev-botsentry-security' ),
			'anthropic'     => __( 'Anthropic', 'webfydev-botsentry-security' ),
			'google-ai'     => __( 'Google AI', 'webfydev-botsentry-security' ),
			'perplexity'    => __( 'Perplexity', 'webfydev-botsentry-security' ),
			'meta'          => __( 'Meta', 'webfydev-botsentry-security' ),
			'mistral'       => __( 'Mistral AI', 'webfydev-botsentry-security' ),
			'apple'         => __( 'Apple', 'webfydev-botsentry-security' ),
			'bytedance'     => __( 'ByteDance', 'webfydev-botsentry-security' ),
			'common-crawl'  => __( 'Common Crawl', 'webfydev-botsentry-security' ),
			'cohere'        => __( 'Cohere', 'webfydev-botsentry-security' ),
			'amazon'        => __( 'Amazon', 'webfydev-botsentry-security' ),
			'other-ai-data' => __( 'Other supported AI & data crawlers', 'webfydev-botsentry-security' ),
		);
	}

	public static function get_catalogue() {
		return array(
			array(
				'id'             => 'gptbot',
				'name'           => 'GPTBot',
				'group'          => 'openai',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'OpenAI crawler that collects public web pages to train its models.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'GPTBot is OpenAI’s training crawler. Site owners often want to decide separately whether OpenAI may collect training data from their pages.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'GPTBot' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'OpenAI published GPTBot User-Agent documentation.',
			),
			array(
				'id'             => 'oai-searchbot',
				'name'           => 'OAI-SearchBot',
				'group'          => 'openai',
				'purpose'        => __( 'AI search crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'OpenAI crawler used to build ChatGPT search results.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'OAI-SearchBot supports ChatGPT search. It is separate from GPTBot, so you can allow search visibility while still monitoring or blocking training collection.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'OAI-SearchBot' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'OpenAI published OAI-SearchBot documentation.',
			),
			array(
				'id'             => 'chatgpt-user',
				'name'           => 'ChatGPT-User',
				'group'          => 'openai',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Fetch made when a ChatGPT user asks for a specific page.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'ChatGPT-User fetches a page a user explicitly requested. Blocking it can stop ChatGPT from showing your page when someone shares or asks about it.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'ChatGPT-User' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'OpenAI published ChatGPT-User documentation.',
			),
			array(
				'id'             => 'oai-adsbot',
				'name'           => 'OAI-AdsBot',
				'group'          => 'openai',
				'purpose'        => __( 'Ad landing-page verification crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'OpenAI crawler that checks landing pages submitted for ChatGPT ads; its collected data is not used to train foundation models.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Control access for pages submitted to ChatGPT ads separately from search, user-requested fetches and model training.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'OAI-AdsBot' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-15',
				'source_notes'   => 'OpenAI documents OAI-AdsBot in its crawler overview: https://developers.openai.com/api/docs/bots.',
			),
			array(
				'id'             => 'claudebot',
				'name'           => 'ClaudeBot',
				'group'          => 'anthropic',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Anthropic crawler that collects public web pages for model training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'ClaudeBot is Anthropic’s main crawler. It is listed so you can choose whether Anthropic may collect your content for training.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'ClaudeBot' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Anthropic published ClaudeBot crawler documentation.',
			),
			array(
				'id'             => 'claude-searchbot',
				'name'           => 'Claude-SearchBot',
				'group'          => 'anthropic',
				'purpose'        => __( 'AI search crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Anthropic crawler used for Claude search features.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Claude-SearchBot powers search inside Claude. It is kept separate from ClaudeBot so search visibility and training collection can be controlled independently.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Claude-SearchBot' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Anthropic published Claude-SearchBot documentation.',
			),
			array(
				'id'             => 'claude-user',
				'name'           => 'Claude-User',
				'group'          => 'anthropic',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Fetch made when a Claude user asks for a specific page.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Claude-User fetches a page a user explicitly requested. Blocking it may prevent Claude from opening pages your visitors share.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Claude-User' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Anthropic published Claude-User documentation.',
			),
			array(
				'id'             => 'google-extended',
				'name'           => 'Google-Extended',
				'group'          => 'google-ai',
				'purpose'        => __( 'AI training control token', 'webfydev-botsentry-security' ),
				'description'    => __( 'Google token that controls whether Google AI products may use your content for training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Google-Extended controls Google AI training use only. It is not Googlebot: blocking it here never blocks Google Search.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Google-Extended' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Google published Google-Extended robots.txt token documentation; it normally appears in robots.txt, not as a Googlebot User-Agent.',
			),
			array(
				'id'             => 'google-agent',
				'name'           => 'Google-Agent',
				'group'          => 'google-ai',
				'purpose'        => __( 'User-triggered AI agent', 'webfydev-botsentry-security' ),
				'description'    => __( 'Google-hosted agent that navigates pages and takes actions when a user requests it.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'This agent handles user requests rather than automatic model-training collection, so its access can be allowed independently.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Google-Agent' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-15',
				'source_notes'   => 'Google documents Google-Agent as a user-triggered agent: https://developers.google.com/crawling/docs/crawlers-fetchers/google-user-triggered-fetchers.',
			),
			array(
				'id'             => 'google-gemini-notebook',
				'name'           => 'Google Gemini Notebook',
				'group'          => 'google-ai',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Google fetcher that retrieves URLs users provide as sources for Gemini Notebook projects.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Allow or restrict pages explicitly requested as sources by Gemini Notebook users.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Google-GeminiNotebook' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-15',
				'source_notes'   => 'Google documents Google-GeminiNotebook as a user-triggered fetcher: https://developers.google.com/crawling/docs/crawlers-fetchers/google-user-triggered-fetchers.',
			),
			array(
				'id'             => 'google-cloud-vertex-bot',
				'name'           => 'Google-CloudVertexBot',
				'group'          => 'google-ai',
				'purpose'        => __( 'AI agent data crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Google crawler used when site owners build Vertex AI agents grounded in website content.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'This crawler supports an AI feature explicitly configured by the site owner and can be controlled independently of Google Search.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Google-CloudVertexBot' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-15',
				'source_notes'   => 'Google documents Google-CloudVertexBot in its common crawler list: https://developers.google.com/crawling/docs/crawlers-fetchers/google-common-crawlers.',
			),
			array(
				'id'             => 'perplexitybot',
				'name'           => 'PerplexityBot',
				'group'          => 'perplexity',
				'purpose'        => __( 'AI search crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Perplexity crawler used to index pages and build answers.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'PerplexityBot builds Perplexity’s answer index. Site owners list it because Perplexity answers frequently cite publisher content.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'PerplexityBot' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Perplexity published PerplexityBot documentation.',
			),
			array(
				'id'             => 'perplexity-user',
				'name'           => 'Perplexity-User',
				'group'          => 'perplexity',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Fetch made when a Perplexity user asks for a specific page.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Perplexity-User fetches a page a user explicitly requested. Blocking it can stop Perplexity from opening pages visitors share.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Perplexity-User' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Perplexity published Perplexity-User documentation.',
			),
			array(
				'id'             => 'meta-externalagent',
				'name'           => 'Meta-ExternalAgent',
				'group'          => 'meta',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Meta crawler that collects public web pages for AI model training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Meta-ExternalAgent collects training data for Meta AI. It is listed so you can decide whether Meta may harvest your content.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Meta-ExternalAgent' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Meta published Meta-ExternalAgent documentation.',
			),
			array(
				'id'             => 'meta-externalfetcher',
				'name'           => 'Meta-ExternalFetcher',
				'group'          => 'meta',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Fetch made when Meta AI and related features open a page for a user.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Meta-ExternalFetcher opens pages on user request inside Meta AI. It is separate from the training crawler, so the two purposes can be controlled independently.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Meta-ExternalFetcher' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Meta published Meta-ExternalFetcher documentation.',
			),
			array(
				'id'             => 'mistral-ai-user',
				'name'           => 'MistralAI-User',
				'group'          => 'mistral',
				'purpose'        => __( 'User-triggered fetch', 'webfydev-botsentry-security' ),
				'description'    => __( 'Mistral fetches a page when a Vibe user requests it and may cite the page in its answer.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'MistralAI-User serves a user request rather than automatic crawling or training, so it can be controlled independently.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'MistralAI-User' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Mistral documents this crawler and its full User-Agent at https://docs.mistral.ai/robots.',
			),
			array(
				'id'             => 'mistral-ai-index',
				'name'           => 'MistralAI-Index',
				'group'          => 'mistral',
				'purpose'        => __( 'AI search crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Mistral automatically indexes public pages for search in Vibe; it is not used for model training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'MistralAI-Index supports Mistral search and is separate from both user-requested fetches and training collection.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'MistralAI-Index' ),
				'default_action' => 'allow',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Mistral documents this crawler and its full User-Agent at https://docs.mistral.ai/robots.',
			),
			array(
				'id'             => 'mistral-ai-training',
				'name'           => 'MistralAI-Training',
				'group'          => 'mistral',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Mistral collects web pages for datasets used to train its generative AI models.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'MistralAI-Training is separate from search and user-triggered fetching, so you can set a different policy for training.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'MistralAI-Training' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Mistral documents this crawler and its full User-Agent at https://docs.mistral.ai/robots.',
			),
			array(
				'id'             => 'applebot-extended',
				'name'           => 'Applebot-Extended',
				'group'          => 'apple',
				'purpose'        => __( 'AI training control token', 'webfydev-botsentry-security' ),
				'description'    => __( 'Apple token that controls whether Apple Intelligence features may use your content for training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Applebot-Extended controls Apple AI training use only. Standard Applebot (used for Siri and Spotlight suggestions) is a different crawler and is not affected here.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Applebot-Extended' ),
				'default_action' => 'block',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Apple published Applebot-Extended robots.txt token documentation.',
			),
			array(
				'id'             => 'bytespider',
				'name'           => 'Bytespider',
				'group'          => 'bytedance',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'ByteDance crawler widely observed collecting pages for AI training.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Bytespider is frequently reported by publishers even though ByteDance publishes little policy documentation, which makes an explicit control useful.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Bytespider' ),
				'default_action' => 'monitor',
				'verification'   => 'community',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Signature widely observed in server logs; ByteDance has no detailed public crawler policy page.',
			),
			array(
				'id'             => 'ccbot',
				'name'           => 'CCBot',
				'group'          => 'common-crawl',
				'purpose'        => __( 'Data collection crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Common Crawl crawler that builds the public web crawl dataset used to train many AI models.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'CCBot feeds a public dataset that many AI models are trained on, so controlling it is one way to limit downstream training use.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'CCBot' ),
				'default_action' => 'monitor',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Common Crawl publishes CCBot/User-Agent guidance.',
			),
			array(
				'id'             => 'cohere-ai',
				'name'           => 'cohere-ai',
				'group'          => 'cohere',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Cohere crawler observed collecting pages for enterprise AI models.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'cohere-ai is reported in publisher logs; Cohere publishes limited crawler documentation, so this entry is marked community-reported.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'cohere-ai' ),
				'default_action' => 'monitor',
				'verification'   => 'community',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Signature observed in public server-log reports; verify before relying on enforcement.',
			),
			array(
				'id'             => 'amazonbot',
				'name'           => 'Amazonbot',
				'group'          => 'amazon',
				'purpose'        => __( 'AI training crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Amazon crawler used to collect pages for Amazon AI products.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Amazonbot can collect content for Amazon’s AI features. It is listed separately from Alexa/content-discovery traffic so you can control training use.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Amazonbot' ),
				'default_action' => 'monitor',
				'verification'   => 'verified',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Amazon operates Amazonbot and publishes crawler guidance referencing its use.',
			),
			array(
				'id'             => 'youbot',
				'name'           => 'YouBot',
				'group'          => 'other-ai-data',
				'purpose'        => __( 'AI search crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'You.com crawler used for its AI search index.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'YouBot feeds You.com’s AI search experience and is widely observed sending a self-identifying User-Agent.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'YouBot' ),
				'default_action' => 'monitor',
				'verification'   => 'community',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Signature observed in server logs and crawler lists; re-verify against provider docs each review cycle.',
			),
			array(
				'id'             => 'duckassistbot',
				'name'           => 'DuckAssistBot',
				'group'          => 'other-ai-data',
				'purpose'        => __( 'User-triggered AI assistant fetcher', 'webfydev-botsentry-security' ),
				'description'    => __( 'DuckDuckGo fetcher used by DuckAssist to retrieve sources for user-requested AI answers.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Allow or restrict pages fetched for user-requested DuckAssist answers independently from automatic indexing.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'DuckAssistBot' ),
				'default_action' => 'allow',
				'verification'   => 'community',
				'reviewed'       => '2026-12-15',
				'source_notes'   => 'Cloudflare Verified Bots documentation lists DuckAssistBot as an AI Assistant example. Verify its current User-Agent against provider documentation before blocking.',
			),
			array(
				'id'             => 'diffbot',
				'name'           => 'Diffbot',
				'group'          => 'other-ai-data',
				'purpose'        => __( 'Data collection crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Diffbot crawler that extracts structured data from pages for AI and data products.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'Diffbot harvests structured content from the web. It is included so site owners can allow or refuse that extraction explicitly.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'Diffbot' ),
				'default_action' => 'monitor',
				'verification'   => 'community',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Diffbot identifies itself in its User-Agent; signature widely observed.',
			),
			array(
				'id'             => 'ai2bot',
				'name'           => 'AI2Bot',
				'group'          => 'other-ai-data',
				'purpose'        => __( 'Data collection crawler', 'webfydev-botsentry-security' ),
				'description'    => __( 'Allen Institute for AI crawler that collects pages for research datasets.', 'webfydev-botsentry-security' ),
				'why_listed'     => __( 'AI2Bot collects research training data. It is included so academic/research harvesting can be reviewed separately from commercial AI crawlers.', 'webfydev-botsentry-security' ),
				'signatures'     => array( 'AI2Bot' ),
				'default_action' => 'monitor',
				'verification'   => 'community',
				'reviewed'       => '2026-12-12',
				'source_notes'   => 'Signature reported by the Allen Institute and observed in server logs.',
			),
		);
	}

	public static function get_provider( $provider_id ) {
		foreach ( self::get_catalogue() as $entry ) {
			if ( $entry['id'] === $provider_id ) {
				return $entry;
			}
		}

		return null;
	}

	public static function has_provider( $provider_id ) {
		return null !== self::get_provider( $provider_id );
	}

	public static function get_provider_ids() {
		$ids = array();
		foreach ( self::get_catalogue() as $entry ) {
			$ids[] = $entry['id'];
		}

		return $ids;
	}

	public static function get_default_policies() {
		$defaults = array();
		foreach ( self::get_catalogue() as $entry ) {
			$defaults[ $entry['id'] ] = $entry['default_action'];
		}

		return $defaults;
	}

	public static function get_grouped_catalogue() {
		$grouped = array();
		foreach ( self::get_groups() as $group => $label ) {
			$grouped[ $group ] = array();
		}
		foreach ( self::get_catalogue() as $entry ) {
			$grouped[ $entry['group'] ][] = $entry;
		}

		return $grouped;
	}
}
