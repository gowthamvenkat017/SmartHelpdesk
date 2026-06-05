@extends('layouts.app')

@section('content')
<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 1.5rem; align-items: start;">
    <!-- Add FAQ Form -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📚 Add New FAQ</h3>
        </div>
        
        <form action="{{ route('admin.faqs.store') }}" method="POST">
            @csrf
            
            <div class="form-group">
                <label for="question" class="form-label">Question</label>
                <input type="text" name="question" id="question" class="form-control" placeholder="e.g. How to update profile?" required>
            </div>

            <div class="form-group">
                <label for="answer" class="form-label">Answer Details</label>
                <textarea name="answer" id="answer" class="form-control" placeholder="Provide clear instructions..." required></textarea>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">
                ➕ Add FAQ Entry
            </button>
        </form>
    </div>

    <!-- FAQ List -->
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">📖 Existing FAQs</h3>
        </div>

        @if($faqs->isEmpty())
            <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                No FAQs created yet. Add one on the left to help customers self-serve!
            </div>
        @else
            <div class="faq-list">
                @foreach($faqs as $faq)
                    <div class="faq-item">
                        <div class="faq-question">
                            <span>❓ {{ $faq->question }}</span>
                            <form action="{{ route('admin.faqs.delete', $faq->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this FAQ?')" style="margin: 0;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm" style="padding: 0.2rem 0.4rem; font-size: 0.7rem;">
                                    🗑️ Delete
                                </button>
                            </form>
                        </div>
                        <div class="faq-answer">
                            {{ $faq->answer }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
