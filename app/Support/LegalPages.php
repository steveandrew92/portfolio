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
                    ['heading' => 'Quotes and invoices', 'paras' => ['Each service on this website has a starting price. Before any work starts, we agree the scope, deliverables, timeline and price with you in writing. We then send an invoice with its own payment link. The amount on it is the one we agreed. You pay it through Duitku, and the invoice shows as paid once Duitku confirms the payment.']],
                    ['heading' => 'Vouchers', 'list' => [
                        'A service voucher is prepaid credit for our services. You pay less than the voucher is worth: Rp 950.000 for Rp 1.000.000, Rp 4.850.000 for Rp 5.000.000, or Rp 9.700.000 for Rp 10.000.000.',
                        'A voucher can be used from 3, 7 or 14 days after purchase (for the Rp 1.000.000, Rp 5.000.000 and Rp 10.000.000 vouchers respectively), and expires 12 months after purchase.',
                        'You use a voucher by entering its code on an invoice payment page. Buying a voucher does not book a start date: we agree the scope and timing first, as for any project.',
                        'Only one voucher can be used per payment. If the invoice is bigger than the voucher, you pay the rest.',
                        'If the voucher is worth more than the invoice, the rest of its value is forfeited. The payment page shows how much would be forfeited and asks you to confirm before the voucher is used.',
                        'A voucher can only be used for our services. It cannot be exchanged for cash or refunded, whether or not it has been used.',
                        'Keep your voucher code safe. Anyone who has the code can use it.',
                    ]],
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
                        'Details you enter when you pay, buy a voucher or send us a brief: name, email address, phone number and business name.',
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
                        'Voucher value forfeited because the voucher was worth more than the invoice it paid.',
                    ]],
                    ['heading' => 'Vouchers', 'paras' => ['Vouchers are not refundable. Once paid, a voucher cannot be exchanged for cash, whether or not it has been used. A voucher that has been used counts as payment for that invoice, so the rules above apply to the work it paid for.']],
                    ['heading' => 'How to ask for a refund', 'paras' => ['Email us with your order number and the reason. We reply within 3 business days. Approved refunds are paid in Indonesian Rupiah to the original payment method or to a bank account in your name within 14 business days.']],
                ],
            ],
        ];
    }
}
