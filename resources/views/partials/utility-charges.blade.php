<div class="table-responsive">
    <table class="table kp-stack align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Period</th>
                <th>Utility</th>
                <th>How it was worked out</th>
                <th class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($charges as $charge)
                <tr>
                    <td data-label="Period" class="fw-semibold">{{ $charge->periodLabel() }}</td>
                    <td data-label="Utility">{{ $charge->name }}</td>
                    <td data-label="How it was worked out">{{ $charge->calculationLabel() }}</td>
                    <td data-label="Amount" class="text-end">KES {{ number_format((float) $charge->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
