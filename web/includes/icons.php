<?php
/**
 * Inline SVG icons (24×24). Line icons use stroke="currentColor", so their colour
 * comes from the CSS `color` of the element they sit in.
 *
 *   echo icon('car', 'package__icon');
 */

declare(strict_types=1);

function icon(string $name, string $class = ''): string
{
    $line = 'viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"';
    $solid = 'viewBox="0 0 24 24" fill="currentColor"';

    $sparkle = static fn (float $x, float $y, float $s = 1.1): string =>
        "<path transform=\"translate($x $y) scale($s)\" d=\"M0-2.2.55-.55 2.2 0 .55.55 0 2.2-.55.55-2.2 0-.55-.55z\" fill=\"currentColor\" stroke=\"none\"/>";

    $carBody = '<path d="M5.2 11.5 6.7 7.6A2 2 0 0 1 8.6 6.3h6.8a2 2 0 0 1 1.9 1.3l1.5 3.9"/>'
        . '<path d="M12 6.4v5"/>'
        . '<rect x="3" y="11.5" width="18" height="5.8" rx="2"/>'
        . '<path d="M5.2 17.3v1.4a1 1 0 0 0 1 1h1.4a1 1 0 0 0 1-1v-1.4M15.4 17.3v1.4a1 1 0 0 0 1 1h1.4a1 1 0 0 0 1-1v-1.4"/>'
        . '<circle cx="6.8" cy="14.4" r="1"/><circle cx="17.2" cy="14.4" r="1"/><path d="M10 15h4"/>';

    $calendarDots = '';
    foreach ([8, 12, 16] as $x) {
        foreach ([13, 16.8] as $y) {
            $calendarDots .= "<circle cx=\"$x\" cy=\"$y\" r=\".55\" fill=\"currentColor\"/>";
        }
    }

    [$attrs, $body] = match ($name) {
        'car' => [$line, $carBody],
        'sparkle-car' => [$line, '<g transform="translate(0 1.2)">' . $carBody . '</g>' . $sparkle(4, 4) . $sparkle(20, 3.6)],
        'diamond' => [$line, '<path d="M6.5 4h11L21 9.2 12 20.5 3 9.2z"/><path d="M3 9.2h18M9.6 4 8.2 9.2 12 20.5l3.8-11.3L14.4 4"/>'],
        'crown' => [$line, '<path d="m3.2 8.2 4.6 4.3L12 5.6l4.2 6.9 4.6-4.3-1.9 9.3H5.1z" fill="currentColor" fill-opacity=".14"/><path d="M5.1 20h13.8"/><circle cx="3.2" cy="8.2" r="1.1"/><circle cx="12" cy="4.4" r="1.1"/><circle cx="20.8" cy="8.2" r="1.1"/>'],
        'calendar' => [$line, '<rect x="3.5" y="5" width="17" height="15.5" rx="2.2"/><path d="M3.5 9.6h17M8 3v4M16 3v4"/>' . $calendarDots],
        'chevron-right' => [$line, '<path d="m9 5.5 6.5 6.5L9 18.5"/>'],
        'chevron-down' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="m6 9 6 6 6-6"/>'],
        'arrow-up-right' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="M7 17 17 7M8 7h9v9"/>'],
        'arrow-right' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="M5 12h14M13 6l6 6-6 6"/>'],
        'car-solid' => [$solid, '<path d="M4.3 10.2 6 6.6A2.2 2.2 0 0 1 8 5.3h8a2.2 2.2 0 0 1 2 1.3l1.7 3.6A2.6 2.6 0 0 1 22 12.8v3.5a1.4 1.4 0 0 1-1.4 1.4h-.9a2.8 2.8 0 0 1-5.4 0H9.7a2.8 2.8 0 0 1-5.4 0h-.9A1.4 1.4 0 0 1 2 16.3v-3.5a2.6 2.6 0 0 1 2.3-2.6zm2.4-.1h10.6l-1.2-2.6a.9.9 0 0 0-.8-.5H8.7a.9.9 0 0 0-.8.5z"/><circle cx="7" cy="17.7" r="1.3"/><circle cx="17" cy="17.7" r="1.3"/>'],
        'shield-check' => [$line, '<path d="M12 3 4.5 6v5.4c0 4.6 3.1 8.2 7.5 9.6 4.4-1.4 7.5-5 7.5-9.6V6z"/><path d="m8.8 12.2 2.3 2.3 4.2-4.6"/>'],
        // Car being washed: the car with three falling water drops above it
        'car-wash' => [$line, '<g transform="translate(2.4 4.6) scale(.8)">' . $carBody . '</g>'
            . '<path d="M7.4 1.8c0 0-1.5 1.9-1.5 2.9a1.5 1.5 0 0 0 3 0c0-1-1.5-2.9-1.5-2.9z"/><path d="M12 0.9c0 0-1.5 1.9-1.5 2.9a1.5 1.5 0 0 0 3 0c0-1-1.5-2.9-1.5-2.9z"/><path d="M16.6 1.8c0 0-1.5 1.9-1.5 2.9a1.5 1.5 0 0 0 3 0c0-1-1.5-2.9-1.5-2.9z"/>'],
        'route' => [$line, '<circle cx="6" cy="18" r="2.2"/><path d="M8.2 18h7.3a3 3 0 0 0 0-6h-7a3 3 0 0 1 0-6H15"/><path d="M18 9.4c-1.6 0-2.9-1.3-2.9-2.9S16.4 3.6 18 3.6s2.9 1.3 2.9 2.9-2.9 4.6-2.9 4.6"/><circle cx="18" cy="6.5" r=".8" fill="currentColor"/>'],
        'home' => [$line, '<path d="M4 10.5 12 4l8 6.5V19a1.5 1.5 0 0 1-1.5 1.5H15v-5.5h-6v5.5H5.5A1.5 1.5 0 0 1 4 19z"/>'],
        'clock' => [$line, '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>'],
        'whatsapp' => [$line, '<path d="M4.2 19.8 5.3 16A8.5 8.5 0 1 1 8.4 19z"/><path d="M9.3 8.4c-.4 0-.9.4-.9 1.2 0 1.6 1.7 3.6 3.4 4.6 1.2.7 2.4.9 2.9.4l.6-.7c.2-.3.1-.6-.2-.8l-1.2-.7c-.3-.1-.5 0-.7.2l-.3.4c-.7-.2-1.7-1.1-2-1.9l.4-.3c.2-.2.3-.4.2-.7l-.6-1.3c-.1-.3-.4-.4-.7-.4z" fill="currentColor" stroke="none"/>'],
        'sms' => [$line, '<rect x="3.5" y="5" width="17" height="12.5" rx="3"/><path d="m8 17.5-2.5 3v-3"/><path d="M7.5 10h9M7.5 13h5.5"/>'],
        'lock' => [$line, '<rect x="4.5" y="10.5" width="15" height="10" rx="2.5"/><path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7"/><path d="M12 14.6v2"/>'],
        'id-card' => [$line, '<rect x="3" y="5" width="18" height="14" rx="2.5"/><circle cx="9" cy="11" r="2.2"/><path d="M5.8 16c.5-1.5 1.7-2.3 3.2-2.3s2.7.8 3.2 2.3M14.5 10h3.5M14.5 13.5h3.5"/>'],
        'grid' => [$line, '<rect x="4" y="4" width="7" height="7" rx="1.8"/><rect x="13" y="4" width="7" height="7" rx="1.8"/><rect x="4" y="13" width="7" height="7" rx="1.8"/><rect x="13" y="13" width="7" height="7" rx="1.8"/>'],
        'search' => [$line, '<circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.2-4.2"/>'],
        'bell' => [$line, '<path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.5 2h-15z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>'],
        'logout' => [$line, '<path d="M14 4.5H6.5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2H14"/><path d="M10.5 12H20m-3.5-3.5L20 12l-3.5 3.5"/>'],
        'users' => [$line, '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.8 19.5a6.2 6.2 0 0 1 12.4 0"/><path d="M15.5 5.3a3.5 3.5 0 0 1 0 6.4M17.5 14.2a6.2 6.2 0 0 1 3.7 5.3"/>'],
        'user' => [$line, '<circle cx="12" cy="8.5" r="3.8"/><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/>'],
        'play' => [$line, '<path d="M8 5.8v12.4a.8.8 0 0 0 1.2.7l10-6.2a.8.8 0 0 0 0-1.4l-10-6.2A.8.8 0 0 0 8 5.8z" fill="currentColor"/>'],
        'pause' => [$line, '<rect x="7" y="5.5" width="3.6" height="13" rx="1" fill="currentColor"/><rect x="13.4" y="5.5" width="3.6" height="13" rx="1" fill="currentColor"/>'],
        'pencil' => [$line, '<path d="M14.5 5.5l4 4M4.5 19.5l1-4.5L15.8 4.7a1.6 1.6 0 0 1 2.3 0l1.2 1.2a1.6 1.6 0 0 1 0 2.3L9 18.5z"/>'],
        'credit-card' => [$line, '<rect x="3" y="5.5" width="18" height="13" rx="2.2"/><path d="M3 10h18M6.5 15h4"/>'],
        'cash' => [$line, '<rect x="2.5" y="6.5" width="19" height="11" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9.5v.01M18 14.5v.01" stroke-width="2.2"/>'],
        'phone-app' => [$line, '<rect x="6.5" y="2.8" width="11" height="18.4" rx="2.4"/><path d="M10.5 18h3"/><path d="M9.8 9.8l1.6 1.6 2.9-3"/>'],
        'plus' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="M12 5v14M5 12h14"/>'],
        'eye' => [$line, '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>'],
        'target' => [$line, '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1" fill="currentColor"/>'],
        'phone' => [$line, '<path d="M5 4h3.5l1.7 4.3-2.2 1.4a11 11 0 0 0 6.3 6.3l1.4-2.2L20 15.5V19a1.5 1.5 0 0 1-1.6 1.5A16.5 16.5 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4z"/>'],
        'mail' => [$line, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>'],
        'map-pin' => [$line, '<path d="M12 21s-7-6.1-7-11.4A7 7 0 0 1 19 9.6C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.6" r="2.4"/>'],
        'map-pin-home' => [$line, '<path d="M12 21s-7-6.1-7-11.4A7 7 0 0 1 19 9.6C19 14.9 12 21 12 21z"/><path d="M9 10.6 12 8l3 2.6V14H9z"/>'],
        'tag' => [$line, '<path d="M3.5 12.2V4.5a1 1 0 0 1 1-1h7.7l8.3 8.3a1.4 1.4 0 0 1 0 2l-6.7 6.7a1.4 1.4 0 0 1-2 0z"/><circle cx="8" cy="8" r="1.4"/>'],
        'steering-wheel' => [$line, '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="2.2"/><path d="M3.8 10.5c2.7.4 5.4.7 6.1 1.2M20.2 10.5c-2.7.4-5.4.7-6.1 1.2M12 14.2v6.3"/>'],
        'chat' => [$line, '<path d="M20 12.2c0 4-3.6 7.3-8 7.3-1.2 0-2.3-.2-3.3-.6L4 20l1.2-3.6A6.9 6.9 0 0 1 4 12.2C4 8.2 7.6 5 12 5s8 3.2 8 7.2z"/><path d="M8.5 12.3h.01M12 12.3h.01M15.5 12.3h.01" stroke-width="2.4"/>'],
        'star' => [$solid, '<path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.5 1.2 6.4L12 17.3l-5.7 3.1 1.2-6.4-4.7-4.5 6.4-.8z"/>'],
        'check' => [str_replace('stroke-width="1.6"', 'stroke-width="2.2"', $line), '<path d="m5 12.5 4.5 4.5L19 7.5"/>'],
        'menu' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="M4 7h16M4 12h16M4 17h16"/>'],
        'close' => [str_replace('stroke-width="1.6"', 'stroke-width="2"', $line), '<path d="M6 6l12 12M18 6 6 18"/>'],
        'x' => [$solid, '<path d="M17.6 3.5h3.1l-6.8 7.7 8 9.3h-6.2l-4.9-6-5.6 6H2.1l7.3-8.3L1.8 3.5h6.4l4.4 5.5zm-1.1 15.2h1.7L7.6 5.2H5.8z"/>'],
        'facebook' => [$solid, '<path d="M13.6 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.3a21 21 0 0 0-2.3-.1c-2.3 0-3.9 1.4-3.9 4v2.2H8v3h2.5V21z"/>'],
        'instagram' => ['viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"', '<rect x="4" y="4" width="16" height="16" rx="4.5"/><circle cx="12" cy="12" r="3.6"/><circle cx="16.9" cy="7.1" r=".6" fill="currentColor" stroke="none"/>'],
        default => throw new InvalidArgumentException("Unknown icon: $name"),
    };

    $classAttr = $class !== '' ? ' class="' . h($class) . '"' : '';
    return "<svg $attrs$classAttr aria-hidden=\"true\" focusable=\"false\">$body</svg>";
}
