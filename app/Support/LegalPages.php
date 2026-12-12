<?php

namespace App\Support;

/**
 * Text of the policy pages. Drafts: the owner should review them before going live.
 */
class LegalPages
{
    public const UPDATED = '12 December 2026';

    /**
     * @return array<string, mixed>|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'terms' => [
                'title' => 'Terms',
                'meta_title' => 'Terms of service',
                'lead' => 'The deal, in plain words. These terms apply to every service ordered from Stevent Andrean through this website, email or an invoice.',
                'sections' => [
                    ['heading' => 'Who we are', 'paras' => ['Stevent Andrean is a sole proprietorship (usaha perseorangan) registered in Indonesia, NIB 3108260070329, providing website development, web app development, digital editing and system analysis services. "We" means Stevent Andrean; "you" means the client ordering a service.']],
                    ['heading' => 'What you buy at checkout', 'paras' => ['Each service on this website has a starting price. When you check out, you pay that starting fee for the service you pick. Before any work starts, we confirm the scope, deliverables and timeline with you in writing. If your project needs more than the starting fee covers, we quote the extra in writing first, and you decide whether to go ahead.']],
                    ['heading' => 'Invoices', 'paras' => ['For work agreed with you directly, we send an invoice with its own payment link. The amount on it is the one we agreed in writing. You pay it through Duitku, and the invoice shows as paid once Duitku confirms the payment.']],
                    ['heading' => 'Prices and payment', 'list' => [
                        'All prices are in Indonesian Rupiah (IDR).',
                        'Payments on this website are processed by Duitku. You choose a payment method on the Duitku payment page.',
                        'Work starts after the payment is confirmed.',
                        'Any fee charged by the payment method is shown before you pay.',
                    ]],
                    ['heading' => 'Delivery and revisions', 'paras' => ['Work is delivered as agreed in writing, usually as a live website, a code repository or documents. The agreed scope states how many rounds of revisions are included. You review each delivery and confirm when you accept it.']],
                    ['heading' => 'Your materials', 'paras' => ['You confirm that you have the right to use the text, images, logos and data you give us for the project. We use them only for your project.']],
                    ['heading' => 'Ownership', 'paras' => ['Once the project is paid in full, you own the final deliverables made for you. Third-party software, fonts and services used in the project stay under their own licences. We may show the finished work in our portfolio unless you ask us not to.']],
                    ['heading' => 'Cancellation and refunds', 'paras' => ['Cancellations and refunds follow the Refund policy on this website.']],
                    ['heading' => 'Liability', 'paras' => ['We work with care, but we are not liable for losses caused by third-party hosting, payment or other services outside our control. Our total liability for a project is limited to the amount paid for that project.']],
                    ['heading' => 'Changes and governing law', 'paras' => ['We may update these terms. The version on this page when you order applies to your order. These terms are governed by the laws of the Republic of Indonesia.']],
                ],
            ],
            'privacy' => [
                'title' => 'Privacy',
                'meta_title' => 'Privacy policy',
                'lead' => 'What personal data we collect, why we need it, and what you can ask us to do with it.',
                'sections' => [
                    ['heading' => 'What we collect', 'list' => [
                        'Details you enter at checkout or send us: name, email address, phone number and business name.',
                        'Project details you share in your brief or during the project.',
                        'Order and payment status needed to issue invoices and keep records.',
                        'Basic technical data from your browser, such as pages visited, used to keep the site working.',
                    ]],
                    ['heading' => 'Payments', 'paras' => ['Payments are processed by Duitku. We do not receive or store your card numbers or banking login details. Duitku tells us whether a payment succeeded, the amount and its reference.']],
                    ['heading' => 'How we use it', 'paras' => ['We use your data only to reply to you, prepare quotes and invoices, deliver the project and meet our legal obligations. We do not sell your data or use it for advertising.']],
                    ['heading' => 'Who we share it with', 'paras' => ['Only with services needed to do the work, such as Duitku for payments and our email and hosting providers, and with authorities when the law requires it.']],
                    ['heading' => 'How long we keep it', 'paras' => ['We keep order and billing records for as long as tax and accounting rules require, and delete other data when it is no longer needed.']],
                    ['heading' => 'Your rights', 'paras' => ['You can ask to see, correct or delete your personal data by emailing us, in line with Indonesia\'s Personal Data Protection Law (UU No. 27 Tahun 2022).']],
                ],
            ],
            'refund' => [
                'title' => 'Refunds',
                'meta_title' => 'Refund policy',
                'lead' => 'What happens to your payment if a project is cancelled or not delivered.',
                'sections' => [
                    ['heading' => 'Before work starts', 'paras' => ['If you cancel after paying but before work has started, you get a full refund.']],
                    ['heading' => 'After work has started', 'paras' => ['If you cancel after work has started, the part of the payment for work not yet done is refunded. Work already delivered or in progress is not refunded.']],
                    ['heading' => 'If we cannot deliver', 'paras' => ['If we cancel the project or cannot deliver what was agreed, you get a full refund for the undelivered work.']],
                    ['heading' => 'Not refundable', 'list' => [
                        'Work you have accepted as delivered.',
                        'Third-party costs paid on your behalf, such as domains, hosting or paid plugins, once purchased.',
                    ]],
                    ['heading' => 'How to ask for a refund', 'paras' => ['Email us with your order number and the reason. We reply within 3 business days. Approved refunds are paid in Indonesian Rupiah to the original payment method or to a bank account in your name within 14 business days.']],
                ],
            ],
        ];
    }
}
