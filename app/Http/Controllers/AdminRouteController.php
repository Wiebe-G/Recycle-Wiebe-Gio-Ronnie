<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

class AdminRouteController extends Controller
{
    //
    /**
     * @return Response
     */
    public function users()
    {
        return Inertia::render('admin/Users', [

        ]);
    }
}
