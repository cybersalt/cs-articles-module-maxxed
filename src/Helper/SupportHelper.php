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

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

/**
 * Support details for the Support tab's message form: the settings, the
 * site details that go along with a message, and the links shown there.
 * Used by SupportformField (what the admin sees) and by the plugin's
 * com_ajax handler (what gets sent), so both always match.
 */
final class SupportHelper
{
    public const DEFAULT_EMAIL = 'support@cybersalt.com';

    public const DOCS_URL = 'https://docs.cybersalt.com/extensions/articles-module-maxxed';

    public const CHANGELOG_URL = 'https://docs.cybersalt.com/extensions/articles-module-maxxed/changelog';

    public const ISSUES_URL = 'https://github.com/cybersalt/cs-articles-module-maxxed/issues';

    public const MESSAGE_TYPES = ['bug', 'feature', 'question', 'idea', 'other'];

    private const MODULES = ['mod_articles', 'mod_articles_category', 'mod_articles_latest'];

    /**
     * The plugin's saved settings (not what is typed in the form but not saved yet),
     * read from the database so they are right while the plugin is disabled too.
     */
    public static function getParams(): Registry
    {
        return new Registry(self::getExtensionColumn('params'));
    }

    /**
     * Whether the plugin can answer a message: Joomla only runs it when it is
     * enabled and in one of the user's access levels.
     */
    public static function canSend(): bool
    {
        return PluginHelper::isEnabled('system', 'csarticlesmodulemaxxed');
    }

    /**
     * The saved support email if it is a valid address, else ''.
     */
    public static function getSupportEmail(Registry $params): string
    {
        $email = trim((string) $params->get('support_email', self::DEFAULT_EMAIL));

        return MailHelper::isEmailAddress($email) ? $email : '';
    }

    /**
     * The saved support URL if it is an http(s) address, else ''.
     */
    public static function getSupportUrl(Registry $params): string
    {
        $url = trim((string) $params->get('support_url', ''));

        return preg_match('#^https?://#i', $url) ? $url : '';
    }

    /**
     * "Please contact Cybersalt support (email / url)." for error messages.
     */
    public static function getContactSentence(Registry $params): string
    {
        $label = trim((string) $params->get('support_label', 'Cybersalt support')) ?: 'Cybersalt support';
        $parts = array_filter([self::getSupportEmail($params), self::getSupportUrl($params)]);

        return $parts === []
            ? Text::sprintf('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_CONTACT', $label)
            : Text::sprintf('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_CONTACT_WITH', $label, implode(' / ', $parts));
    }

    /**
     * Site details sent with a message: label => value. Nothing secret.
     *
     * @return array<string, string>
     */
    public static function getDetails(Registry $params): array
    {
        $targets = self::getTargets($params);

        return [
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_SITE')    => rtrim(Uri::root(), '/'),
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_PLUGIN')  => self::getPluginVersion(),
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_JOOMLA')  => JVERSION,
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_PHP')     => PHP_VERSION,
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_TARGETS') => $targets === [] ? '-' : implode(', ', $targets),
            Text::_('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_MODULES') => self::countModulesUsingSkip(),
        ];
    }

    /**
     * Module types the plugin is turned on for (same reading as the plugin).
     *
     * @return string[]
     */
    public static function getTargets(Registry $params): array
    {
        $configured = $params->get('targets', implode(',', self::MODULES));
        $list       = \is_array($configured) || \is_object($configured)
            ? array_values((array) $configured)
            : array_map('trim', explode(',', (string) $configured));

        return array_values(array_intersect(self::MODULES, $list));
    }

    private static function getPluginVersion(): string
    {
        $cache = json_decode(self::getExtensionColumn('manifest_cache'), true);

        return \is_array($cache) && !empty($cache['version']) ? (string) $cache['version'] : '?';
    }

    private static function getExtensionColumn(string $column): string
    {
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select($db->quoteName($column))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('csarticlesmodulemaxxed'));

            return (string) $db->setQuery($query)->loadResult();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * "2 of 5": site modules of the three types with Skip above 0, of all
     * site modules of those types (trashed ones left out).
     */
    private static function countModulesUsingSkip(): string
    {
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->createQuery()
                ->select($db->quoteName('params'))
                ->from($db->quoteName('#__modules'))
                ->whereIn($db->quoteName('module'), self::MODULES, \Joomla\Database\ParameterType::STRING)
                ->where($db->quoteName('client_id') . ' = 0')
                ->where($db->quoteName('published') . ' >= 0');
            $rows  = $db->setQuery($query)->loadColumn() ?: [];
            $using = 0;

            foreach ($rows as $json) {
                $p = json_decode((string) $json, true);

                if (\is_array($p) && (int) ($p['cs_skip_articles'] ?? 0) > 0) {
                    $using++;
                }
            }

            return Text::sprintf('PLG_SYSTEM_CSARTICLESMODULEMAXXED_SUPPORT_DETAIL_MODULES_COUNT', $using, \count($rows));
        } catch (\Throwable $e) {
            return '?';
        }
    }
}
