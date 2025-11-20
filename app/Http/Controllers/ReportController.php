<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function dailySettlement(Request $request)
    {
        $date = $request->query('date');

        $data = DB::table('payments')
            ->selectRaw('status, SUM(amount) as total')
            ->whereDate('created_at', $date)
            ->groupBy('status')
            ->get();

        return response()->json($data);
    }
}
