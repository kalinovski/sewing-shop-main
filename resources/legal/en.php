<?php

// Legal texts (en) from the consumer-rights brief (Store_Legal_Pages_KZ, revision 2).
// {placeholders} are filled from the seller details edited in the manager (App\Services\Legal\LegalData).
// Do not edit the wording without the owner's approval: changing it changes the document version.
return [
    'terms' => [
        'title' => 'Terms and Conditions',
        'sections' => [
            [
                'id' => 'seller',
                'title' => 'Seller and contact details',
                'items' => [
                    [
                        'p' => '{company_name} sells digital sewing patterns through {store_name} ({website_url}).',
                    ],
                    [
                        'label' => 'Registered address',
                        'value' => '{legal_address}',
                    ],
                    [
                        'label' => 'Business address',
                        'value' => '{actual_address}',
                    ],
                    [
                        'label' => 'Phone',
                        'value' => '{phone}',
                    ],
                    [
                        'label' => 'Email',
                        'value' => '{email}',
                    ],
                    [
                        'label' => 'Business hours',
                        'value' => '{working_hours}',
                    ],
                ],
            ],
            [
                'id' => 'ordering',
                'title' => 'Placing an order',
                'items' => [
                    [
                        'p' => 'These terms are our public offer to sell digital sewing patterns. Each product page describes the pattern, the files included and the price. You are purchasing PDF files. No finished item or paper pattern will be shipped.',
                    ],
                    [
                        'p' => 'Add the patterns to your cart, enter your details and review your order before paying. By paying, you accept these terms. The contract takes effect when we receive confirmation of successful payment.',
                    ],
                ],
            ],
            [
                'id' => 'payment',
                'title' => 'Payment and delivery',
                'items' => [
                    [
                        'p' => 'You can pay using {payment_methods}. You will see the total and currency before you pay. We are required to provide proof of purchase.',
                    ],
                    [
                        'p' => 'Once payment is confirmed, you will receive access to your files. Delivery method — {delivery_method}. Delivery time — {delivery_time}. Digital delivery is free. If you cannot download your files, contact {email}.',
                    ],
                ],
            ],
            [
                'id' => 'refunds',
                'title' => 'Warranty, refunds and complaints',
                'items' => [
                    [
                        'p' => 'Warranty period — {warranty_terms}. If you have not started downloading any file from a purchased pattern, you may cancel that item for a refund. Once you start downloading, we do not offer refunds or exchanges simply because you changed your mind, except where required by law.',
                    ],
                    [
                        'p' => 'To cancel, use the withdrawal option in your order or email {email}. For duplicate purchases, missing or damaged files, or content that differs from its description, contact us at {email} or {actual_address}. We will help restore access, provide a corrected file or issue a refund as appropriate. Your statutory rights remain unaffected.',
                    ],
                ],
            ],
            [
                'id' => 'rights',
                'title' => 'Consumer rights',
                'items' => [
                    [
                        'p' => 'You may contact us, the competent consumer protection authority or a body that handles consumer disputes out of court. You may also go to court. Contact details for the authority and out-of-court dispute resolution bodies are available on the official website of Kazakhstan’s Consumer Protection Committee ({authority_url}).',
                    ],
                ],
            ],
        ],
    ],
    'privacy' => [
        'title' => 'Privacy Policy',
        'sections' => [
            [
                'id' => 'controller',
                'title' => 'Who handles your data',
                'items' => [
                    [
                        'p' => '{company_name}, business identification number (BIN) {bin}, is the owner and operator of the personal data database. Contact us at {email}.',
                    ],
                ],
            ],
            [
                'id' => 'data',
                'title' => 'What we collect and why',
                'items' => [
                    [
                        'p' => 'We collect and process the following data — {personal_data_list}. We use this information to record consent, track file delivery, handle refunds, process orders and payments, provide access to files, respond to order enquiries and comply with the laws of Kazakhstan.',
                    ],
                ],
            ],
            [
                'id' => 'storage',
                'title' => 'Storage and sharing',
                'items' => [
                    [
                        'p' => 'We store personal data in a database located in Kazakhstan. Processing period — {data_processing_period}. We retain data for longer when required by law.',
                    ],
                    [
                        'label' => 'Sharing with third parties',
                        'value' => '{third_party_transfer}',
                    ],
                    [
                        'label' => 'Transfers to other countries',
                        'value' => '{cross_border_transfer}',
                    ],
                    [
                        'label' => 'Publication by us or third parties in publicly accessible sources',
                        'value' => '{public_data_distribution}',
                    ],
                ],
            ],
            [
                'id' => 'consent',
                'title' => 'Withdrawing consent',
                'items' => [
                    [
                        'p' => 'You can withdraw your consent by emailing {email}. We will stop processing your data within the time required by law unless the law requires continued storage or processing. If we cannot fulfil your request, we will explain why.',
                    ],
                ],
            ],
        ],
    ],
    'ui' => [
        'type' => 'Digital PDF sewing pattern. No physical item will be shipped.',
        'contents' => 'Included files — {product_contents}',
        'languages' => 'Instructions — {product_languages}',
        'print_formats' => 'Print formats — {print_formats}',
        'delivery' => 'Instant access after payment. No delivery fee.',
        'terms_link' => 'Terms and seller details',
        'warning' => 'Instant digital download. PDF sewing pattern only. No physical item will be shipped. You can cancel for a refund before you start downloading. Once downloading starts, change-of-mind refunds are unavailable unless required by law.',
        'refund_link' => 'Refund policy',
        'consent_privacy' => 'I consent to the collection and processing of my personal data as described in the Privacy Policy.',
        'consent_digital' => 'I expressly request immediate delivery of my digital files before the withdrawal period ends. I understand that I lose my right to withdraw once I start downloading, where permitted by law.',
        'error_digital' => 'Please confirm immediate digital delivery to continue.',
        'show_full_consent' => 'View full consent',
        'error_privacy' => 'Please confirm your consent to continue.',
        'accept_terms' => 'By paying, you agree to the Terms and Conditions.',
        'pay' => 'Pay {total_price}',
        'full_consent_title' => 'Full consent',
        'full_consent' => 'I, {customer_full_name}, consent to the collection and processing of the following personal data by {company_name}, BIN {bin} — {personal_data_list}. The purposes are recording consent, tracking file delivery, handling refunds, order fulfilment, payment processing, file delivery, order support and compliance with Kazakhstan law. This consent is valid for the following period — {consent_period}. Sharing with third parties — {third_party_transfer}. Cross-border transfers — {cross_border_transfer}. Publication in publicly accessible sources by the company or third parties — {public_data_distribution}. To withdraw consent, email {email}.',
        'email_subject' => 'Your order {order_number} is confirmed',
        'email_body' => 'Thank you for your purchase. Order details — {order_summary}. Total paid — {total_price}. You requested immediate delivery and acknowledged the effect of starting a download on your right to withdraw. Your terms and confirmations are included with this email. Open your order to download your PDFs or cancel an item before downloading it. View order — {order_url}. Need help? {email}',
        'download' => 'Download PDF',
        'withdraw' => 'Withdraw from contract here',
        'confirm_withdrawal' => 'Confirm withdrawal',
        'report_problem' => 'Report a problem',
        'status_received' => 'Withdrawal received',
        'status_review' => 'Under review',
        'status_refunded' => 'Refunded',
        'withdrawal_receipt' => 'We received your withdrawal notice for order {order_number} on {received_at}. Your notice — {withdrawal_details}. This confirms receipt only. We will notify you separately about your refund.',
        'eu_withdrawal' => 'If EU withdrawal rules apply, you have 14 days from the conclusion of the contract to withdraw without giving a reason. Send a clear statement to our email or postal address above, or use the online withdrawal function before the deadline. The model form is optional. We will refund payments due without undue delay and within 14 days of receiving your notice, using the same payment method unless otherwise agreed, at no cost to you. If you expressly request immediate delivery, acknowledge the loss of your withdrawal right and receive confirmation of the contract and your consent, you lose this right when you start downloading.',
        'model_form' => 'Model withdrawal form — Complete and return this form only if you wish to withdraw. To {company_name}, {actual_address}, {email}. I/We hereby give notice that I/we withdraw from the contract for the following digital content — ____. Ordered on ____ / received on ____. Name(s) ____. Address(es) ____. Signature(s) (paper only) ____. Date ____. Delete as appropriate.',
    ],
];
