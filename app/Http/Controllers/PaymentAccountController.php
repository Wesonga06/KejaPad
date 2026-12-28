<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentAccount\SavePaymentAccountRequest;
use App\Models\PaymentAccount;
use App\Models\Property;

class PaymentAccountController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', PaymentAccount::class);

        $accounts = PaymentAccount::where('user_id', auth()->id())
            ->with('property')
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->paginate(15);

        $properties = $this->properties();
        $shown = PaymentAccount::payable()->where('user_id', auth()->id())->pluck('property_id');
        $uncovered = $accounts->isEmpty() || $shown->contains(null) ? collect() : $properties->whereNotIn('id', $shown);

        return view('landlord.payment-accounts.index', compact('accounts', 'properties', 'uncovered'));
    }

    public function store(SavePaymentAccountRequest $request)
    {
        PaymentAccount::create([...$request->accountData(), 'user_id' => $request->user()->id]);

        return redirect()->route('landlord.payment-accounts.index')
            ->with('success', 'Payment details added. Tenants they apply to can now see them.');
    }

    public function edit(PaymentAccount $paymentAccount)
    {
        $this->authorize('update', $paymentAccount);

        return view('landlord.payment-accounts.edit', [
            'account' => $paymentAccount,
            'properties' => $this->properties($paymentAccount->property_id),
        ]);
    }

    public function update(SavePaymentAccountRequest $request, PaymentAccount $paymentAccount)
    {
        $paymentAccount->update($request->accountData());

        return redirect()->route('landlord.payment-accounts.index')
            ->with('success', 'Payment details updated.');
    }

    public function destroy(PaymentAccount $paymentAccount)
    {
        $this->authorize('delete', $paymentAccount);

        $paymentAccount->delete();

        return redirect()->route('landlord.payment-accounts.index')
            ->with('success', 'Payment details removed. Past payments are kept.');
    }

    private function properties(?int $include = null)
    {
        return Property::withTrashed()
            ->where('user_id', auth()->id())
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('id', $include))
            ->orderBy('name')
            ->get(['id', 'name', 'deleted_at']);
    }
}
