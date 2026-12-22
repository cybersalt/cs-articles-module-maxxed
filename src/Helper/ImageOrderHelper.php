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

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;

/**
 * "Image source order" for the Articles module (mod_articles, Joomla 5.2+/6).
 *
 * The core module shows ONE image source per module: the Intro image or the
 * Full article image (setting "Image", param img_intro_full). With an image
 * source order set, each article gets the first image it actually has from
 * the chosen list, e.g. "first image in the article text, then the intro
 * image, then the full article image" (GitHub issue #1).
 *
 * The chosen image is written into the slot the module's own layout already
 * renders (image_intro or image_fulltext of the item's images JSON, plus
 * $item->imageSrc), so core layouts and template overrides that follow core
 * keep working unchanged.
 */
final class ImageOrderHelper
{
    public const PARAM_KEY = 'cs_image_order';

    /** Image sources an order can list. */
    public const SOURCES = ['intro', 'full', 'text'];

    /**
     * Parses a stored order ("text,intro,full") into a list of known sources.
     * Unknown words and repeats are dropped.
     *
     * @return string[]
     */
    public static function parseOrder(string $value): array
    {
        $out = [];

        foreach (explode(',', $value) as $source) {
            $source = strtolower(trim($source));

            if (\in_array($source, self::SOURCES, true) && !\in_array($source, $out, true)) {
                $out[] = $source;
            }
        }

        return $out;
    }

    /**
     * Applies the module's image source order to the list that
     * mod_articles' ArticlesHelper::getArticles() returned. Handles plain
     * lists and grouped lists (arrays of arrays); an article that appears in
     * more than one group (tag grouping) is processed once.
     *
     * @param   mixed     $items   The helper's return value.
     * @param   Registry  $params  The module's params.
     *
     * @return  mixed  The same list, with images chosen per article.
     */
    public static function apply(mixed $items, Registry $params): mixed
    {
        if (!\is_array($items) || $items === []) {
            return $items;
        }

        // Only when the module shows an image at all; "No" stays "No".
        $slot = (string) $params->get('img_intro_full', 'none');

        if ($slot !== 'intro' && $slot !== 'full') {
            return $items;
        }

        $order = self::parseOrder((string) $params->get(self::PARAM_KEY, ''));

        if ($order === []) {
            return $items;
        }

        $done = new \SplObjectStorage();

        self::walk($items, $slot, $order, $done, self::viewLevels($params));

        return $items;
    }

    /**
     * The view levels whose articles' full text may be searched for a picture.
     * With com_content's "Show Unauthorised Links" on, the module also lists
     * articles the visitor can't read; their full text must not be used.
     * mod_articles caches its list per module, not per visitor, so while the
     * module cache is on only levels a guest can see count.
     *
     * @return  int[]
     */
    private static function viewLevels(Registry $params): array
    {
        try {
            $app    = Factory::getApplication();
            $user   = $app->getIdentity();
            $levels = array_map('intval', Access::getAuthorisedViewLevels($user ? (int) $user->id : 0));

            if ((int) $params->get('owncache', 1) === 1 && (int) $app->get('caching', 0) > 0) {
                $levels = array_values(array_intersect($levels, array_map('intval', Access::getAuthorisedViewLevels(0))));
            }

            return $levels;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @param   string[]  $order
     * @param   int[]     $levels
     */
    private static function walk(array $items, string $slot, array $order, \SplObjectStorage $done, array $levels): void
    {
        foreach ($items as $item) {
            if (\is_array($item)) {
                self::walk($item, $slot, $order, $done, $levels);
                continue;
            }

            if (!\is_object($item) || $done->offsetExists($item)) {
                continue;
            }

            $done->offsetSet($item);

            // Like core: the article and its category both have to be viewable.
            $canView = \in_array((int) ($item->access ?? 0), $levels, true)
                && (!isset($item->category_access) || \in_array((int) $item->category_access, $levels, true));

            self::applyToItem($item, $slot, $order, $canView);
        }
    }

    /**
     * @param   string[]  $order
     * @param   bool      $canView  The visitor may read the whole article, so its full text may be used.
     */
    private static function applyToItem(object $item, string $slot, array $order, bool $canView): void
    {
        $text = (string) ($item->introtext ?? '');

        if ($canView) {
            $text .= "\n" . (string) ($item->fulltext ?? '');
        }

        $images = json_decode((string) ($item->images ?? ''));

        if (!$images instanceof \stdClass) {
            $images = new \stdClass();
        }

        $chosen = null;

        foreach ($order as $source) {
            $chosen = match ($source) {
                'intro' => self::fromField($images, 'image_intro'),
                'full'  => self::fromField($images, 'image_fulltext'),
                'text'  => self::firstImageInText($text),
                default => null,
            };

            if ($chosen !== null) {
                break;
            }
        }

        $key   = $slot === 'intro' ? 'image_intro' : 'image_fulltext';
        $float = $slot === 'intro' ? 'float_intro' : 'float_fulltext';

        if ($chosen === null) {
            // None of the listed sources exists: no image for this article,
            // even if the slot itself had one that isn't in the order.
            $images->{$key} = '';
            $item->imageSrc = '';
            $item->images   = json_encode($images);

            return;
        }

        $images->{$key}                = $chosen['src'];
        $images->{$key . '_alt'}       = $chosen['alt'];
        $images->{$key . '_alt_empty'} = $chosen['alt_empty'];
        $images->{$key . '_caption'}   = $chosen['caption'];

        // Core adds this class only when the slot's own image exists.
        $currentFloat = trim((string) ($images->{$float} ?? ''));

        if (!str_contains(' ' . $currentFloat . ' ', ' mod-articles-image ')) {
            $images->{$float} = trim($currentFloat . ' mod-articles-image');
        }

        $item->imageSrc = htmlspecialchars($chosen['src'], ENT_COMPAT, 'UTF-8');
        $item->images   = json_encode($images);
    }

    /**
     * The article's Intro or Full article image field, with its alt text,
     * "no description" flag and caption.
     *
     * @return  array{src: string, alt: string, alt_empty: string, caption: string}|null
     */
    private static function fromField(\stdClass $images, string $key): ?array
    {
        $src = trim((string) ($images->{$key} ?? ''));

        if ($src === '') {
            return null;
        }

        return [
            'src'       => $src,
            'alt'       => (string) ($images->{$key . '_alt'} ?? ''),
            'alt_empty' => (string) ($images->{$key . '_alt_empty'} ?? ''),
            'caption'   => (string) ($images->{$key . '_caption'} ?? ''),
        ];
    }

    /**
     * The first usable <img> in the article text (intro text, then full
     * text). Skips data: and script URLs, and pictures the page itself may not
     * show: in HTML comments, scripts, styles and templates, or between a
     * content plugin's opening and closing tags ({accesslevel ...} ...
     * {/accesslevel}), which can limit who sees them. Keeps the alt text; an alt=""
     * image stays decorative. Width and height attributes are passed on the
     * way Joomla's media field stores them, so the layout can add them.
     *
     * @return  array{src: string, alt: string, alt_empty: string, caption: string}|null
     */
    public static function firstImageInText(string $html): ?array
    {
        if (stripos($html, '<img') === false) {
            return null;
        }

        $html = preg_replace(
            ['/<!--.*?(?:-->|$)/s', '/<(script|style|template)\b.*?(?:<\/\1\s*>|$)/is', '/\{([a-z][\w-]*)\b[^{}]*\}.*?\{\/\1\s*\}/is'],
            '',
            $html
        ) ?? '';

        if (!preg_match_all('/<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*+>/i', $html, $matches)) {
            return null;
        }

        foreach ($matches[0] as $tag) {
            $attrs = self::parseImgTag($tag);

            if ($attrs === null) {
                continue;
            }

            // DOMDocument has already decoded entities in attribute values.
            $src = trim($attrs['src'] ?? '');

            if ($src === '' || preg_match('#^\s*(data|javascript|vbscript):#i', $src)) {
                continue;
            }

            // Pixels only: "100%" is not a size to pass on.
            $pixels = static fn (string $value): int => preg_match('/^\s*(\d+)(?:px)?\s*$/i', $value, $m) ? (int) $m[1] : 0;
            $width  = $pixels($attrs['width'] ?? '');
            $height = $pixels($attrs['height'] ?? '');

            if ($width > 0 && $height > 0 && !str_contains($src, '#')) {
                $src .= '#joomlaImage://local-images/?width=' . $width . '&height=' . $height;
            }

            $hasAlt = \array_key_exists('alt', $attrs);
            $alt    = $hasAlt ? trim($attrs['alt']) : '';

            return [
                'src'       => $src,
                'alt'       => $alt,
                'alt_empty' => ($hasAlt && $alt === '') ? '1' : '',
                'caption'   => '',
            ];
        }

        return null;
    }

    /**
     * Reads the attributes of one <img> tag with DOMDocument (handles any
     * quoting style), lower-cased names.
     *
     * @return  array<string, string>|null
     */
    private static function parseImgTag(string $tag): ?array
    {
        $previous = libxml_use_internal_errors(true);
        $doc      = new \DOMDocument('1.0', 'UTF-8');
        $loaded   = $doc->loadHTML(
            '<?xml encoding="UTF-8"?><div>' . $tag . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            return null;
        }

        $img = $doc->getElementsByTagName('img')->item(0);

        if (!$img instanceof \DOMElement) {
            return null;
        }

        $attrs = [];

        foreach ($img->attributes as $attr) {
            $attrs[strtolower($attr->name)] = (string) $attr->value;
        }

        return $attrs;
    }
}
