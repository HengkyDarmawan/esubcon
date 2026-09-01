<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ResultStatus;
use CodeIgniter\HTTP\RedirectResponse;

final class FlashResponder
{
    /** Convert a Result into a redirect with the appropriate flashdata key. */
    public static function redirect(RedirectResponse $redirect, Result $result, ?string $successMessage = null): RedirectResponse
    {
        return match ($result->status) {
            ResultStatus::SUCCESS            => $redirect->with('success', $successMessage ?? $result->message ?? 'Success'),
            ResultStatus::VALIDATION_FAILURE => $redirect->withInput()->with('errors', $result->errors),
            ResultStatus::FAILURE            => $redirect->with('error', $result->message ?? 'Operation failed'),
        };
    }

    /** Convert a Result into a JSON response payload array. */
    public static function json(Result $result): array
    {
        return [
            'success' => $result->isSuccess(),
            'message' => $result->message,
            'data'    => $result->data,
            'errors'  => $result->errors,
        ];
    }
}
