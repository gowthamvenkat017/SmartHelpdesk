@extends('layouts.app')

@section('content')
<div class="card">
    <div class="card-header">
        <h2 class="card-title">📚 Knowledge Base Reference</h2>
    </div>

    @if($faqs->isEmpty())
        <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
            No FAQs have been published for this tenant.
        </div>
    @else
        <div class="faq-list">
            @foreach($faqs as $faq)
                <div class="faq-item">
                    <div class="faq-question">
                        <span>❓ {{ $faq->question }}</span>
                    </div>
                    <div class="faq-answer">
                        {{ $faq->answer }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
