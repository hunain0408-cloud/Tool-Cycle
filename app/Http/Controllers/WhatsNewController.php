<?php

namespace App\Http\Controllers;

use App\Support\WhatsNew;
use Illuminate\Http\Request;

class WhatsNewController extends Controller
{
    public function dismiss(Request $request)
    {
        WhatsNew::dismiss($request);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }
}
