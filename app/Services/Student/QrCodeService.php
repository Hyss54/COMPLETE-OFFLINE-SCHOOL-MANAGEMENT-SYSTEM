<?php

namespace App\Services\Student;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeService
{
    public function svg(string $payload, int $size = 130): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);

        return $writer->writeString($payload);
    }

    public function svgDataUri(string $payload, int $size = 130): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($this->svg($payload, $size));
    }
}
