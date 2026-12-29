// Options shared by the /apply and /campaign/booking forms.

/** Stored as plain text in position_applications.visa_type (optional), so this list can change freely. */
export const VISA_TYPES = [
    'H-1B Transfer',
    'H-1B Sponsorship',
    'F-1',
    'TN',
    'Green Card (GC)',
    'L-2',
];

/**
 * Visa types we don't accept: picking one shows UNSUPPORTED_VISA_MESSAGE and
 * the form is not sent (H-1B transfers are accepted, new sponsorships are not).
 */
export const UNSUPPORTED_VISA_TYPES: readonly string[] = ['H-1B Sponsorship'];

export const UNSUPPORTED_VISA_MESSAGE =
    'Thanks for your interest. We support H-1B transfers, but we are not able to accept H-1B sponsorship applications at this time.';

/**
 * Asked on both forms but never sent: an applicant outside the U.S. is stopped
 * in the browser and no application is created.
 */
export const APPLYING_FROM = {
    inside: 'Inside the U.S.',
    outside: 'Outside the U.S.',
} as const;

export const OUTSIDE_US_MESSAGE =
    'Thanks for your interest. At this time we can only consider candidates who are currently in the United States.';
