<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    /**
     * Admin view to manage FAQs.
     */
    public function index()
    {
        $faqs = Faq::orderBy('created_at', 'desc')->get();
        return view('admin.faqs', compact('faqs'));
    }

    /**
     * Agent view to reference FAQs.
     */
    public function agentIndex()
    {
        $faqs = Faq::orderBy('created_at', 'desc')->get();
        return view('agent.faqs', compact('faqs'));
    }

    /**
     * Store a new FAQ (Admin only).
     */
    public function store(Request $request)
    {
        $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
        ]);

        Faq::create([
            'question' => $request->question,
            'answer' => $request->answer,
        ]);

        return back()->with('success', 'FAQ added successfully!');
    }

    /**
     * Delete an FAQ (Admin only).
     */
    public function destroy($id)
    {
        $faq = Faq::findOrFail($id);
        $faq->delete();

        return back()->with('success', 'FAQ deleted successfully!');
    }

    /**
     * Customer Self-Service FAQ listing.
     */
    public function customerKb(Request $request)
    {
        $search = $request->query('search');

        $query = Faq::query();
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('question', 'like', "%{$search}%")
                  ->orWhere('answer', 'like', "%{$search}%");
            });
        }

        $faqs = $query->orderBy('created_at', 'desc')->get();

        return view('customer.kb', compact('faqs', 'search'));
    }
}
