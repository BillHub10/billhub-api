<?php

namespace App\Http\Requests\API\V1\InternalBillRequest;

use App\Enums\InternalBillRequestCancellationReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CancelRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user->roles->pluck('name')->intersect([
            'operation.staff',
            'verification.staff',
            'verification.leader',
            'verification.supervisor',
            'verification.director',
        ])->isNotEmpty();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, Rule|array|string>
     */
    public function rules(): array
    {
        return [
            'id' => 'required|exists:internal_bill_requests,id',
            'cancellation_reason' => [
                'required',
                new Enum(InternalBillRequestCancellationReason::class),
            ],
        ];
    }

    /**
     * Add parameters to be validated.
     *
     * @param null $keys
     * @return array
     */
    public function all($keys = null): array
    {
        return array_replace_recursive(
            parent::all(),
            $this->route()->parameters()
        );
    }
}
