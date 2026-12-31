<?php

namespace App\Support;

/**
 * Notifications and order history are saved in English when the event happens.
 * This shows them in the reader's language by recognising the sentence that was
 * used and translating it. Text it doesn't know (a typed reason) is left as is.
 */
class StoredText
{
    /** More specific sentences come first; the first match wins. */
    private const SENTENCES = [
        // Notification titles
        'Order :order placed',
        'Order :order declined',
        'Order :order picked up',
        'Order :order is on the way',
        'Order :order delivered',
        'Order :order could not be delivered',
        'Order :order: :status',
        'Driver found for :order',
        'Support replied to your message',
        'Support request updated',
        // Notification messages
        ':type received. We will notify you as it progresses.',
        'The shop has accepted your order.',
        'Your order is being prepared.',
        'Your order is packed and waiting for the driver.',
        ':shop could not take your order: :reason',
        ':driver will deliver your order.',
        ':driver has collected your order.',
        ':driver is heading to :address.',
        'Enjoy! You can now rate the delivery.',
        'The driver reported: :reason. Please contact support if you need help.',
        '":subject": open Support to read the reply.',
        '":subject" is now :status.',
        // Order history
        'Order placed by customer',
        'Order confirmed by the shop',
        'Shop started preparing the order',
        'Order ready for pickup',
        'Declined by the shop: :reason',
        'Driver :driver assigned',
        ':driver accepted the delivery',
        ':driver declined the job. :reason Looking for another driver.',
        ':driver declined the job. Looking for another driver.',
        'Picked up by :driver',
        'Driver is on the way to you',
        'Delivered by :driver',
        ':driver could not deliver: :reason',
        // Cancellation reasons
        'Delivery failed: :reason',
        'Cancelled by customer',
    ];

    public static function translate(?string $text): string
    {
        $text = (string) $text;

        if ($text === '' || app()->getLocale() === 'en') {
            return $text;
        }

        foreach (self::SENTENCES as $sentence) {
            if (preg_match(self::pattern($sentence), $text, $matches)) {
                $values = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                foreach (array_intersect_key($values, ['status' => 1, 'type' => 1]) as $key => $label) {
                    $values[$key] = __($label);
                }

                return __($sentence, $values);
            }
        }

        return $text;
    }

    private static function pattern(string $sentence): string
    {
        $pattern = preg_replace('/\\\\:([a-z]+)/', '(?<$1>.+?)', preg_quote($sentence, '/'));

        return '/^'.$pattern.'$/su';
    }
}
