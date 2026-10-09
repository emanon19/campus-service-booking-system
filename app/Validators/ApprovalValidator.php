<?php

declare(strict_types=1);

namespace App\Validators;

final class ApprovalValidator extends AbstractValidator
{
    private const MAX_COMMENT_LENGTH = 2000;

    /**
     * Validate approval decision data.
     *
     * Required fields:
     * - booking_id: positive integer
     * - decision: approved or rejected
     * - comment: required for rejection; optional for approval
     *
     * @param array<string, mixed> $data Approval decision data.
     */
    public function validateDecision(array $data): void
    {
        $this->errors = [];

        $this->required(
            $data,
            'booking_id',
            'Booking ID is required.'
        );

        $this->required(
            $data,
            'decision',
            'Approval decision is required.'
        );

        $this->validatePositiveId($data, 'booking_id');
        $this->validateDecisionValue($data);
        $this->validateComment($data);

        if ($this->hasErrors()) {
            throw new \App\Exceptions\ValidationException(
                'The submitted data is invalid.',
                'VALIDATION_ERROR',
                $this->errors
            );
        }
    }

    /**
     * Validate data through the standard validator contract.
     *
     * @param array<string, mixed> $data Approval decision data.
     */
    protected function validateData(array $data): void
    {
        $this->required(
            $data,
            'booking_id',
            'Booking ID is required.'
        );

        $this->required(
            $data,
            'decision',
            'Approval decision is required.'
        );

        $this->validatePositiveId($data, 'booking_id');
        $this->validateDecisionValue($data);
        $this->validateComment($data);
    }

    /**
     * Validate a positive integer booking ID.
     *
     * @param array<string, mixed> $data Input data.
     * @param string $field Field name.
     */
    private function validatePositiveId(
        array $data,
        string $field
    ): void {
        if (!$this->hasValue($data, $field)) {
            return;
        }

        $this->integer($data, $field);

        if (
            filter_var($data[$field], FILTER_VALIDATE_INT) !== false
            && (int) $data[$field] <= 0
        ) {
            $this->addError(
                $field,
                'Booking ID must be greater than zero.'
            );
        }
    }

    /**
     * Validate the requested approval decision.
     *
     * @param array<string, mixed> $data Input data.
     */
    private function validateDecisionValue(array $data): void
    {
        if (!$this->hasValue($data, 'decision')) {
            return;
        }

        if (!is_string($data['decision'])) {
            $this->addError(
                'decision',
                'Decision must be a string.'
            );

            return;
        }

        if (!in_array(
            $data['decision'],
            ['approved', 'rejected'],
            true
        )) {
            $this->addError(
                'decision',
                'Decision must be either approved or rejected.'
            );
        }
    }

    /**
     * Validate the optional decision comment and require it for rejection.
     *
     * @param array<string, mixed> $data Input data.
     */
    private function validateComment(array $data): void
    {
        if (array_key_exists('comment', $data) && $data['comment'] !== null) {
            $this->string(
                $data,
                'comment',
                self::MAX_COMMENT_LENGTH
            );
        }

        if (
            ($data['decision'] ?? null) === 'rejected'
            && (
                !array_key_exists('comment', $data)
                || !is_string($data['comment'])
                || trim($data['comment']) === ''
            )
        ) {
            $this->addError(
                'comment',
                'A rejection reason is required.'
            );
        }
    }
}