<?php

namespace App\Http\Controllers;

use Inertia\Inertia;

class AdminRouteController extends Controller
{
    //
    public function users()
    {
        return Inertia::render('/admin/Users', [

        ]);
    }
}
