<?php

namespace BillKit\Http\Requests;

use BillKit\Contracts\Billable;
use BillKit\Contracts\Services\BillableResolver;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request acting on one billable: the one named in the URL, or the one
 * the billable type's resolver returns for it.
 *
 * Resolving the billable is authorizing the request — the resolver answers
 * 404 for a billable that does not exist and 403 for one the request may
 * not reach — so it happens before the controller runs, and no endpoint
 * can act on a billable it was never checked against.
 */
class BillableRequest extends FormRequest
{
    protected ?Billable $billable = null;

    /**
     * Resolve the billable, refusing the request if it may not reach it.
     */
    public function authorize(): bool
    {
        $this->billable();

        return true;
    }

    /**
     * The billable this request acts on.
     */
    public function billable(): Billable
    {
        return $this->billable ??= $this->container
            ->make(BillableResolver::class)
            ->resolve($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
