<div class="card">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem;">
        <div>
            <h2 class="card-title" style="font-size: 1.5rem;">📚 Knowledge Base (FAQs)</h2>
            <p style="font-size: 0.85rem; color: var(--text-muted);">Self-service answers to common questions.</p>
        </div>
        
        <!-- Search Form -->
        <form action="{{ request()->url() }}" method="GET" style="display: flex; gap: 0.5rem; margin: 0; max-width: 350px; width: 100%;">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search questions or answers..." class="form-control" style="font-size: 0.85rem; height: 38px;">
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 0 1rem; height: 38px;">🔍 Search</button>
            @if(!empty($search))
                <a href="{{ request()->url() }}" class="btn btn-secondary btn-sm" style="padding: 0.5rem 1rem; height: 38px; display: inline-flex; align-items: center;">Clear</a>
            @endif
        </form>
    </div>

    @if($faqs->isEmpty())
        <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
            @if(!empty($search))
                🔍 No FAQs found matching "<strong>{{ $search }}</strong>". Try different keywords.
            @else
                No FAQs published yet.
            @endif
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
