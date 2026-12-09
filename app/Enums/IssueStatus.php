<?php

namespace App\Enums;

enum IssueStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Rejected = 'rejected';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::UnderReview => 'Under Review',
            self::InProgress => 'In Progress',
            self::Resolved => 'Resolved',
            self::Closed => 'Closed',
            self::Rejected => 'Rejected',
        };
    }

    public function defaultHistoryTitle(): string
    {
        return match ($this) {
            self::Submitted => 'Report submitted',
            self::UnderReview => 'Under administrative review',
            self::InProgress => 'Work in progress',
            self::Resolved => 'Issue resolved',
            self::Closed => 'Issue closed',
            self::Rejected => 'Report rejected',
        };
    }

    /** @return list<string> */
    public function administratorTransitions(): array
    {
        return match ($this) {
            self::Submitted => [self::Submitted->value, self::UnderReview->value, self::Rejected->value],
            self::UnderReview => [self::UnderReview->value, self::InProgress->value, self::Resolved->value, self::Rejected->value],
            self::InProgress => [self::InProgress->value, self::UnderReview->value, self::Resolved->value, self::Rejected->value],
            self::Resolved => [self::Resolved->value, self::InProgress->value, self::Closed->value],
            self::Closed => [self::Closed->value, self::InProgress->value],
            self::Rejected => [self::Rejected->value, self::UnderReview->value],
        };
    }

    /** @return list<string> */
    public function staffTransitions(): array
    {
        return match ($this) {
            self::UnderReview => [self::UnderReview->value, self::InProgress->value],
            self::InProgress => [self::InProgress->value, self::Resolved->value],
            self::Resolved => [self::Resolved->value],
            default => [],
        };
    }
}
