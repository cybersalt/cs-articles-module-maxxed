<?php
/**
 * @package     Cybersalt.Plugin
 * @subpackage  System.csarticlesmodulemaxxed
 *
 * @copyright   Copyright (C) 2026 Cybersalt. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

namespace Cybersalt\Plugin\System\Csarticlesmodulemaxxed\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;

/**
 * "Apply to modules" picker: a multiple list drawn with Joomla's fancy-select
 * (pill) layout.
 *
 * Until 1.4.0 this setting was a checkbox list, which saves an array once the
 * settings are saved, but the install stores the manifest default as one
 * comma-separated string. Joomla's list field doesn't split such a string, so
 * a site that never saved the plugin settings would show no pills although
 * all three modules are on. This field splits it, so every stored form shows
 * the modules that are really on.
 */
final class TargetmodulesField extends ListField
{
    protected $type = 'Targetmodules';

    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        $result = parent::setup($element, $value, $group);

        if (\is_string($this->value)) {
            $this->value = array_values(array_filter(array_map('trim', explode(',', $this->value))));
        }

        return $result;
    }
}
