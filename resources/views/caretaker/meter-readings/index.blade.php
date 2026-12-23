@extends('layouts.app')

@section('page-title', 'Meter Readings')

@section('content')
    @php($periodLabel = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $period)->format('F Y'))

    <div class="kp-page-header">
        <div>
            <h1 class="kp-page-title">Meter readings</h1>
            <p class="kp-page-subtitle">Enter what each meter shows. The landlord's rate is applied for you.</p>
        </div>
    </div>

    @if(! $property)
        <div class="kp-card kp-empty">
            <i class="bi bi-droplet" aria-hidden="true"></i>
            <p class="mb-0">None of your properties bill by meter reading.</p>
        </div>
    @else
        @include('partials.utility-filter')

        @if($lines->isEmpty())
            <div class="kp-card kp-empty">
                <i class="bi bi-droplet" aria-hidden="true"></i>
                <p class="mb-0">No occupied unit had a meter to read in {{ $periodLabel }}.</p>
            </div>
        @else
            <form method="POST" id="billing" action="{{ route('caretaker.meter-readings.store', $property) }}">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">

                @foreach($lines->groupBy(fn ($line) => $line->utility->id) as $group)
                    <div class="kp-card mb-3">
                        <h2 class="kp-card-title mb-3">{{ $group->first()->utility->name }}</h2>
                        <div class="table-responsive">
                            <table class="table kp-stack align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Unit</th>
                                        <th>Previous</th>
                                        <th>New reading</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($group as $line)
                                        <tr>
                                            <td data-label="Unit"><div><span class="fw-semibold">{{ $line->unit->unit_number }}</span> <span class="text-muted d-block">{{ $line->tenant->full_name }}</span></div></td>
                                            @if($line->charge)
                                                <td data-label="Previous">{{ \App\Models\UtilityCharge::formatReading($line->charge->previous_reading) }}</td>
                                                <td data-label="New reading"><div>{{ \App\Models\UtilityCharge::formatReading($line->charge->current_reading) }} <span class="kp-badge kp-badge-success ms-1">Saved</span></div></td>
                                            @else
                                                @include('partials.meter-reading-fields')
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <div class="d-flex flex-wrap align-items-center gap-3">
                    @if($lines->whereNull('charge')->isNotEmpty())
                        <button type="submit" class="btn btn-primary">Save {{ $periodLabel }} readings</button>
                    @endif
                    <span class="text-muted">Made a mistake? Ask the landlord to remove the reading, then enter it again.</span>
                </div>
            </form>
        @endif
    @endif
@endsection
