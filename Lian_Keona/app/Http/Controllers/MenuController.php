<?php

namespace App\Http\Controllers;

use App\Services\NavigationMenu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    public function __invoke(Request $request, NavigationMenu $menu): JsonResponse
    {
        return response()->json(['data' => $menu->for($request->user())]);
    }
}
