<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ErrorPageController extends Controller
{
    public function __invoke(Request $request, int $status): Response
    {
        return Inertia::render('Error', [
            'status' => $status,
        ])->toResponse($request)->setStatusCode($status);
    }
}
