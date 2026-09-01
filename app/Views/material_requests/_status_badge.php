<?php
/**
 * Lencana status permintaan (§70).
 *
 * @var \App\Enums\MaterialRequestStatus $status
 */
$class = match ($status) {
    \App\Enums\MaterialRequestStatus::DRAFT           => 'badge-secondary',
    \App\Enums\MaterialRequestStatus::SUBMITTED       => 'badge-warning',
    \App\Enums\MaterialRequestStatus::APPROVED        => 'badge-success',
    \App\Enums\MaterialRequestStatus::CONVERTED_TO_PO => 'badge-info',
    \App\Enums\MaterialRequestStatus::CLOSED          => 'badge-dark',
};
?>
<span class="badge <?= $class ?>"><?= esc($status->label()) ?></span>
