<?php

namespace A2ZWeb\CustomerSupport\Enums;

/**
 * Default categories. The host application can override the user-facing label
 * and icon via config('customer-support.categories'). The enum cases below
 * mirror the default keys.
 */
enum TicketCategory: string
{
    case Bug = 'bug';
    case Question = 'question';
    case Billing = 'billing';
    case FeatureRequest = 'feature_request';
    case Account = 'account';
    case Other = 'other';

    /**
     * The translated label. A label set in config is used as the translation
     * key, so hosts translate custom labels through their lang/*.json too.
     */
    public function label(): string
    {
        $configured = config("customer-support.categories.{$this->value}.label");

        if ($configured !== null && $configured !== '') {
            return (string) __((string) $configured);
        }

        return match ($this) {
            self::Bug => __('Bug Report'),
            self::Question => __('Question'),
            self::Billing => __('Billing & Payments'),
            self::FeatureRequest => __('Feature Request'),
            self::Account => __('Account & Access'),
            self::Other => __('Other'),
        };
    }

    public function icon(): string
    {
        return (string) (config("customer-support.categories.{$this->value}.icon") ?? match ($this) {
            self::Bug => 'bug-ant',
            self::Question => 'question-mark-circle',
            self::Billing => 'credit-card',
            self::FeatureRequest => 'sparkles',
            self::Account => 'user-circle',
            self::Other => 'ellipsis-horizontal',
        });
    }

    /**
     * The categories shown on the form and filters, labels already translated.
     *
     * @return array<string, array{label: string, icon: string}>
     */
    public static function configured(): array
    {
        $configured = config('customer-support.categories', []);

        if (empty($configured)) {
            $configured = [];
            foreach (self::cases() as $case) {
                $configured[$case->value] = ['label' => $case->label(), 'icon' => $case->icon()];
            }

            return $configured;
        }

        foreach ($configured as $key => $category) {
            $configured[$key]['label'] = (string) __((string) ($category['label'] ?? $key));
        }

        return $configured;
    }
}
