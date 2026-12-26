<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

class NotificationController extends Controller
{
    public function read(Request $request): Response
    {
        $request->user()->notifications()->where('status', '!=', 'read')->update(['status' => 'read']);

        return response()->noContent();
    }
}
