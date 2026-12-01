<?php

if (!defined('ABSPATH')) {
    exit;
}

final class SI_Starter_Reference_Data
{
public static function search_engine_agents()
{
    return [

        'googlebot',
        'googleother',
        'google-inspectiontool',
        'google-read-aloud',
        'adsbot-google',
        'mediapartners-google',

        'bingbot',
        'adidxbot',
        'bingpreview',

        'slurp',

        'duckduckbot',

        'applebot',

        'yandex',
        'yandexbot',

        'baiduspider',

        'bravebot',
    ];
}

public static function ai_system_agents()
{
    return [

        'gptbot',
        'chatgpt-user',
        'oai-searchbot',

        'claudebot',
        'claude-user',

        'perplexitybot',
        'perplexity-user',

        'google-extended',

        'amazonbot',

        'bytespider',
    ];
}

public static function analysis_crawler_agents()
{
    return [

        'ahrefsbot',

        'semrushbot',

        'mj12bot',

        'dotbot',

        'rogerbot',

        'screaming frog',

        'sitebulb',
    ];
}

public static function system_agents()
{
    return [

        'uptime_kuma' => [
            'label'       => 'Uptime Kuma',
            'user_agent'  => [
                'uptime-kuma',
            ],
            'uri'         => [],
        ],

        'wordfence' => [
            'label'       => 'Wordfence',
            'user_agent'  => [],
            'uri'         => [
                'wordfence_syncattackdata',
            ],
        ],
    ];
}

public static function request_types()
{
    return [

        'frontend'         => si_starter_text('Browser', 'Browser'),
        'search_engine'    => si_starter_text('Suchmaschine', 'Search engine'),
        'ai_system'        => si_starter_text('KI-System', 'AI system'),
        'analysis_crawler' => si_starter_text('SEO-Tool', 'SEO tool'),
        'automation'       => si_starter_text('Automation', 'Automation'),

        'api'              => si_starter_text('API', 'API'),
        'ajax'             => si_starter_text('AJAX / REST', 'AJAX / REST'),
        'system'           => si_starter_text('System', 'System'),

        'unknown'          => si_starter_text('Unbekannt', 'Unknown'),
    ];
}

public static function known_agents()
{
    return [

        

        'googlebot'             => 'Googlebot',
        'googleother'           => 'Google Other',
        'google-inspectiontool' => 'Google Inspection Tool',
        'google-read-aloud'     => 'Google Read Aloud',
        'adsbot-google'         => 'AdsBot Google',
        'mediapartners-google'  => 'Google AdSense',

        'bingbot'              => 'Bingbot',
        'adidxbot'             => 'Bing AdIdxBot',
        'bingpreview'          => 'Bing Preview',

        'slurp'                => 'Yahoo Slurp',

        'duckduckbot'          => 'DuckDuckBot',

		'applebot'			   => 'Applebot',

        'yandex'               => 'Yandex',
        'yandexbot'            => 'YandexBot',

        'baiduspider'          => 'BaiduSpider',

        'bravebot'             => 'BraveBot',

        

        'gptbot'               => 'GPTBot',
        'chatgpt-user'         => 'ChatGPT',
        'oai-searchbot'        => 'OpenAI SearchBot',

        'claudebot'            => 'ClaudeBot',
        'claude-user'          => 'Claude',

        'perplexitybot'        => 'PerplexityBot',
        'perplexity-user'      => 'Perplexity',

        'google-extended'      => 'Google Extended',

        'amazonbot'            => 'AmazonBot',

        'bytespider'           => 'ByteSpider',

        

        'ahrefsbot'            => 'Ahrefs',

        'semrushbot'           => 'Semrush',

        'mj12bot'              => 'Majestic',

        'dotbot'               => 'DotBot',

        'rogerbot'             => 'RogerBot',

        'screaming frog'       => 'Screaming Frog',

        'sitebulb'             => 'Sitebulb',
    ];
}
}
