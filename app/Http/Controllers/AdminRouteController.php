<?php

namespace App\Http\Controllers;

use App\Models\User;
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
		$users = User::query()->get()->all();
        return Inertia::render('admin/Users', [
			'users' => $users
        ]);
    }
}
