<?php

declare(strict_types=1);

namespace Point\View;

/**
 * The escaping context a view value should be rendered in.
 *
 * Templates in Point PHP-View receive {@see ViewValue} instances instead of raw
 * scalars. The context carried by a value tells {@see ViewValue::esc()} which
 * escaping strategy is safe for the place the value is written to.
 */
enum EscapeContext: string
{
    /** HTML text content, e.g. between <p> and </p>. */
    case Html = 'html';

    /** Quoted or unquoted HTML attribute values. */
    case Attribute = 'attr';

    /** Inline JavaScript literals; the value is emitted as JSON. */
    case JavaScript = 'js';

    /** CSS values inside a declaration block. */
    case Css = 'css';

    /** A single URL component (path segment or query value). */
    case Url = 'url';
}
