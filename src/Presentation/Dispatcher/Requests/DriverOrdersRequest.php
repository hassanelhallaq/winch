<?php

declare(strict_types=1);

namespace Presentation\Dispatcher\Requests;

use Domain\Order\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;

class DriverOrdersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status'   => ['sometimes', 'array'],
            'status.*' => ['string', 'in:'.implode(',', OrderStatus::values())],
            'page'     => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** @return list<string> */
    public function statuses(): array
    {
        return array_values((array) $this->input('status', []));
    }

    public function perPage(): int
    {
        return (int) $this->input('per_page', 15);
    }

    public function pageNumber(): int
    {
        return (int) $this->input('page', 1);
    }
}
