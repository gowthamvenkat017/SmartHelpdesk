<?php

namespace App\Http\Controllers;

use App\Models\SlaPolicy;
use Illuminate\Http\Request;

class SlaController extends Controller
{
    /**
     * Show tenant SLA policies.
     */
    public function index()
    {
        $slas = SlaPolicy::orderByRaw("CASE 
            WHEN priority = 'critical' THEN 1 
            WHEN priority = 'high' THEN 2 
            WHEN priority = 'medium' THEN 3 
            WHEN priority = 'low' THEN 4 
            END ASC")->get();
            
        return view('admin.slas', compact('slas'));
    }

    /**
     * Update response times for SLA policies.
     */
    public function update(Request $request)
    {
        $rules = [
            'hours' => 'required|array',
            'hours.*' => 'required|integer|min:1|max:720',
        ];

        $request->validate($rules);

        foreach ($request->hours as $id => $hours) {
            $policy = SlaPolicy::findOrFail($id);
            $policy->response_time_hours = $hours;
            $policy->save();
        }

        return back()->with('success', 'SLA policies updated successfully!');
    }
}
