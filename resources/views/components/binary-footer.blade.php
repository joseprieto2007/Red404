<footer class="site-footer">
    <div class="shell">
        <div class="footer-binary-stage">
            <div class="footer-binary-matrix" role="img" aria-label="Red404">
                @foreach([
                    '11110 00000 00001 00010 01110 00010',
                    '10001 00000 00001 00110 10001 00110',
                    '10001 01110 01111 01010 10011 01010',
                    '11110 10001 10001 10010 10101 10010',
                    '10100 11111 10001 10010 11001 10010',
                    '10010 10000 10001 11111 10001 11111',
                    '10001 01111 01111 00010 01110 00010',
                ] as $matrixRowIndex => $matrixRow)
                    @for($microRow = 0; $microRow < 3; $microRow++)
                        <div class="footer-binary-matrix-row">
                            @foreach(str_split($matrixRow) as $pixelColumn => $pixel)
                                @for($microColumn = 0; $microColumn < 5; $microColumn++)
                                    @php($binaryColumn = ($pixelColumn * 5) + $microColumn)
                                    @php($binaryRow = ($matrixRowIndex * 3) + $microRow)
                                    @php($binaryNoise = (($binaryRow * 374761393) ^ ($binaryColumn * 668265263)) & 0x7fffffff)
                                    @php($binaryNoise = (($binaryNoise ^ ($binaryNoise >> 13)) * 1274126177) & 0x7fffffff)
                                    <i @class([
                                        'is-on' => $pixel === '1',
                                        'is-start' => $pixel === '1' && $binaryColumn < 49,
                                        'is-end' => $pixel === '1' && $binaryColumn >= 196,
                                    ])>{{ $pixel === '1' ? ($binaryNoise % 100 < 35 ? '0' : '1') : '' }}</i>
                                @endfor
                            @endforeach
                        </div>
                    @endfor
                @endforeach
            </div>
        </div>
    </div>
</footer>
