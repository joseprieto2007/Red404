<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

class CommentText
{
    public function render(string $body): HtmlString
    {
        $chunks = preg_split('~(`[^`\r\n]+`|https?://[^\s<>`]+)~iu', $body, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';

        foreach ($chunks ?: [$body] as $chunk) {
            if (str_starts_with($chunk, '`') && str_ends_with($chunk, '`') && strlen($chunk) > 2) {
                $html .= '<code>'.e(substr($chunk, 1, -1)).'</code>';
            } elseif (RichDocument::safeLink($url = rtrim($chunk, '.,;!?)'))) {
                $html .= '<a rel="nofollow ugc" href="'.e($url).'">'.e($url).'</a>'.e(substr($chunk, strlen($url)));
            } else {
                $html .= e($chunk);
            }
        }

        return new HtmlString($html);
    }
}
