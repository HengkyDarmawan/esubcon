<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ResultStatus;
use Throwable;

final readonly class Result
{
    private function __construct(
        public ResultStatus $status,
        public ?string $message = null,
        public mixed $data = null,
        public array $errors = [],
        public ?Throwable $exception = null,
    ) {}

    public static function success(mixed $data = null, ?string $message = null): self
    {
        return new self(
            status: ResultStatus::SUCCESS,
            message: $message,
            data: $data,
        );
    }

    public static function failure(string $message, ?Throwable $exception = null): self
    {
        return new self(
            status: ResultStatus::FAILURE,
            message: $message,
            exception: $exception,
        );
    }

    public static function validationFailure(array $errors, string $message = 'Validation failed'): self
    {
        return new self(
            status: ResultStatus::VALIDATION_FAILURE,
            message: $message,
            errors: $errors,
        );
    }

    public function isSuccess(): bool
    {
        return $this->status === ResultStatus::SUCCESS;
    }

    public function isFailure(): bool
    {
        return $this->status === ResultStatus::FAILURE;
    }

    public function isValidationFailure(): bool
    {
        return $this->status === ResultStatus::VALIDATION_FAILURE;
    }

    public function toArray(): array
    {
        return [
            'status'  => $this->status->value,
            'message' => $this->message,
            'data'    => $this->data,
            'errors'  => $this->errors,
        ];
    }
}
