<?php

namespace App\Support;

class BinaryFooter
{
    private const ROWS = [
        '11110 00000 00001 00010 01110 00010',
        '10001 00000 00001 00110 10001 00110',
        '10001 01110 01111 01010 10011 01010',
        '11110 10001 10001 10010 10101 10010',
        '10100 11111 10001 10010 11001 10010',
        '10010 10000 10001 11111 10001 11111',
        '10001 01111 01111 00010 01110 00010',
    ];

    /** Compile the fixed artwork once, positioning only the first digit after each gap. */
    public static function compile(): string
    {
        $html = '';
        for ($row = 0; $row < count(self::ROWS) * 3; $row++) {
            $mask = self::ROWS[intdiv($row, 3)];
            $html .= '<div class="footer-binary-matrix-row">';
            $next = 0;
            for ($column = 0; $column < strlen($mask) * 5; $column++) {
                if ($mask[intdiv($column, 5)] !== '1') {
                    continue;
                }
                $noise = (($row * 374761393) ^ ($column * 668265263)) & 0x7FFFFFFF;
                $noise = (($noise ^ ($noise >> 13)) * 1274126177) & 0x7FFFFFFF;
                $position = $next === $column ? '' : ' style="grid-column:'.($column + 1).'"';
                $tone = $column < 49 ? ' class="is-start"' : '';
                $html .= '<i'.$position.$tone.'>'.($noise % 100 < 35 ? '0' : '1').'</i>';
                $next = $column + 1;
            }
            $html .= '</div>';
        }

        return $html;
    }
}
