<?php

declare(strict_types=1);

namespace App\Filament\Schemas;

use App\Services\Services\SignatureImage;
use Closure;
use Filament\Forms\Components\Field;

/**
 * A pad to sign on a phone or tablet with a finger or a pen. The state is a PNG as a data URL, empty until something is drawn; the
 * server never trusts it — it decodes, checks and re-encodes the image itself (HZM-40).
 */
final class SignaturePad extends Field
{
    #[\Override]
    protected string $view = 'filament.forms.components.signature-pad';

    protected string|Closure $penColor = '#171717';

    protected int|Closure $penWidth = 3;

    protected int|Closure $canvasWidth = 600;

    protected int|Closure $canvasHeight = 220;

    /**
     * The same limits the server enforces again when it decodes the image, so an oversized or foreign payload is rejected before it travels further (RP-022).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->rule('regex:/^'.preg_quote(SignatureImage::PREFIX, '/').'/');
        $this->rule('max:'.SignatureImage::maxDataUrlLength());
    }

    public function penColor(string|Closure $color): static
    {
        $this->penColor = $color;

        return $this;
    }

    public function penWidth(int|Closure $width): static
    {
        $this->penWidth = $width;

        return $this;
    }

    public function canvasSize(int|Closure $width, int|Closure $height): static
    {
        $this->canvasWidth = $width;
        $this->canvasHeight = $height;

        return $this;
    }

    public function getPenColor(): string
    {
        return (string) $this->evaluate($this->penColor);
    }

    public function getPenWidth(): int
    {
        return (int) $this->evaluate($this->penWidth);
    }

    public function getCanvasWidth(): int
    {
        return (int) $this->evaluate($this->canvasWidth);
    }

    public function getCanvasHeight(): int
    {
        return (int) $this->evaluate($this->canvasHeight);
    }
}
