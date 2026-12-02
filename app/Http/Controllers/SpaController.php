<?php

namespace App\Http\Controllers;

/** MODUL VII — App-shell SPA. Seluruh data diambil lewat REST API /api/v1. */
class SpaController extends Controller
{
    public function __invoke()
    {
        return view('spa');
    }
}
