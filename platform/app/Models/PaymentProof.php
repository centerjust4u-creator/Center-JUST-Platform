<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** The receipt a student sent. The file is on the private "uploads" disk and only leaves it through LearningFileController. */
class PaymentProof extends Model
{
    use HasUuids;

    /** The file types we accept, by ending. Every browser can show them. */
    public const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];

    protected $guarded = [];

    public function type(): string
    {
        return Str::lower(pathinfo($this->path, PATHINFO_EXTENSION));
    }

    public function isPicture(): bool
    {
        return $this->type() !== 'pdf';
    }
}
