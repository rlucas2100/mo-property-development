<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Photo extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sizes' => 'array'];
    }

    public function photoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function url(int $width): string
    {
        $sizes = $this->sizes ?: [$width];
        $best = collect($sizes)->sort()->first(fn ($size) => $size >= $width) ?? max($sizes);

        return route('media.photo', ['file' => $this->file.'-'.$best.'.'.$this->format]);
    }

    /** Everything an <img> needs: src, srcset, size, placeholder colour, alt. */
    public function toImage(string $sizesAttr = '100vw', int $default = 960): array
    {
        return [
            'id' => $this->id,
            'src' => $this->url($default),
            'srcset' => collect($this->sizes)->sort()->map(fn ($w) => route('media.photo', ['file' => $this->file.'-'.$w.'.'.$this->format]).' '.$w.'w')->implode(', '),
            'sizes' => $sizesAttr,
            'width' => $this->width,
            'height' => $this->height,
            'colour' => $this->colour,
            'alt' => (string) $this->alt,
            'caption' => $this->caption,
        ];
    }
}
