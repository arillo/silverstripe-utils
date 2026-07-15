<?php
namespace Arillo\Utils;

use SilverStripe\View\ArrayData;
use SilverStripe\View\SSViewer;

/**
 * Neutralises SilverStripe template syntax in author-/user-editable content
 * before it is rendered, closing the template-injection RCE class
 * (CVE-2026-54718) where a stored field is re-parsed as a template via
 * SSViewer::fromString().
 *
 * Strategy (deny-by-default): encode the `<%` / `%>` tag delimiters so the
 * template parser cannot open ANY block tag — this kills `<%t ... %>`, the
 * legacy `<% _t( ... ) %>`, and every other `<% ... %>` construct, including
 * vectors not yet enumerated. Plain `$Var` / `{$Var}` substitution is left
 * intact (it is inert — the parser XML-escapes it, it is never eval'd).
 *
 * @package Arillo
 * @subpackage Utils
 * @author <bumbus sf@arillo.net>
 */
class TemplateSanitiser
{
    /**
     * Strip the power out of template tag delimiters.
     *
     * @param string $template author-/user-editable content
     * @return string content safe to hand to the template engine
     */
    public static function sanitise(string $template): string
    {
        return str_replace(['<%', '%>'], ['&lt;%', '%&gt;'], $template);
    }

    /**
     * Drop-in-safe replacement for `SSViewer::fromString($template)->process($data)`:
     * sanitises the template string first, then renders it.
     *
     * `$template` is nullable to match SSViewer::fromString()'s untyped, null-
     * tolerant original (an unset DB field renders empty rather than throwing).
     *
     * @param string|null $template author-/user-editable content
     * @param mixed $data data object to render against (defaults to empty)
     * @return string rendered output
     */
    public static function fromString(?string $template, $data = null): string
    {
        $viewer = SSViewer::fromString(self::sanitise((string) $template));
        return (string) $viewer->process($data ?? new ArrayData([]));
    }
}
