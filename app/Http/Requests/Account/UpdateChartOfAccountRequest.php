<?php

namespace App\Http\Requests\Account;

use App\Enums\AccountGroupType;
use App\Enums\CashFlowCategory;
use App\Enums\NormalBalance;
use App\Enums\RestrictionClass;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChartOfAccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $entityId = $this->user()?->entity_id;
        $accountId = $this->route('account');

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:20',
                Rule::unique('chart_of_accounts', 'code')
                    ->where(fn (Builder $query): Builder => $query->where('entity_id', $entityId))
                    ->ignore($accountId),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'group_type' => ['sometimes', 'required', Rule::enum(AccountGroupType::class)],
            'normal_balance' => ['sometimes', 'required', Rule::enum(NormalBalance::class)],
            'restriction_class' => ['sometimes', 'required', Rule::enum(RestrictionClass::class)],
            'cash_flow_category' => ['sometimes', 'required', Rule::enum(CashFlowCategory::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
