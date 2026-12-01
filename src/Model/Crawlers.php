<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\AiVisibility\Model;

use Infrangible\AiVisibility\Model\Config\Source\CrawlerRule;

/**
 * The AI crawlers by group and their rules for robots.txt.
 */
class Crawlers
{
    /** Crawlers that collect content to train AI models. */
    public const GROUP_TRAINING = 'training';

    /** Crawlers of AI search engines and assistants that index pages to answer questions. */
    public const GROUP_SEARCH = 'search';

    /** Crawlers that read a page because a user asked an assistant about it. */
    public const GROUP_USER = 'user';

    /** The user agents of the crawlers by group. */
    public const USER_AGENTS = [
        self::GROUP_TRAINING => [
            'GPTBot',
            'ClaudeBot',
            'Google-Extended',
            'Applebot-Extended',
            'CCBot',
            'Bytespider',
            'meta-externalagent'
        ],
        self::GROUP_SEARCH   => ['OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot'],
        self::GROUP_USER     => ['ChatGPT-User', 'Claude-User', 'Perplexity-User']
    ];

    /**
     * @param Config $config
     */
    public function __construct(protected Config $config)
    {
    }

    /**
     * Returns the rules of the store for robots.txt: a block per group with a rule, then the further lines.
     *
     * @param int|string|null $storeId
     *
     * @return string an empty text if there are no rules
     */
    public function getRobotsRules(int|string|null $storeId = null): string
    {
        $blocks = [];

        foreach (self::USER_AGENTS as $group => $userAgents) {
            $rule = $this->config->getCrawlerRule($group, $storeId);

            if ($rule === CrawlerRule::NOT_SET) {
                continue;
            }

            $lines = array_map(static fn(string $userAgent): string => 'User-agent: ' . $userAgent, $userAgents);
            $lines[] = $rule === CrawlerRule::BLOCK ? 'Disallow: /' : 'Allow: /';

            $blocks[] = implode("\n", $lines);
        }

        $customRules = str_replace("\r\n", "\n", $this->config->getCustomCrawlerRules($storeId));

        if ($customRules !== '') {
            $blocks[] = $customRules;
        }

        return implode("\n\n", $blocks);
    }
}
