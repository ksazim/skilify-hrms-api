<?php

use Illuminate\Support\Facades\Storage;

if (!function_exists('uploadFile')) {
    function uploadFile($file, $path = 'uploads')
    {
        $extension = $file->getClientOriginalExtension();
        $filename = time() . rand(100, 999) . '.' . $extension;

        // Store file in the public disk
        $file->storeAs($path, $filename, 'public');

        // Return the path where file is stored
        return $path . '/' . $filename;
    }
}
