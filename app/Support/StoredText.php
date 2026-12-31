<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Notifications, order history and the activity log are saved in English when the event happens.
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
        'Order :order cancelled',
        'Order :order is ready',
        'Order :order: :status',
        'New order :order',
        'New delivery job :order',
        'Job :order reassigned',
        'Driver declined :order',
        'Delivery failed for :order',
        'You are verified!',
        'Driver verification not approved',
        ':shop is live!',
        'Business application not approved',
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
        ':count item(s) for :name. Payment received. Please confirm and prepare it.',
        ':count item(s) for :name. Please confirm and prepare it.',
        ':shop has your pickup ready.',
        'This delivery was given to another driver. No action needed.',
        'You have a new job. Open it to accept or decline.',
        ':driver declined this job: :reason Please assign another driver.',
        ':driver declined this job. Please assign another driver.',
        'Delivered to the customer by :driver.',
        'The customer cancelled this order: :reason',
        'Your driver account has been approved. Go online from your dashboard to start receiving deliveries.',
        'Your driver registration was not approved: :reason Please contact support to update your details.',
        'Your driver registration was not approved. Please contact support to update your details.',
        'Your business has been approved and is now visible to customers. Add your products to start receiving orders.',
        ':shop was not approved: :reason Please contact support.',
        ':shop was not approved. Please contact support.',
        // Admin activity log
        'Signed in with Google',
        'Signed in',
        'Signed out',
        'Created category #:id :name',
        'Updated category #:id :name',
        'Deleted category :name',
        'Scheduled a :type fee rule #:id',
        'Assigned :driver to order :order',
        'Approved driver #:id :name',
        'Rejected driver #:id :name',
        'Approved merchant #:id :name',
        'Rejected merchant #:id :name',
        'Payment #:id changed to :status',
        'Exported orders :from to :to',
        'Support message #:id set to :status',
        'Set :type #:id :name to :status',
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
        'Reason: :reason',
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
                    $values[$key] = __(Str::headline($label));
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
