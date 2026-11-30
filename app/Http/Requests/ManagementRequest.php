<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match ($this->route()->getActionMethod()) {

            //UC13
            // Tạo Hub
            'store' => [
                'name' => 'required|string|max:150',
                'address' => 'required|string',
                'phone' => 'nullable|string|max:30',
                'capacity' => 'required|integer|min:1',
                'quiet_threshold' => 'sometimes|integer|min:0|max:99',
                'busy_threshold' => 'sometimes|integer|min:1|max:100',
                'brand_ids' => 'sometimes|array',
                'brand_ids.*' => 'integer|distinct|exists:brands,id',
            ],

            // Cập nhật Hub
            'update' => [
                'name' => 'sometimes|required|string|max:150',
                'address' => 'sometimes|required|string',
                'phone' => 'nullable|string|max:30',
                'capacity' => 'sometimes|integer|min:1',
                'quiet_threshold' => 'sometimes|integer|min:0|max:99',
                'busy_threshold' => 'sometimes|integer|min:1|max:100',
                'brand_ids' => 'sometimes|array',
                'brand_ids.*' => 'integer|distinct|exists:brands,id',
            ],

            // Thay đổi trạng thái Hub
            'changeStatus' => [
                'status' => [
                    'required',
                    Rule::in([
                        'active',
                        'suspending',
                        'suspended',
                        'archived'
                    ])
                ],
            ],

            'syncBrands' => [
                'brand_ids' => 'present|array',
                'brand_ids.*' => 'integer|distinct|exists:brands,id',
            ],

            //UC16
            // Báo cáo theo thời gian
            'sales', 'deliveryPerformance' => [
                'from' => 'required|date_format:Y-m-d',
                'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            ],

            default => [],
        };
    }
}
