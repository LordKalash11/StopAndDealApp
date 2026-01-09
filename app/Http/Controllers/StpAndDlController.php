<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\stp;

class StpAndDlController extends Controller
{
    public function index()
    {
        return view('index');
    }

    public function accueil(Request $request)
    {
        // Handle GET and POST requests for Accueil
        return view('accueil');
    }

    public function annonce(Request $request)
    {
        // Handle GET and POST requests for Annonce
        return view('annonce');
    }

    public function connexion(Request $request)
    {
        // Handle GET and POST requests for Connexion
        return view('connexion');
    }
}

