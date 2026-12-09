<?php

namespace App\Http\Controllers;

use App\Support\Wilayah;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    /** Daftar wilayah satu tingkat di bawah ?parent= (kosong = semua provinsi), dari file JSON project. */
    public function children(Request $request)
    {
        return response()
            ->json(Wilayah::children($request->query('parent')))
            ->header('Cache-Control', 'private, max-age=86400');
    }
}
