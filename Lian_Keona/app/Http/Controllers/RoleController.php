<?php

namespace App\Http\Controllers;

use App\Services\SampleData;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(SampleData $sample): View
    {
        return view('roles.index', ['roles' => $sample->roles()]);
    }
}
