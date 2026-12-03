<?php

/**
 * Minimal pure-PHP APNG encoder combining multiple RGBA PNG frames into an animated APNG.
 */
class ApngEncoder
{
    private const PNG_SIG = "\x89PNG\r\n\x1a\n";

    /**
     * @param string[] $pngFrames Raw PNG binary strings (all same dimensions)
     * @param int      $delayMs   Frame delay in milliseconds
     */
    public static function encode(array $pngFrames, int $delayMs = 150): string
    {
        if (count($pngFrames) <= 1) {
            return $pngFrames[0] ?? '';
        }

        $firstChunks = self::parseChunks($pngFrames[0]);
        if (!isset($firstChunks['IHDR'][0]) || empty($firstChunks['IDAT'])) {
            return $pngFrames[0];
        }

        $ihdrData = $firstChunks['IHDR'][0];
        $ihdrUnpacked = unpack('Nwidth/Nheight', substr($ihdrData, 0, 8));
        $width = (int)$ihdrUnpacked['width'];
        $height = (int)$ihdrUnpacked['height'];

        $out = self::PNG_SIG;
        $out .= self::makeChunk('IHDR', $ihdrData);
        $out .= self::makeChunk('acTL', pack('NN', count($pngFrames), 0));

        $seq = 0;
        foreach ($pngFrames as $index => $framePng) {
            $chunks = ($index === 0) ? $firstChunks : self::parseChunks($framePng);
            if (empty($chunks['IDAT'])) {
                continue;
            }
            $idat = implode('', $chunks['IDAT']);

            // fcTL: seq, width, height, x_off, y_off, delay_num, delay_den, dispose_op(1=background), blend_op(0=source)
            $fctl = pack(
                'NNNNNnnCC',
                $seq++,
                $width,
                $height,
                0,
                0,
                $delayMs,
                1000,
                1,
                0
            );
            $out .= self::makeChunk('fcTL', $fctl);

            if ($index === 0) {
                $out .= self::makeChunk('IDAT', $idat);
            } else {
                $out .= self::makeChunk('fdAT', pack('N', $seq++) . $idat);
            }
        }

        $out .= self::makeChunk('IEND', '');
        return $out;
    }

    private static function parseChunks(string $png): array
    {
        $chunks = [];
        $len = strlen($png);
        if ($len < 8 || substr($png, 0, 8) !== self::PNG_SIG) {
            return $chunks;
        }
        $pos = 8;
        while ($pos + 12 <= $len) {
            $chunkLen = unpack('N', substr($png, $pos, 4))[1];
            $type = substr($png, $pos + 4, 4);
            $data = substr($png, $pos + 8, $chunkLen);
            $chunks[$type][] = $data;
            $pos += 12 + $chunkLen;
        }
        return $chunks;
    }

    private static function makeChunk(string $type, string $data): string
    {
        $len = pack('N', strlen($data));
        $crc = pack('N', crc32($type . $data));
        return $len . $type . $data . $crc;
    }
}
