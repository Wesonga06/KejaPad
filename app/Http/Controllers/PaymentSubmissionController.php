<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentSubmission\RejectPaymentSubmissionRequest;
use App\Http\Requests\PaymentSubmission\StorePaymentSubmissionRequest;
use App\Models\PaymentSubmission;
use App\Models\RentRecord;
use App\Services\PaymentSubmissionService;
use Illuminate\Http\Request;

class PaymentSubmissionController extends Controller
{
    public function store(StorePaymentSubmissionRequest $request, RentRecord $rent, PaymentSubmissionService $submissions)
    {
        $submissions->submit(
            $rent,
            $request->account(),
            (float) $request->validated('amount'),
            $request->validated('reference'),
            $request->validated('payment_date'),
        );

        return redirect()->route('tenant.payments')
            ->with('success', 'Payment sent to your landlord to confirm. Your balance changes once they confirm it.');
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', PaymentSubmission::class);

        $status = in_array($request->query('status'), ['confirmed', 'rejected'], true) ? $request->query('status') : 'pending';
        $base = PaymentSubmission::whereHas('tenant.property', fn ($q) => $q->where('user_id', auth()->id()));

        $counts = (clone $base)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $submissions = $base->where('status', $status)
            ->with(['tenant.property', 'tenant.unit', 'rentRecord'])
            ->orderBy('id', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('landlord.payment-submissions.index', compact('submissions', 'status', 'counts'));
    }

    public function confirm(PaymentSubmission $submission, PaymentSubmissionService $submissions)
    {
        $this->authorize('review', $submission);

        $payment = $submissions->confirm($submission, auth()->user());

        $message = 'Payment of KES '.number_format((float) $payment->amount, 2).' confirmed and rent updated.';

        if ((float) $payment->unallocated_amount > 0) {
            $message .= ' KES '.number_format((float) $payment->unallocated_amount, 2).' held as credit.';
        }

        return back()->with('success', $message);
    }

    public function reject(RejectPaymentSubmissionRequest $request, PaymentSubmission $submission, PaymentSubmissionService $submissions)
    {
        $submissions->reject($submission, $request->user(), $request->validated('rejection_reason'));

        return back()->with('success', 'Payment rejected. The tenant can see your reason.');
    }
}
