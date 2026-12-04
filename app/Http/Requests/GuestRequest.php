<?php

namespace App\Http\Requests;

use App\Models\Quotation;
use App\Models\QuotationGuest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $guest = $this->route('guest');
        $isUpdate = $guest instanceof QuotationGuest;
        $isQuotationScoped = $this->route('quotation') instanceof Quotation;
        $hasExistingDocument = $isUpdate
            && trim((string) ($guest->id_document_path ?? '')) !== '';

        $quotationRules = [$isUpdate || $isQuotationScoped ? 'nullable' : 'required'];
        if (! $isQuotationScoped) {
            $quotationRules[] = 'integer';
            $quotationRules[] = Rule::exists('quotations', 'id')->whereNull('deleted_at');
        }

        return [
            'quotation_id' => $quotationRules,
            'guest_name' => ['required', 'string', 'max:255'],
            'mandarin_name' => ['nullable', 'string', 'max:255'],
            'gender' => ['required', 'string', Rule::in(QuotationGuest::GENDERS)],
            'guest_type' => ['required', 'string', Rule::in(QuotationGuest::GUEST_TYPES)],
            'contact' => ['nullable', 'string', 'max:255'],
            'id_type' => ['required', 'string', Rule::in(QuotationGuest::ID_TYPES)],
            'id_number' => ['required', 'string', 'max:255'],
            'id_document' => [
                Rule::requiredIf(! $hasExistingDocument),
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'quotation_id.required' => 'The quotation is required.',
            'quotation_id.exists' => 'The selected quotation is invalid.',
            'guest_name.required' => 'The guest name is required.',
            'gender.required' => 'The gender is required.',
            'gender.in' => 'The selected gender is invalid.',
            'guest_type.required' => 'The guest type is required.',
            'guest_type.in' => 'The selected guest type is invalid.',
            'id_type.required' => 'The ID type is required.',
            'id_type.in' => 'The selected ID type is invalid.',
            'id_number.required' => 'The ID number is required.',
            'id_document.required' => 'The identity document is required.',
            'id_document.image' => 'The identity document must be an image.',
            'id_document.mimes' => 'The identity document must be a JPEG, PNG, or WebP image.',
            'id_document.max' => 'The identity document may not be greater than 5 MB.',
        ];
    }
}
