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

use Joomla\CMS\Helper\HelperFactory;

/**
 * Wraps the Articles module's helper factory (installed by the plugin on
 * onAfterExtensionBoot for mod_articles, site only) so the module's
 * ArticlesHelper comes back wrapped in ArticlesHelperDecorator. Every other
 * helper name passes straight through.
 *
 * Extends the concrete HelperFactory (not just HelperFactoryInterface):
 * HelperFactoryAwareTrait::setHelperFactory() type-hints the concrete class,
 * so a plain interface implementation makes the module dispatcher fatal.
 */
final class HelperFactoryDecorator extends HelperFactory
{
    private HelperFactory $inner;

    public function __construct(HelperFactory $inner)
    {
        parent::__construct('');

        $this->inner = $inner;

        // Same database as the wrapped factory, for any caller that asks.
        try {
            $this->setDatabase($inner->getDatabase());
        } catch (\Throwable $e) {
            // The wrapped factory had no database set; nothing to copy.
        }
    }

    public function getHelper(string $name, array $config = [])
    {
        $helper = $this->inner->getHelper($name, $config);

        if ($name === 'ArticlesHelper' && \is_object($helper) && method_exists($helper, 'getArticles')) {
            return new ArticlesHelperDecorator($helper);
        }

        return $helper;
    }
}
