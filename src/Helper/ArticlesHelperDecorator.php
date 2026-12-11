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
 * Stands in for mod_articles' ArticlesHelper. getArticles() runs the real
 * helper, then applies the module's "Image source order". Anything else is
 * passed to the real helper. A wrapper (not a subclass), so nothing breaks
 * on Joomla versions without mod_articles.
 */
final class ArticlesHelperDecorator
{
    public function __construct(private readonly object $inner)
    {
    }

    public function getArticles(...$args)
    {
        $items = $this->inner->getArticles(...$args);

        $params = $args[0] ?? null;

        if (!$params instanceof Registry) {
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

    public function __call(string $name, array $arguments)
    {
        return $this->inner->{$name}(...$arguments);
    }

    public function __get(string $name)
    {
        return $this->inner->{$name};
    }
}
