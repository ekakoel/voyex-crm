<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuestRequest;
use App\Models\Quotation;
use App\Models\QuotationGuest;
use App\Services\QuotationGuestService;
use App\Support\QuotationAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestController extends Controller
{
    public function __construct(private QuotationGuestService $guestService)
    {
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', QuotationGuest::class);

        $perPageOptions = [10, 25, 50, 100];
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', Rule::in(QuotationGuest::GENDERS)],
            'guest_type' => ['nullable', Rule::in(QuotationGuest::GUEST_TYPES)],
            'id_type' => ['nullable', Rule::in(QuotationGuest::ID_TYPES)],
            'per_page' => ['nullable', Rule::in(array_map('strval', $perPageOptions))],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $gender = (string) ($validated['gender'] ?? '');
        $guestType = (string) ($validated['guest_type'] ?? '');
        $idType = (string) ($validated['id_type'] ?? '');
        $perPage = (int) ($validated['per_page'] ?? 10);
        $perPage = in_array($perPage, $perPageOptions, true) ? $perPage : 10;

        $user = $request->user();
        $filteredQuery = QuotationGuest::query()
            ->with(['quotation.inquiry.customer'])
            ->when(! QuotationAccess::hasFullAccess($user), function ($query) use ($user): void {
                $query->whereHas('quotation', function ($quotationQuery) use ($user): void {
                    QuotationAccess::scopeForUser($quotationQuery, $user);
                });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('guest_name', 'like', "%{$search}%")
                        ->orWhere('mandarin_name', 'like', "%{$search}%")
                        ->orWhere('contact', 'like', "%{$search}%")
                        ->orWhere('id_number', 'like', "%{$search}%");
                });
            })
            ->when($gender !== '', fn ($query) => $query->where('gender', $gender))
            ->when($guestType !== '', fn ($query) => $query->where('guest_type', $guestType))
            ->when($idType !== '', fn ($query) => $query->where('id_type', $idType));

        $guests = (clone $filteredQuery)
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        $summary = (clone $filteredQuery)
            ->selectRaw(
                'COUNT(*) as total, COUNT(DISTINCT quotation_id) as quotation_total, '
                . 'SUM(CASE WHEN guest_type = ? THEN 1 ELSE 0 END) as adult_total, '
                . 'SUM(CASE WHEN guest_type = ? THEN 1 ELSE 0 END) as children_total',
                [QuotationGuest::GUEST_TYPE_ADULT, QuotationGuest::GUEST_TYPE_CHILDREN]
            )
            ->first();

        $genderLabels = $this->genderLabels();
        $guestTypeLabels = $this->guestTypeLabels();
        $idTypeLabels = $this->idTypeLabels();
        $canViewQuotation = $user?->can('module.quotations.access') ?? false;

        $guestRows = $guests->getCollection()->values()->map(function (QuotationGuest $guest, int $index) use ($guests, $genderLabels, $guestTypeLabels, $idTypeLabels, $canViewQuotation, $user): array {
            $quotation = $guest->quotation;
            $hasDocument = trim((string) ($guest->id_document_path ?? '')) !== '';
            $canUpdate = $user?->can('update', $guest) ?? false;
            $canDelete = $user?->can('delete', $guest) ?? false;

            return [
                'guest' => $guest,
                'row_number' => (int) $guests->firstItem() + $index,
                'guest_name' => (string) $guest->guest_name,
                'mandarin_name' => trim((string) ($guest->mandarin_name ?? '')) ?: '-',
                'gender' => (string) $guest->gender,
                'gender_label' => $genderLabels[$guest->gender] ?? (string) $guest->gender,
                'guest_type' => (string) $guest->guest_type,
                'guest_type_label' => $guestTypeLabels[$guest->guest_type] ?? (string) $guest->guest_type,
                'contact' => $guest->contact ?: '-',
                'id_type' => (string) $guest->id_type,
                'id_type_label' => $idTypeLabels[$guest->id_type] ?? (string) $guest->id_type,
                'id_number' => (string) $guest->id_number,
                'quotation_number' => $quotation?->quotation_number ?: '-',
                'quotation_url' => $quotation && $canViewQuotation ? route('quotations.show', $quotation) : null,
                'show_url' => route('guests.show', $guest),
                'edit_url' => $canUpdate ? route('guests.edit', $guest) : null,
                'delete_url' => $canDelete ? route('guests.destroy', $guest) : null,
                'document_url' => $hasDocument ? route('guests.document', $guest) : null,
                'can_update' => $canUpdate,
                'can_delete' => $canDelete,
            ];
        })->all();

        $statsCards = [
            [
                'key' => 'total',
                'label' => ui_phrase('Filtered Guests'),
                'value' => (int) ($summary->total ?? 0),
                'caption' => ui_phrase('Current filter result'),
                'tone' => 'bg-slate-50 text-slate-700 border-slate-100',
            ],
            [
                'key' => 'adults',
                'label' => ui_phrase('Adults'),
                'value' => (int) ($summary->adult_total ?? 0),
                'caption' => ui_phrase('Adult guests in current result'),
                'tone' => 'bg-sky-50 text-sky-700 border-sky-100',
            ],
            [
                'key' => 'children',
                'label' => ui_phrase('Children'),
                'value' => (int) ($summary->children_total ?? 0),
                'caption' => ui_phrase('Child guests in current result'),
                'tone' => 'bg-indigo-50 text-indigo-700 border-indigo-100',
            ],
            [
                'key' => 'quotations',
                'label' => ui_phrase('Quotations'),
                'value' => (int) ($summary->quotation_total ?? 0),
                'caption' => ui_phrase('Quotations in current result'),
                'tone' => 'bg-emerald-50 text-emerald-700 border-emerald-100',
            ],
        ];

        return view('modules.guests.index', compact(
            'guests',
            'guestRows',
            'statsCards',
            'perPageOptions',
            'genderLabels',
            'guestTypeLabels',
            'idTypeLabels'
        ));
    }

    public function create()
    {
        $this->authorize('createAny', QuotationGuest::class);

        return view('modules.guests.create', [
            'quotations' => $this->accessibleQuotations(auth()->user()),
            'genderLabels' => $this->genderLabels(),
            'guestTypeLabels' => $this->guestTypeLabels(),
            'idTypeLabels' => $this->idTypeLabels(),
        ]);
    }

    public function store(GuestRequest $request)
    {
        $validated = $request->validated();
        $quotation = Quotation::query()->findOrFail((int) $validated['quotation_id']);

        $this->authorize('create', [QuotationGuest::class, $quotation]);

        $guest = $this->guestService->create(
            $quotation,
            $validated,
            $request->file('id_document')
        );

        return redirect()
            ->route('guests.show', $guest)
            ->with('success', ui_phrase('Guest created successfully: :name', [
                'name' => $guest->displayName(),
            ]));
    }

    public function show(QuotationGuest $guest)
    {
        $this->authorize('view', $guest);
        $guest->loadMissing(['quotation.inquiry.customer']);

        return view('modules.guests.show', [
            'guest' => $guest,
            'quotation' => $guest->quotation,
            'genderLabels' => $this->genderLabels(),
            'guestTypeLabels' => $this->guestTypeLabels(),
            'idTypeLabels' => $this->idTypeLabels(),
            'documentUrl' => trim((string) ($guest->id_document_path ?? '')) !== ''
                ? route('guests.document', $guest)
                : null,
            'canViewQuotation' => auth()->user()?->can('module.quotations.access') ?? false,
        ]);
    }

    public function edit(QuotationGuest $guest)
    {
        $this->authorize('update', $guest);
        $guest->loadMissing(['quotation.inquiry.customer']);

        return view('modules.guests.edit', [
            'guest' => $guest,
            'quotation' => $guest->quotation,
            'genderLabels' => $this->genderLabels(),
            'guestTypeLabels' => $this->guestTypeLabels(),
            'idTypeLabels' => $this->idTypeLabels(),
            'documentUrl' => trim((string) ($guest->id_document_path ?? '')) !== ''
                ? route('guests.document', $guest)
                : null,
        ]);
    }

    public function update(GuestRequest $request, QuotationGuest $guest)
    {
        $this->authorize('update', $guest);

        $guest = $this->guestService->update(
            $guest,
            $request->validated(),
            $request->file('id_document')
        );

        return redirect()
            ->route('guests.show', $guest)
            ->with('success', ui_phrase('Guest updated successfully: :name', [
                'name' => $guest->displayName(),
            ]));
    }

    public function destroy(QuotationGuest $guest)
    {
        $this->authorize('delete', $guest);
        $guestName = $guest->displayName();
        $this->guestService->delete($guest);

        return redirect()
            ->route('guests.index')
            ->with('success', ui_phrase('Guest deleted successfully: :name', [
                'name' => $guestName,
            ]));
    }

    public function document(QuotationGuest $guest)
    {
        $this->authorize('view', $guest);

        return $this->guestService->documentResponse($guest);
    }

    private function accessibleQuotations($user)
    {
        return QuotationAccess::scopeForUser(
            Quotation::query()->with(['inquiry.customer']),
            $user
        )->orderByDesc('id')->get();
    }

    /**
     * @return array<string, string>
     */
    private function genderLabels(): array
    {
        return [
            QuotationGuest::GENDER_MALE => ui_phrase('Male'),
            QuotationGuest::GENDER_FEMALE => ui_phrase('Female'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function guestTypeLabels(): array
    {
        return [
            QuotationGuest::GUEST_TYPE_ADULT => ui_phrase('Adult'),
            QuotationGuest::GUEST_TYPE_CHILDREN => ui_phrase('Children'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function idTypeLabels(): array
    {
        return [
            QuotationGuest::ID_TYPE_VISA => ui_phrase('Visa'),
            QuotationGuest::ID_TYPE_PASSPORT => ui_phrase('Passport'),
            QuotationGuest::ID_TYPE_ID_CARD => ui_phrase('ID Card'),
            QuotationGuest::ID_TYPE_OTHER => ui_phrase('Other'),
        ];
    }
}
