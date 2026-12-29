<?php

namespace App\Modules\Media\Models;

use App\Support\WebpImage;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $guarded = [];

    public function url(): string
    {
        return (string) WebpImage::url($this->path);
    }
}
