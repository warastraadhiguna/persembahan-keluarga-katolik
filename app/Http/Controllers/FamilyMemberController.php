<?php

namespace App\Http\Controllers;

use App\Models\Family;

class FamilyMemberController extends Controller
{
    public function index(Family $family)
    {
        return view('keluarga-anggota', compact('family'));
    }
}
