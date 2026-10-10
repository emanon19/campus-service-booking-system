<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use App\Exceptions\ValidationException;
use App\Validators\ApprovalValidator;

final class ApprovalValidatorTest
{
    public function run(): void
    {
        $this->testValidApprovalWithoutComment();
        $this->testValidRejectionWithReason();
        $this->testRejectionWithoutReasonIsRejected();
        $this->testWhitespaceOnlyReasonIsRejected();
        $this->testInvalidBookingIdsAreRejected();
        $this->testInvalidDecisionIsRejected();
        $this->testOversizedCommentIsRejected();
    }

    private function testValidApprovalWithoutComment(): void
    {
        $this->validator()->validateDecision([
            'booking_id' => 1,
            'decision' => 'approved',
            'comment' => null,
        ]);

        $this->pass(__FUNCTION__);
    }

    private function testValidRejectionWithReason(): void
    {
        $this->validator()->validateDecision([
            'booking_id' => 1,
            'decision' => 'rejected',
            'comment' => 'The requested resource is unavailable.',
        ]);

        $this->pass(__FUNCTION__);
    }

    private function testRejectionWithoutReasonIsRejected(): void
    {
        $this->expectValidationException(
            [
                'booking_id' => 1,
                'decision' => 'rejected',
            ],
            'Rejection without a reason should fail validation.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testWhitespaceOnlyReasonIsRejected(): void
    {
        $this->expectValidationException(
            [
                'booking_id' => 1,
                'decision' => 'rejected',
                'comment' => " \t ",
            ],
            'A whitespace-only rejection reason should be rejected.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testInvalidBookingIdsAreRejected(): void
    {
        foreach ([0, -1, '0', '-1', 'abc'] as $bookingId) {
            $this->expectValidationException(
                [
                    'booking_id' => $bookingId,
                    'decision' => 'approved',
                ],
                'Invalid booking ID should fail validation.'
            );
        }

        $this->pass(__FUNCTION__);
    }

    private function testInvalidDecisionIsRejected(): void
    {
        $this->expectValidationException(
            [
                'booking_id' => 1,
                'decision' => 'pending',
            ],
            'Unsupported approval decisions should fail validation.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testOversizedCommentIsRejected(): void
    {
        $this->expectValidationException(
            [
                'booking_id' => 1,
                'decision' => 'rejected',
                'comment' => str_repeat('x', 2001),
            ],
            'Comments longer than 2000 characters should be rejected.'
        );

        $this->pass(__FUNCTION__);
    }

    /**
     * @return ApprovalValidator
     */
    private function validator(): ApprovalValidator
    {
        return new ApprovalValidator();
    }

    /**
     * @param array<string, mixed> $input
     */
    private function expectValidationException(
        array $input,
        string $message
    ): void {
        try {
            $this->validator()->validateDecision($input);
        } catch (ValidationException) {
            return;
        }

        throw new RuntimeException($message);
    }

    private function pass(string $testName): void
    {
        echo 'PASS: ' . $testName . "\n";
    }
}

(new ApprovalValidatorTest())->run();

echo "All approval validator tests passed.\n";
