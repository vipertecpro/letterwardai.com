<?php

namespace App\Http\Controllers;

use App\Services\Billing\BillingSettingsService;
use App\Services\Billing\CountryPricingService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicPageController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('public/home');
    }

    public function features(): Response
    {
        return Inertia::render('public/features');
    }

    public function useCases(): Response
    {
        return Inertia::render('public/use-cases');
    }

    public function pricing(Request $request, CountryPricingService $pricing, BillingSettingsService $settings): Response
    {
        abort_unless((bool) $settings->get('enable_public_pricing_page'), 404);

        $country = $pricing->countryForRequest($request);

        return Inertia::render('public/pricing', [
            'countries' => $pricing->countryOptions(),
            'selectedCountry' => [
                'name' => $country->name,
                'iso2' => $country->iso2,
                'currency_code' => $country->currency_code,
                'currency_symbol' => $country->currency_symbol,
            ],
            'billingPlans' => $pricing->formattedPlans($country),
        ]);
    }

    public function faq(): Response
    {
        return Inertia::render('public/faq');
    }

    public function privacyPolicy(): Response
    {
        return Inertia::render('public/legal', [
            'title' => 'Privacy Policy',
            'description' => 'How Letterward AI collects, uses, protects, and retains account data, generated content, AI activity, and billing records.',
            'sections' => [
                [
                    'heading' => 'What Letterward AI does',
                    'body' => 'Letterward AI is an AI Content Studio that helps creators and businesses turn campaign ideas into generated posts, image concepts, video drafts, and downloadable assets.',
                ],
                [
                    'heading' => 'Data we collect',
                    'body' => 'We collect account details, company workspace information, project inputs, generated assets, usage records, billing records, cookies, and session data needed to run the service.',
                ],
                [
                    'heading' => 'Project content and AI activity',
                    'body' => 'Project briefs, generated posts, generated image concepts, video drafts, downloads, and limited AI request metadata may be stored so your workspace can review and manage campaign assets.',
                ],
                [
                    'heading' => 'How we use data',
                    'body' => 'We use data to provide workspace access, generate campaign assets, enforce plan limits, manage billing, improve reliability, respond to account requests, and protect the platform from abuse.',
                ],
                [
                    'heading' => 'Third-party processors',
                    'body' => 'Letterward AI may use third-party processors such as Stripe for payments, OpenAI for AI responses, infrastructure providers for hosting and storage, and email providers for transactional messages. Do not upload data your company is not authorized to process with these providers.',
                ],
                [
                    'heading' => 'Retention and deletion',
                    'body' => 'Companies may request data deletion through support. Deleted projects should remove associated generated asset records where technically possible. Audit logs may be retained for security, and billing records may be retained where required for legal, tax, accounting, or dispute purposes.',
                ],
                [
                    'heading' => 'Security and user responsibilities',
                    'body' => 'Letterward AI uses workspace isolation, private storage, role-based access, and audit logging. Users are responsible for using strong credentials, inviting only authorized team members, and adding only content they have rights to process.',
                ],
                [
                    'heading' => 'Contact and rights',
                    'body' => 'Contact Letterward AI to ask about access, correction, export, deletion, or privacy concerns. This policy is intended to be practical and transparent, not a substitute for legal review.',
                ],
            ],
        ]);
    }

    public function terms(): Response
    {
        return Inertia::render('public/legal', [
            'title' => 'Terms of Service',
            'description' => 'Terms for using Letterward AI as a business workspace for AI-assisted campaign content workflows.',
            'sections' => [
                [
                    'heading' => 'Use of Letterward AI',
                    'body' => 'Letterward AI is provided for campaign projects, generated posts, image concepts, video drafts, downloadable assets, and related workspace management features.',
                ],
                [
                    'heading' => 'Account responsibility',
                    'body' => 'You are responsible for your account, your company workspace, invited users, passwords, access controls, and all project content submitted by your team.',
                ],
                [
                    'heading' => 'Project content',
                    'body' => 'Your company is responsible for ensuring that it has the right to process campaign briefs, prompts, references, generated assets, and other content submitted to Letterward AI. Do not add unlawful content, malware, or content you are not authorized to process.',
                ],
                [
                    'heading' => 'AI output limitations',
                    'body' => 'Letterward AI provides AI-assisted document understanding. AI outputs may be incomplete, inaccurate, or based on limited uploaded context. Important outputs should be reviewed by qualified humans before business decisions are made.',
                ],
                [
                    'heading' => 'No professional advice',
                    'body' => 'Letterward AI does not provide legal, financial, regulatory, medical, compliance, or other professional advice. AI outputs should be reviewed by qualified professionals before relying on them for important decisions.',
                ],
                [
                    'heading' => 'Billing and subscriptions',
                    'body' => 'Plans, trials, subscriptions, invoices, payments, cancellations, and agreed billing arrangements are managed through the billing features shown in the product or confirmed directly with Letterward AI. Stripe payment success pages are not final confirmation; billing status is confirmed through server-side records and webhooks.',
                ],
                [
                    'heading' => 'Acceptable use',
                    'body' => 'You may not use Letterward AI to attack the service, bypass access controls, scrape or exfiltrate another company’s data, upload malicious files, overload AI systems, or use the platform for unlawful activity.',
                ],
                [
                    'heading' => 'Service availability and liability',
                    'body' => 'Letterward AI operates as a business software service and may experience maintenance windows, platform updates, or downtime. To the fullest extent allowed by law, Letterward AI is not responsible for indirect losses, business decisions made without human review, or content uploaded by users.',
                ],
            ],
        ]);
    }

    public function security(): Response
    {
        return Inertia::render('public/security');
    }
}
