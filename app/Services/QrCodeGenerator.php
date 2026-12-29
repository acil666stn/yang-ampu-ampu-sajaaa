<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCodeGenerator
{
    public function svg(string $content, int $size = 320): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 2, null, null, Fill::uniformColor(
                new Rgb(255, 255, 255),
                new Rgb(44, 29, 23)
            )),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($content, 'UTF-8', ErrorCorrectionLevel::M());
    }
}
