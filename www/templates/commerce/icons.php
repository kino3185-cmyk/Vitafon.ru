<?php
/** Значки оформления заказа: простая геометрия, цвет от текста. */
function co_icon($name, $size = 20)
{
    $paths = array(
        'back' => '<path d="M19 12H5m5-5-5 5 5 5"/>',
        'next' => '<path d="M5 12h14m-5-5 5 5-5 5"/>',
        'close' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'truck' => '<path d="M3 6.5h10.5v9H3zM13.5 9.5h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/>',
        'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.2 2.7 2.7L16.2 9.3"/>',
        'alert' => '<path d="M12 3.8 21.2 19.5H2.8z"/><path d="M12 10v4.2M12 16.9v.1"/>',
        'phone' => '<path d="M6.6 3.5h2.8l1.4 4-2 1.3a11 11 0 0 0 6.4 6.4l1.3-2 4 1.4v2.8a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.6 5.7a2 2 0 0 1 2-2.2z"/>',
        'lock' => '<rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8.5 10.5V7.8a3.5 3.5 0 0 1 7 0v2.7"/>',
        'pin' => '<path d="M12 21s-6.5-6.2-6.5-11a6.5 6.5 0 0 1 13 0c0 4.8-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5V12l3 2"/>',
        'bag' => '<path d="M5.5 8h13l-1 12.5h-11z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
    );
    return '<svg aria-hidden="true" focusable="false" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}
