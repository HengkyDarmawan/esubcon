<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\LogAction;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\DomainException;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Support\Result;
use Psr\Log\LoggerInterface;
use Throwable;

abstract class BaseService
{
    public function __construct(
        protected readonly LoggerInterface $logger,
    ) {}

    /** Run an operation and translate exceptions into a Result. */
    protected function execute(string $operationName, callable $operation): Result
    {
        try {
            $payload = $operation();
            return Result::success(data: $payload);
        } catch (ValidationException $e) {
            return Result::validationFailure(errors: $e->errors, message: $e->getMessage());
        } catch (NotFoundException $e) {
            $this->logger->info('[Service] ' . $operationName . ': ' . $e->getMessage(), $e->getContext());
            return Result::failure(message: $e->getMessage(), exception: $e);
        } catch (BusinessRuleException $e) {
            $this->logger->warning('[Service] ' . $operationName . ' rule violation: ' . $e->getMessage(), $e->getContext());
            return Result::failure(message: $e->getMessage(), exception: $e);
        } catch (DomainException $e) {
            $this->logger->error('[Service] ' . $operationName . ' failed: ' . $e->getMessage(), $e->getContext());
            return Result::failure(message: $e->getMessage(), exception: $e);
        } catch (Throwable $e) {
            $this->logger->critical('[Service] ' . $operationName . ' unexpected error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            return Result::failure(message: 'An unexpected error occurred', exception: $e);
        }
    }

    /** Record an audit log entry via the existing log helper. */
    protected function audit(int|string $actorId, LogAction $action, string $module, array $context = []): void
    {
        if (function_exists('addLogHistory')) {
            addLogHistory($actorId, $action->value, $module);
        }

        $this->logger->info('[Audit] ' . $action->value . ' on ' . $module, [
            'actor_id' => $actorId,
            'action'   => $action->value,
            'module'   => $module,
            'context'  => $context,
        ]);
    }
}
