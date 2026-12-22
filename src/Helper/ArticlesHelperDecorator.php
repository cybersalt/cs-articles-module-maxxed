<?php
/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.csarticlesmodulemaxxed
 *
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\Csarticlesmodulemaxxed\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Log\Log;
use Joomla\Registry\Registry;

/**
 * Stands in for the articles helper of one of Joomla's three articles modules
 * (ArticlesHelper, ArticlesCategoryHelper, ArticlesLatestHelper).
 * getArticles() runs the real helper with the count raised by Skip, leaves out
 * the first articles, then applies the module's "Image source order". Anything
 * else is passed to the real helper. A wrapper (not a subclass), so nothing
 * breaks on Joomla versions without mod_articles.
 */
final class ArticlesHelperDecorator
{
    public const SKIP_KEY = 'cs_skip_articles';

    /**
     * @param   object  $inner         The module's own helper.
     * @param   int     $defaultCount  The count the module uses when none is saved.
     * @param   bool    $hasImages     The module shows article images (mod_articles).
     */
    public function __construct(
        private readonly object $inner,
        private readonly int $defaultCount = 0,
        private readonly bool $hasImages = false
    ) {
    }

    public function getArticles(...$args)
    {
        $params = $args[0] ?? null;

        if (!$params instanceof Registry) {
            return $this->inner->getArticles(...$args);
        }

        $items = $this->getArticlesAfterSkip($params, $args);

        if (!$this->hasImages) {
            return $items;
        }

        try {
            return ImageOrderHelper::apply($items, $params);
        } catch (\Throwable $e) {
            // Never break the module: show what core chose instead.
            Log::add(
                'csarticlesmodulemaxxed: image source order failed: ' . $e->getMessage(),
                Log::WARNING,
                'plg_system_csarticlesmodulemaxxed'
            );

            return $items;
        }
    }

    private function getArticlesAfterSkip(Registry $params, array $args): mixed
    {
        $skip = (int) $params->get(self::SKIP_KEY, 0);

        if ($skip <= 0) {
            return $this->inner->getArticles(...$args);
        }

        $count = (int) $params->get('count', $this->defaultCount);

        // A count of 0 means "all articles": leave it alone.
        if ($count > 0) {
            $params->set('count', $count + $skip);
        }

        try {
            $items = $this->inner->getArticles(...$args);
        } finally {
            if ($count > 0) {
                $params->set('count', $count);
            }
        }

        return \is_array($items) ? self::skip($items, $skip) : $items;
    }

    /**
     * Leaves out the first $n articles, in the order they are shown. Handles
     * grouped lists (group name => articles) too: the skip carries on across
     * groups, and a group left without articles is dropped with its heading.
     */
    public static function skip(array $items, int $n): array
    {
        $out = [];

        foreach ($items as $key => $item) {
            if (\is_array($item)) {
                $left = \array_slice($item, $n);
                $n    = max(0, $n - \count($item));

                if ($left !== []) {
                    $out[$key] = $left;
                }
            } elseif ($n > 0) {
                $n--;
            } else {
                $out[] = $item;
            }
        }

        return $out;
    }

    public function __call(string $name, array $arguments)
    {
        return $this->inner->{$name}(...$arguments);
    }

    public function __get(string $name)
    {
        return $this->inner->{$name};
    }
}
