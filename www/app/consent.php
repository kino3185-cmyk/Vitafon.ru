<?php
/**
 * Видео чужих площадок (VK Видео, YouTube, Vimeo и другие) до согласия на cookie:
 * вместо плеера кнопка, потому что плеер сразу ставит свои cookie и счетчики.
 * По нажатию или после "Принять" в плашке cookie кнопку заменяет на плеер imm-consent.js.
 * Видео Rutube с обложкой сюда не попадает, его уже обработал fix_iframes().
 */
function consent_frames($html)
{
    $html = preg_replace_callback('#<iframe\b[^>]*>\s*</iframe>#i', function ($m) {
        $attr = function ($name) use ($m) {
            return preg_match('#\s' . $name . '="([^"]*)"#i', $m[0], $v) ? $v[1] : '';
        };
        $src = $attr('src');
        if (!preg_match('#^(?:https?:)?//(?:www\.|player\.)?([^/"]+)/#i', $src, $host)) {
            return $m[0];
        }
        $style = trim(preg_replace('#border\s*:\s*0;?#i', '', $attr('style')));
        if (stripos($style, 'aspect-ratio') === false) {
            $width = (int) $attr('width');
            $style = 'width:100%; max-width:' . ($width ?: 640) . 'px; aspect-ratio:16/9;';
        }
        $title = $attr('title') ?: 'Видео';
        return '<span class="imm-video" style="' . $style . '">'
            . '<button class="imm-video__play" type="button" data-imm-frame="' . $src . '" data-allow="' . $attr('allow') . '" data-title="' . $title . '">'
            . '<span aria-hidden="true" class="imm-video__icon"><svg viewBox="0 0 64 64" width="64" height="64"><circle cx="32" cy="32" r="32"/><path d="M26 20.5v23l18-11.5z"/></svg></span>'
            . '<span class="imm-video__note">Смотреть видео с сайта ' . $host[1] . '</span>'
            . '</button></span>';
    }, $html);
    // в рамке .imm-video-embed размер задает она: обложка и кнопка занимают ее целиком
    return preg_replace('#(<div class="imm-video-embed"[^>]*>\s*)<span class="imm-video" style="[^"]*">#i', '$1<span class="imm-video imm-video--fill">', $html);
}
