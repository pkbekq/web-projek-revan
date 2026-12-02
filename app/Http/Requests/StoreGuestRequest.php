<?php

namespace App\Http\Requests;

use App\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi form pendaftaran tamu (halaman publik & edit admin).
 */
class StoreGuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Rapikan input sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $participants = $this->input('participants');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'institution' => is_string($this->input('institution')) ? trim($this->input('institution')) : $this->input('institution'),
            'meeting_with' => is_string($this->input('meeting_with')) ? trim($this->input('meeting_with')) : $this->input('meeting_with'),
            // Buang baris peserta yang kosong agar tidak memicu error.
            'participants' => is_array($participants)
                ? array_values(array_filter($participants, fn ($name) => is_string($name) && trim($name) !== ''))
                : $participants,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'institution' => ['required', 'string', 'max:150'],
            'meeting_with' => ['required', 'string', 'max:150'],
            'visit_at' => ['required', 'date'],
            'purpose' => ['required', 'string', Rule::in(array_keys(Guest::PURPOSES))],
            'purpose_other' => ['nullable', 'required_if:purpose,lainnya', 'string', 'max:150'],
            'contact' => ['nullable', 'string', 'max:150'],
            'message' => ['nullable', 'string', 'max:2000'],
            'participants' => ['nullable', 'array', 'max:50'],
            'participants.*' => ['nullable', 'string', 'max:120'],
        ];
    }
}
