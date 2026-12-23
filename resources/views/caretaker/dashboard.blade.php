@extends('layouts.app')

@section('page-title', 'Dashboard')

@section('content')
    @php
        $hour = now('Africa/Nairobi')->hour;
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $figures = [
            [$pendingCount, 'Not started', 'New repair requests'],
            [$inProgressCount, 'In progress', 'Repairs under way'],
            [$pendingInspections, 'Inspections', 'Move-outs to inspect'],
            [$resolvedCount, 'Resolved', 'Repairs completed'],
        ];
    @endphp

    <div class="kp-page-header">
        <div>
            <h2 class="kp-page-title">{{ $greeting }}, {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</h2>
            <p class="kp-page-subtitle">{{ now('Africa/Nairobi')->format('l, j F') }}</p>
        </div>
        <div class="kp-page-actions">
            <a href="{{ route('caretaker.maintenance.index') }}" class="btn btn-primary btn-arrow">View my tasks <x-arrow /></a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach($figures as [$count, $label, $detail])
            <div class="col-6 col-xl-3">
                <div class="stat-card kp-kpi h-100">
                    <p class="kp-kpi-label">{{ $label }}</p>
                    <div class="kp-kpi-value" data-count="{{ $count }}">{{ number_format($count) }}</div>
                    <span class="kp-row-meta">{{ $detail }}</span>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="kp-panel h-100">
                <h2 class="kp-card-title mb-3">Do these next</h2>
                @forelse($openTasks as $task)
                    <a href="{{ route('caretaker.maintenance.show', $task) }}" class="kp-panel-item {{ $task->priority === 'high' ? 'is-on' : '' }}">
                        <b class="kp-panel-count"><i class="bi bi-tools" aria-hidden="true"></i></b>
                        <span>
                            <strong>{{ $task->title ?: $task->categoryLabel() }}</strong>
                            {{ $task->property->name ?? '—' }}@if($task->unit), Unit {{ $task->unit->unit_number }}@endif
                            &middot; {{ ucfirst($task->priority) }} priority
                        </span>
                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @empty
                    <p class="mb-0">No open repairs. New requests will show here.</p>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="kp-card h-100">
                <div class="kp-card-header">
                    <h2 class="kp-card-title">Move-out inspections</h2>
                    <a href="{{ route('caretaker.inspections.index') }}" class="btn btn-sm btn-outline-secondary">View all</a>
                </div>
                @forelse($upcomingInspections as $inspection)
                    <div class="kp-row">
                        <div class="kp-row-main">
                            <div class="kp-row-title">
                                {{ $inspection->moveOutRequest->property->name ?? '—' }}@if($inspection->moveOutRequest->unit), Unit {{ $inspection->moveOutRequest->unit->unit_number }}@endif
                            </div>
                            <div class="kp-row-meta">
                                {{ $inspection->moveOutRequest->tenant->full_name ?? '—' }} &middot;
                                {{ $inspection->scheduled_at?->format('d M Y H:i') ?? 'Not scheduled' }}
                            </div>
                            <span class="kp-badge mt-1 {{ $inspection->statusBadgeClass() }}">{{ $inspection->statusLabel() }}</span>
                        </div>
                        <a href="{{ route('caretaker.inspections.show', $inspection) }}" class="btn btn-sm btn-primary">Open</a>
                    </div>
                @empty
                    <div class="kp-empty-inline">No move-out inspections are assigned to you.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
