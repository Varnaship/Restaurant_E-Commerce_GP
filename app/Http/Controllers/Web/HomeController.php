<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Render the main storefront landing page.
     */
    public function index(): View
    {
        return view('pages.home');
    }

    /**
     * Render the restaurant contacts page.
     */
    public function contacts(): View
    {
        return view('pages.contacts');
    }
}
