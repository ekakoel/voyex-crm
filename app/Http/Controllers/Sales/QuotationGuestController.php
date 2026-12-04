<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestRequest;
use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Services\QuotationGuestService;

class QuotationGuestController extends Controller
{
    public function __construct(private QuotationGuestService $guestService)
    {
    }

    public function store(GuestRequest $request, Quotation $quotation)
    {
        $this->authorize('update', $quotation);

        $guest = $this->guestService->create(
            $quotation,
            $request->validated(),
            $request->file('id_document')
        );

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', ui_phrase('Guest added successfully: :name', [
                'name' => $guest->displayName(),
            ]));
    }

    public function update(GuestRequest $request, Quotation $quotation, QuotationGuest $guest)
    {
        $this->authorize('update', $quotation);
        $this->assertGuestBelongsToQuotation($quotation, $guest);

        $guest = $this->guestService->update(
            $guest,
            $request->validated(),
            $request->file('id_document')
        );

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', ui_phrase('Guest updated successfully: :name', [
                'name' => $guest->displayName(),
            ]));
    }

    public function destroy(Quotation $quotation, QuotationGuest $guest)
    {
        $this->authorize('update', $quotation);
        $this->assertGuestBelongsToQuotation($quotation, $guest);

        $guestName = $guest->displayName();
        $this->guestService->delete($guest);

        return redirect()
            ->route('quotations.show', $quotation)
            ->with('success', ui_phrase('Guest removed successfully: :name', [
                'name' => $guestName,
            ]));
    }

    public function document(Quotation $quotation, QuotationGuest $guest)
    {
        $this->authorize('update', $quotation);
        $this->assertGuestBelongsToQuotation($quotation, $guest);

        return $this->guestService->documentResponse($guest);
    }

    private function assertGuestBelongsToQuotation(Quotation $quotation, QuotationGuest $guest): void
    {
        abort_unless((int) $guest->quotation_id === (int) $quotation->id, 404);
    }
}
