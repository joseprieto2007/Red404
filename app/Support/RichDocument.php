<?php

namespace App\Support;

use App\Models\Answer;
use App\Models\MediaUpload;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;

class RichDocument
{
    public const LANGUAGES = [
        'plaintext' => 'Texto plano', 'php' => 'PHP', 'javascript' => 'JavaScript',
        'typescript' => 'TypeScript', 'python' => 'Python', 'java' => 'Java', 'csharp' => 'C#',
        'cpp' => 'C++', 'css' => 'CSS', 'xml' => 'HTML/XML', 'sql' => 'SQL',
        'bash' => 'Shell', 'json' => 'JSON', 'yaml' => 'YAML', 'rust' => 'Rust', 'go' => 'Go',
    ];

    private const BLOCKS = ['paragraph', 'heading', 'blockquote', 'bulletList', 'orderedList', 'codeBlock', 'horizontalRule', 'image', 'table'];

    /** Tamaños admitidos para las imágenes del editor (preajustes heredados). */
    private const IMAGE_SIZES = [null, 'small', 'medium', 'large', 'full'];

    /** Ajustes de texto admitidos: al lado, detrás, delante, o en bloque (arriba y abajo). */
    private const IMAGE_FLOATS = [null, 'left', 'right'];

    /** Porcentaje mínimo y máximo del ancho disponible para una imagen. */
    private const IMAGE_SCALE_MIN = 1;

    private const IMAGE_SCALE_MAX = 100;

    /** Lado máximo original de una imagen subida, en píxeles. */
    private const IMAGE_MAX_DIMENSION = 8000;

    private const TAGS = [
        'paragraph' => 'p', 'blockquote' => 'blockquote', 'bulletList' => 'ul', 'orderedList' => 'ol',
        'listItem' => 'li', 'bold' => 'strong', 'italic' => 'em', 'strike' => 's', 'underline' => 'u',
        'highlight' => 'mark', 'code' => 'code',
    ];

    /** @return array{document: array<string, mixed>, text: string, media: list<string>} */
    public function parse(string $json, bool $publishing = true): array
    {
        try {
            $document = json_decode($json, true, 40, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->invalid();
        }

        $parts = [];
        $media = [];
        $budget = 12000;
        $this->validateNode($document, ['doc'], $parts, $media, $budget);
        while (count($document['content']) > 1) {
            $last = end($document['content']);
            if ($last['type'] !== 'paragraph' || array_filter($last['content'] ?? [], fn (array $child): bool => preg_match('/[^\p{Z}\p{Cf}\s]/u', $child['text'] ?? '') === 1)) {
                break;
            }
            array_pop($document['content']);
        }
        $text = trim(implode('', $parts));
        $meaningful = trim(preg_replace('/[\p{Cf}\p{Cc}\p{Z}]+/u', ' ', $text) ?? '');

        if (($publishing && Str::length($meaningful) < 30) || Str::length($text) > 50000) {
            $this->invalid('El contenido debe tener entre 30 y 50 000 caracteres de texto o código.');
        }

        if (count($media) > 10) {
            $this->invalid('Puedes incluir hasta 10 imágenes por publicación o respuesta.');
        }

        return ['document' => $document, 'text' => $text, 'media' => array_values(array_unique($media))];
    }

    /**
     * @param  list<string>  $allowed
     * @param  list<string>  $parts
     * @param  list<string>  $media
     */
    private function validateNode(mixed $node, array $allowed, array &$parts, array &$media, int &$budget): void
    {
        if (--$budget < 0 || ! is_array($node) || ! in_array($node['type'] ?? null, $allowed, true)
            || array_diff(array_keys($node), ['type', 'attrs', 'marks', 'text', 'content']) !== []) {
            $this->invalid();
        }

        $type = $node['type'];
        $attrs = $node['attrs'] ?? [];
        $content = $node['content'] ?? [];
        $marks = $node['marks'] ?? [];

        if (! is_array($attrs) || ! is_array($content) || ! array_is_list($content) || ! is_array($marks) || ! array_is_list($marks)
            || (array_key_exists('text', $node) && $type !== 'text')
            || ($marks !== [] && ! in_array($type, ['text', 'hardBreak'], true))) {
            $this->invalid();
        }

        match ($type) {
            'paragraph', 'heading', 'blockquote' => $this->attrs(
                $attrs,
                $type === 'paragraph' ? ['textAlign'] : ($type === 'heading' ? ['level', 'textAlign'] : ['textAlign']),
                ($type !== 'heading' || in_array($attrs['level'] ?? null, [1, 2, 3, 4], true))
                    && in_array($attrs['textAlign'] ?? null, [null, 'left', 'center', 'right', 'justify'], true),
            ),
            'orderedList' => $this->attrs($attrs, ['start', 'type'], is_int($attrs['start'] ?? 1) && ($attrs['start'] ?? 1) >= 1
                && ($attrs['start'] ?? 1) <= 1000000 && in_array($attrs['type'] ?? null, [null, 'a', 'A', 'i', 'I', '1'], true)),
            'codeBlock' => $this->attrs($attrs, ['language'], is_string($attrs['language'] ?? 'plaintext')
                && isset(self::LANGUAGES[$attrs['language'] ?? 'plaintext'])),
            'image' => $this->validateImage($attrs, $media),
            'table' => $this->validateTable($attrs, $content),
            'tableRow' => $this->attrs($attrs, [], true),
            'tableCell', 'tableHeader' => $this->validateTableCell($attrs),

            default => $this->attrs($attrs, [], true),
        };

        if ($type === 'text') {
            if (! is_string($node['text'] ?? null) || $node['text'] === '' || ($allowed === ['text'] && $marks !== [])) {
                $this->invalid();
            }
            $parts[] = $node['text'];
        }

        $seen = [];
        foreach ($marks as $mark) {
            if (! is_array($mark) || ! is_string($mark['type'] ?? null)
                || array_diff(array_keys($mark), ['type', 'attrs']) !== [] || isset($seen[$mark['type']])) {
                $this->invalid();
            }

            $kind = $mark['type'];
            $seen[$kind] = true;
            $options = $mark['attrs'] ?? [];
            if (! is_array($options)) {
                $this->invalid();
            }

            match ($kind) {
                'link' => $this->attrs($options, ['href', 'target', 'rel', 'class', 'title'], self::safeLink($options['href'] ?? null)),
                'highlight' => $this->attrs($options, ['color'], ($options['color'] ?? null) === null),
                'bold', 'italic', 'strike', 'underline', 'code' => $this->attrs($options, [], true),
                default => $this->invalid(),
            };

            foreach (array_diff_key($options, ['href' => true]) as $value) {
                if ($value !== null && (! is_string($value) || Str::length($value) > 255)) {
                    $this->invalid();
                }
            }
        }

        $children = match ($type) {
            'doc', 'blockquote' => self::BLOCKS,
            'listItem' => ['paragraph', ...array_diff(self::BLOCKS, ['paragraph'])],
            'bulletList', 'orderedList' => ['listItem'],
            'paragraph', 'heading' => ['text', 'hardBreak'],
            'codeBlock' => ['text'],
            'table' => ['tableRow'],
            'tableRow' => ['tableCell', 'tableHeader'],
            'tableCell', 'tableHeader' => self::BLOCKS,

            default => [],
        };

        if (($children === [] && $content !== [])
            || (in_array($type, ['doc', 'blockquote', 'listItem', 'bulletList', 'orderedList', 'table', 'tableRow', 'tableCell', 'tableHeader'], true) && $content === [])
            || ($type === 'listItem' && ($content[0]['type'] ?? null) !== 'paragraph')) {
            $this->invalid();
        }
        foreach ($content as $child) {
            $this->validateNode($child, $children, $parts, $media, $budget);
        }

        if (! in_array($type, ['text', 'doc'], true)) {
            $parts[] = "\n";
        }
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  list<array<string, mixed>>  $content
     */
    private function validateTable(array $attrs, array $content): void
    {
        $this->attrs($attrs, ['variant'], in_array($attrs['variant'] ?? null, [null, 'badge-catalog'], true));
        $rowCount = count($content);
        if ($rowCount === 0 || $rowCount > 100) {
            $this->invalid();
        }

        /** @var array<int, array<int, true>> $occupied */
        $occupied = [];
        foreach ($content as $rowIndex => $row) {
            if (! is_array($row) || ($row['type'] ?? null) !== 'tableRow') {
                $this->invalid();
            }

            $cells = $row['content'] ?? null;
            if (! is_array($cells) || ! array_is_list($cells) || $cells === [] || count($cells) > 100) {
                $this->invalid();
            }

            $column = 0;
            foreach ($cells as $cell) {
                if (! is_array($cell) || ! in_array($cell['type'] ?? null, ['tableCell', 'tableHeader'], true)) {
                    $this->invalid();
                }

                $cellAttrs = $cell['attrs'] ?? [];
                if (! is_array($cellAttrs)) {
                    $this->invalid();
                }

                $colspan = $cellAttrs['colspan'] ?? 1;
                $rowspan = $cellAttrs['rowspan'] ?? 1;
                if (! is_int($colspan) || ! is_int($rowspan) || $colspan < 1 || $rowspan < 1
                    || $colspan > 100 || $rowspan > 100 || $rowIndex + $rowspan > $rowCount) {
                    $this->invalid();
                }

                while (isset($occupied[$rowIndex][$column])) {
                    $column++;
                }

                if ($column + $colspan > 100) {
                    $this->invalid();
                }

                for ($r = $rowIndex; $r < $rowIndex + $rowspan; $r++) {
                    for ($c = $column; $c < $column + $colspan; $c++) {
                        if (isset($occupied[$r][$c])) {
                            $this->invalid();
                        }
                        $occupied[$r][$c] = true;
                    }
                }

                $column += $colspan;
            }
        }

        $columnCount = count($occupied[0] ?? []);
        if ($columnCount === 0) {
            $this->invalid();
        }

        for ($rowIndex = 0; $rowIndex < $rowCount; $rowIndex++) {
            $rowColumns = $occupied[$rowIndex] ?? [];
            ksort($rowColumns);
            if (count($rowColumns) !== $columnCount || array_keys($rowColumns) !== range(0, $columnCount - 1)) {
                $this->invalid();
            }
        }
    }

    /** @param array<string, mixed> $attrs */
    private function validateTableCell(array $attrs): void
    {
        $colspan = $attrs['colspan'] ?? 1;
        $rowspan = $attrs['rowspan'] ?? 1;
        $this->attrs($attrs, ['colspan', 'rowspan', 'colwidth', 'align'],
            is_int($colspan) && $colspan >= 1 && $colspan <= 100
                && is_int($rowspan) && $rowspan >= 1 && $rowspan <= 100
                && in_array($attrs['colwidth'] ?? null, [null], true)
                && in_array($attrs['align'] ?? null, [null, 'left', 'center', 'right'], true));
    }

    /** @param array<string, mixed> $attrs */
    private function renderTableCell(string $tag, array $attrs, string $inner): string
    {
        $attributes = '';
        if (($attrs['colspan'] ?? 1) > 1) {
            $attributes .= ' colspan="'.(int) $attrs['colspan'].'"';
        }
        if (($attrs['rowspan'] ?? 1) > 1) {
            $attributes .= ' rowspan="'.(int) $attrs['rowspan'].'"';
        }
        if (in_array($attrs['align'] ?? null, ['left', 'center', 'right'], true)) {
            $attributes .= ' style="text-align: '.$attrs['align'].'"';
        }

        return '<'.$tag.$attributes.'>'.$inner.'</'.$tag.'>';
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  list<string>  $media
     */
    private function validateImage(array $attrs, array &$media): void
    {
        $src = $attrs['src'] ?? null;
        $alt = $attrs['alt'] ?? '';
        if (! is_string($src) || preg_match('~\A/media/([a-f0-9-]{36})\z~', $src, $match) !== 1 || ! Str::isUuid($match[1])) {
            $this->invalid();
        }
        $width = $attrs['width'] ?? null;
        $height = $attrs['height'] ?? null;
        $scale = $attrs['scale'] ?? null;
        $dimension = fn (mixed $value): bool => $value === null
            || (is_int($value) && $value >= 1 && $value <= self::IMAGE_MAX_DIMENSION);
        $this->attrs($attrs, ['src', 'alt', 'title', 'width', 'height', 'size', 'float', 'scale', 'pixelated'], is_string($alt) && Str::length($alt) <= 255
            && ($attrs['title'] ?? null) === null
            && $dimension($width) && $dimension($height)
            && in_array($attrs['size'] ?? null, self::IMAGE_SIZES, true)
            && in_array($attrs['float'] ?? null, self::IMAGE_FLOATS, true)
            && ($scale === null || (is_int($scale) && $scale >= self::IMAGE_SCALE_MIN && $scale <= self::IMAGE_SCALE_MAX))
            && (($attrs['pixelated'] ?? null) === null || is_bool($attrs['pixelated'])));
        $media[] = $match[1];
    }

    /**
     * @param  array<string, mixed>  $attrs
     * @param  list<string>  $allowed
     */
    private function attrs(array $attrs, array $allowed, bool $valid): void
    {
        if (! $valid || array_diff(array_keys($attrs), $allowed) !== []) {
            $this->invalid();
        }
    }

    public static function safeLink(mixed $url): bool
    {
        return is_string($url) && Str::length($url) <= 2048 && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    /** @param list<string> $ids */
    public function validateMedia(array $ids, User $user, Post|Answer|null $target = null, bool $attach = false): void
    {
        $ownerColumn = $target instanceof Answer ? 'answer_id' : 'post_id';
        $uploads = MediaUpload::whereKey($ids)->where(function (Builder $query) use ($user, $target, $ownerColumn): void {
            $query->where(fn (Builder $temporary) => $temporary->where('user_id', $user->id)->whereNull('post_id')->whereNull('answer_id'));
            if ($target) {
                $query->orWhere($ownerColumn, $target->id);
            }
        });

        if ($attach) {
            $uploads->lockForUpdate();
        }
        if (array_diff($ids, $uploads->pluck('id')->all()) !== []) {
            $this->invalid('Una imagen no está disponible. Quítala del contenido y vuelve a subirla.');
        }

        if ($attach && $target) {
            MediaUpload::where($ownerColumn, $target->id)->whereNotIn('id', $ids)->update([$ownerColumn => null]);
            MediaUpload::whereKey($ids)->update([$ownerColumn => $target->id]);
        }
    }

    /** @param array<string, mixed> $document */
    public function render(array $document, bool $staff = false): HtmlString
    {
        return new HtmlString($this->renderNode($document, $staff));
    }

    /** @param array<string, mixed> $node */
    private function renderNode(array $node, bool $staff): string
    {
        $type = $node['type'];
        $attrs = $node['attrs'] ?? [];
        $inner = implode('', array_map(fn (array $child): string => $this->renderNode($child, $staff), $node['content'] ?? []));

        return match ($type) {
            'doc' => $inner,
            'text' => $this->renderText($node['text'], $node['marks'] ?? []),
            'heading' => $this->renderBlock("<h{$attrs['level']}", $attrs, $inner, 'h'.$attrs['level']),
            'paragraph' => $this->renderParagraph($attrs, $inner),
            'blockquote' => $this->renderBlock('<blockquote', $attrs, $inner, 'blockquote'),
            'hardBreak' => '<br>',
            'horizontalRule' => '<hr>',
            'orderedList' => '<ol start="'.(int) ($attrs['start'] ?? 1).'" type="'.e($attrs['type'] ?? '1').'">'.$inner.'</ol>',
            'table' => '<div class="tableWrapper"><table'.(($attrs['variant'] ?? null) === 'badge-catalog' ? ' class="badge-catalog-table"' : '').'><tbody>'.$inner.'</tbody></table></div>',
            'tableRow' => '<tr>'.$inner.'</tr>',
            'tableHeader' => $this->renderTableCell('th', $attrs, $inner),
            'tableCell' => $this->renderTableCell('td', $attrs, $inner),

            'image' => $this->renderImage($attrs, $staff),
            'codeBlock' => $this->renderCode($inner, $attrs['language'] ?? 'plaintext'),
            default => isset(self::TAGS[$type]) ? '<'.self::TAGS[$type].'>'.$inner.'</'.self::TAGS[$type].'>' : '',
        };
    }

    /** @param array<string, mixed> $attrs */
    private function renderParagraph(array $attrs, string $inner): string
    {
        $classes = '';
        $style = isset($attrs['textAlign']) ? ' style="text-align: '.$attrs['textAlign'].'"' : '';

        return '<p'.$classes.$style.'>'.$inner.'</p>';
    }

    /** @param array<string, mixed> $attrs */
    private function renderImage(array $attrs, bool $staff): string
    {
        $classes = [];
        $size = $attrs['size'] ?? null;
        $float = $attrs['float'] ?? null;
        $scale = $attrs['scale'] ?? null;
        $width = $attrs['width'] ?? null;
        $height = $attrs['height'] ?? null;
        $pixelated = ($attrs['pixelated'] ?? null) === true;

        if ($scale === null && is_string($size) && in_array($size, self::IMAGE_SIZES, true)) {
            $classes[] = 'img-'.$size;
        }

        if (is_string($float) && in_array($float, self::IMAGE_FLOATS, true)) {
            $classes[] = 'img-'.$float;
        }

        if ($pixelated) {
            $classes[] = 'img-pixelated';
        }

        $style = '';
        if (is_int($scale) && $scale >= self::IMAGE_SCALE_MIN && $scale <= self::IMAGE_SCALE_MAX) {
            $natural = is_int($width) && $width >= 1 && $width <= self::IMAGE_MAX_DIMENSION;
            $max = ! $pixelated && $natural ? 'min(100%, '.$width.'px)' : '100%';
            $style = ' style="width: '.$scale.'%; max-width: '.$max.';"';
        }

        $class = $classes === [] ? '' : ' class="'.e(implode(' ', $classes)).'"';
        $dimensions = (is_int($width) && $width >= 1 && $width <= self::IMAGE_MAX_DIMENSION ? ' width="'.$width.'"' : '')
            .(is_int($height) && $height >= 1 && $height <= self::IMAGE_MAX_DIMENSION ? ' height="'.$height.'"' : '');

        return '<img loading="lazy"'.$class.$style.$dimensions.' src="'.e(($staff ? '/admin' : '').$attrs['src']).'" alt="'.e($attrs['alt'] ?? '').'">';
    }

    /** @param array<string, mixed> $attrs */
    private function renderBlock(string $openingTag, array $attrs, string $inner, string $tag): string
    {
        $style = isset($attrs['textAlign']) ? ' style="text-align: '.$attrs['textAlign'].'"' : '';

        return $openingTag.$style.'>'.$inner.'</'.$tag.'>';
    }

    /** @param list<array{type: string, attrs?: array{href?: string}}> $marks */
    private function renderText(string $text, array $marks): string
    {
        $text = e($text);
        foreach ($marks as $mark) {
            $type = $mark['type'];
            $href = $mark['attrs']['href'] ?? null;
            if ($type === 'link' && self::safeLink($href)) {
                $text = '<a href="'.e($href).'" rel="nofollow ugc">'.$text.'</a>';
            } elseif (isset(self::TAGS[$type])) {
                $tag = self::TAGS[$type];
                $text = "<{$tag}>{$text}</{$tag}>";
            }
        }

        return $text;
    }

    private function renderCode(string $code, string $language): string
    {
        $label = self::LANGUAGES[$language];

        return '<div class="code-block"><div class="code-tools"><span>'.e($label).'</span>'
            .'<button type="button" data-copy-code aria-label="Copiar código">Copiar</button></div>'
            .'<pre tabindex="0" aria-label="Código en '.e($label).'"><code class="language-'.e($language).'">'.$code.'</code></pre></div>';
    }

    private function invalid(string $message = 'El contenido tiene un formato no permitido.'): never
    {
        throw ValidationException::withMessages(['document' => $message]);
    }
}
