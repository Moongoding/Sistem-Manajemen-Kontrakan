<?php

namespace App\Http\Requests\Pemilik;

use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isPemilik() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'facilities' => $this->normalizeFacilities($this->input('facilities')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Room $room */
        $room = $this->route('kamar');

        return [
            'room_number' => ['required', 'string', 'max:20', Rule::unique('rooms', 'room_number')->ignore($room)],
            'floor' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:1000'],
            'facilities' => ['nullable', 'array', 'max:20'],
            'facilities.*' => ['string', 'max:50'],
            'status' => ['required', 'in:kosong,terisi'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'room_number.unique' => 'Nomor kamar :input sudah digunakan kamar lain.',
        ];
    }

    /**
     * @return array<int, string>|null
     */
    private function normalizeFacilities(mixed $facilities): ?array
    {
        if (is_string($facilities)) {
            $facilities = explode(',', $facilities);
        }

        if (! is_array($facilities)) {
            return null;
        }

        $clean = collect($facilities)
            ->map(fn ($item) => is_string($item) ? trim($item) : $item)
            ->filter(fn ($item) => is_string($item) && $item !== '')
            ->unique()
            ->values()
            ->all();

        return $clean === [] ? null : $clean;
    }
}
