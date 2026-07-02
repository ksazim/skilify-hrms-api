<?php

namespace App\Http\Controllers\Api\Attendance;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AttendanceProcessController extends Controller
{
    public function run(Request $request)
    {
        \Artisan::call('attendance:process');

        return response()->json([
            'message' => 'Attendance processed'
        ]);
    }
}
