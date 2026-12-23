<?php

namespace App\Support;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;

class QrCode
{
    /**
     * Render the text as an inline SVG, without the XML declaration.
     */
    public function svg(string $text): string
    {
        $renderer = new ImageRenderer(new RendererStyle(120, 1), new SvgImageBackEnd);

        return trim(Str::after((new Writer($renderer))->writeString($text), '?>'));
    }
}
