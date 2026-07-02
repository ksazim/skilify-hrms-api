<?php

use Illuminate\Support\Str;

if (!function_exists('generateSlug')) {
    function generateSlug($model, $title, $id = null)
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;

        $count = 1;

        // Check if slug exists in the given model
        while ($model::where('slug', $slug)
            ->when($id, fn($q) => $q->where('id', '!=', $id))
            ->exists()
        ) {
            $slug = $originalSlug . '-' . $count++;
        }

        return $slug;
    }
}
