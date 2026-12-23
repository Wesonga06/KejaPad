@extends('layouts.app')

@section('page-title', 'Announcements')


@section('content')
    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Announcements</h1>
            <p class="kp-page-subtitle">Notices and updates from your landlord.</p>
        </div>
    </div>

    @if($announcements->isEmpty())
        <div class="stat-card text-center py-5">
            <i class="bi bi-megaphone"
               style="font-size:3rem; color:var(--kp-faint);"></i>
            <p class="mt-3 text-muted">No announcements at this time.</p>
        </div>
    @else
        <div class="d-flex flex-column gap-3">
            @foreach($announcements as $ann)
            <div class="stat-card">
                <div class="d-flex align-items-start gap-3">
                    <div style="width:44px; height:44px; border-radius:10px; flex-shrink:0;
                                display:flex; align-items:center; justify-content:center;
                                background:var(--kp-tint-accent);">
                        <i class="bi {{ $ann->categoryIcon() }}"
                           style="font-size:1.2rem; color:var(--kp-accent);"></i>
                    </div>
                    <div class="flex-fill">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h6 class="fw-bold mb-0">{{ $ann->title }}</h6>
                            <span class="badge bg-{{ $ann->categoryColor() }} rounded-pill"
                                  style="font-size:0.72rem;">
                                {{ ucfirst($ann->category) }}
                            </span>
                        </div>
                        @if($ann->property)
                            <small class="text-muted d-block mb-2">
                                <i class="bi bi-buildings me-1"></i>
                                {{ $ann->property->name }}
                            </small>
                        @endif
                        <p class="mb-2" style="font-size:0.9rem;">
                            {{ $ann->body }}
                        </p>
                        <small class="text-muted">
                            <i class="bi bi-clock me-1"></i>
                            {{ $ann->created_at->diffForHumans() }}
                            — {{ $ann->created_at->format('d M Y') }}
                        </small>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif

    @if($announcements->hasPages())
        <div class="mt-3">{{ $announcements->links() }}</div>
    @endif
@endsection
