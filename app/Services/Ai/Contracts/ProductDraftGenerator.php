<?php

namespace App\Services\Ai\Contracts;

use App\Services\Ai\ProductDraftResult;
use Illuminate\Http\UploadedFile;

interface ProductDraftGenerator
{
    /** @param array<int, string> $categoryNames */
    public function generate(?UploadedFile $image, ?string $context, array $categoryNames): ProductDraftResult;
}
