<?php

namespace App\Http\Resources;

use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin ChartOfAccount
 */
class ChartOfAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'entity_id' => $this->entity_id,
            'code' => $this->code,
            'name' => $this->name,
            'group_type' => $this->group_type->value,
            'normal_balance' => $this->normal_balance->value,
            'restriction_class' => $this->restriction_class->value,
            'cash_flow_category' => $this->cash_flow_category->value,
            'is_system_default' => $this->is_system_default,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
