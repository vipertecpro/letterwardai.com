import {
    BarChart3,
    Building2,
    CheckCircle2,
    ClipboardList,
    FileArchive,
    FileSearch,
    History,
    LockKeyhole,
    MessageSquareText,
    ShieldCheck,
} from 'lucide-react';

export const features = [
    {
        icon: MessageSquareText,
        title: 'AI Content Studio',
        description:
            'Create projects that guide generated posts, images, videos, and downloadable campaign assets.',
        benefit: 'Campaign assets stay tied to the project brief.',
    },
    {
        icon: FileSearch,
        title: 'Generated Asset Review',
        description:
            'Letterward AI keeps generated posts, images, and videos easy to review before download.',
        benefit: 'Generated assets stay reviewable before publishing.',
    },
    {
        icon: ClipboardList,
        title: 'Campaign Project Studio',
        description:
            'Turn scattered campaign ideas into a controlled workspace for content production.',
        benefit:
            'Campaign direction becomes easier to reuse without scattered requests.',
    },
    {
        icon: LockKeyhole,
        title: 'Secure Workspaces',
        description:
            'Each company workspace keeps users, projects, assets, usage, and settings separated.',
        benefit: 'Campaign work stays separated by workspace boundary.',
    },
    {
        icon: LockKeyhole,
        title: 'Workspace Access',
        description:
            'Keep company project access focused on the current content workflow.',
        benefit:
            'Workspace activity stays organized without exposing collaboration controls.',
    },
    {
        icon: History,
        title: 'Project History',
        description:
            'Keep a record of projects and generated assets so businesses can revisit campaign work.',
        benefit: 'Content workflows remain easier to review internally.',
    },
    {
        icon: FileArchive,
        title: 'Downloadable Assets',
        description:
            'Generate campaign assets from project briefs without a custom build.',
        benefit: 'Posts, images, videos, and downloads stay in one workflow.',
    },
    {
        icon: CheckCircle2,
        title: 'Feedback System',
        description: 'Review generated campaign assets before publishing.',
        benefit: 'Asset quality stays visible before final use.',
    },
    {
        icon: BarChart3,
        title: 'Usage Tracking',
        description:
            'Monitor projects, generated assets, downloads, and plan limits from settings.',
        benefit:
            'Admins understand adoption, limits, and monthly studio activity.',
    },
    {
        icon: ShieldCheck,
        title: 'Admin Controls',
        description: 'Manage company limits, projects, and workspace settings.',
        benefit: 'Growing businesses can keep content operations visible.',
    },
];

export const useCases = [
    {
        icon: MessageSquareText,
        title: 'Campaign Launch Studio',
        audience: 'Creators and Founders',
        problem:
            'Creators need to turn raw campaign ideas into useful posts, images, videos, and downloadable assets without switching tools.',
        solution:
            'Letterward AI helps businesses generate posts, images, video, and assets from one project brief.',
        examples: [
            'What is the campaign angle?',
            'What post should we publish first?',
            'What assets are ready to download?',
        ],
    },
    {
        icon: MessageSquareText,
        title: 'Support Content Campaigns',
        audience: 'Customer Support and Operations',
        problem:
            'Support operations need quick product education content and announcement assets from current campaign direction.',
        solution:
            'Letterward AI helps support operators create campaign copy and visual assets for product updates.',
        examples: [
            'What update should we announce?',
            'Which image concept fits this campaign?',
            'What video can summarize this launch?',
        ],
    },
    {
        icon: ClipboardList,
        title: 'Operations Campaign Assets',
        audience: 'Operations',
        problem:
            'Operations workflows need repeatable content for launches, hiring, updates, and internal announcements.',
        solution:
            'Letterward AI helps operators move from idea to generated post, images, and video.',
        examples: [
            'What should the launch post say?',
            'Which image style fits this campaign?',
            'Which assets can we download?',
        ],
    },
    {
        icon: ShieldCheck,
        title: 'Approval-Ready Campaign Review',
        audience: 'Review Workflows',
        problem:
            'Businesses with review requirements need campaign assets that stay organized for approval before publishing.',
        solution:
            'Letterward AI keeps generated copy, images, video, and downloads attached to the project that created them.',
        examples: [
            'What needs review before publishing?',
            'Which assets are selected?',
            'What should be regenerated?',
        ],
    },
    {
        icon: FileSearch,
        title: 'Approved Sales Enablement',
        audience: 'Sales and Revenue',
        problem:
            'Sales operators need campaign posts and visuals for launches, offers, and product education.',
        solution:
            'Letterward AI helps sales workflows generate product campaign posts, images, and video assets.',
        examples: [
            'What product angle should we use?',
            'What call to action fits this campaign?',
            'Which assets are ready for sales?',
        ],
    },
    {
        icon: Building2,
        title: 'Client Campaign Workspace',
        audience: 'Agencies and Consultants',
        problem:
            'Consultants manage multiple client campaigns and need separate project workspaces for generated assets.',
        solution:
            'Letterward AI can organize client campaign projects by workspace and reduce repetitive setup work.',
        examples: [
            'What does this client campaign need?',
            'Which generated post is strongest?',
            'Which assets should the client download?',
        ],
    },
];

export const faqs = [
    {
        question: 'What is Letterward AI?',
        answer: 'Letterward AI is an AI Content Studio that helps businesses generate campaign posts, images, videos, and downloadable assets from projects.',
    },
    {
        question: 'Does Letterward AI replace the project workflow?',
        answer: 'No. The normal user workflow stays focused on Projects, generated posts, generated images, generated video, and downloads.',
    },
    {
        question: 'What assets are generated?',
        answer: 'Letterward AI supports generated posts, generated images, generated video, and asset downloads.',
    },
    {
        question: 'Does Letterward AI support collaboration?',
        answer: 'Letterward AI currently keeps the product focused on company projects, generated posts, images, video, and downloads.',
    },
    {
        question: 'Can Letterward AI replace human review?',
        answer: 'No. Letterward AI helps generate and organize campaign assets, but users should review outputs before publishing or making business decisions.',
    },
    {
        question: 'Is company data separated?',
        answer: 'Yes. Each company workspace has isolated users, projects, assets, and usage data.',
    },
    {
        question: 'Can Letterward AI be customized?',
        answer: 'Letterward AI supports company workspaces, projects, generated posts, images, video, downloads, and usage visibility. For advanced workflow needs, contact Letterward AI to discuss implementation options.',
    },
];

export const pricingPlans = [
    {
        id: 'free-trial',
        name: 'Free Trial',
        price: '₹0/month',
        description:
            'For trying a small campaign workflow before choosing a paid plan.',
        cta: 'Try Free Trial',
        features: [
            '1 campaign project',
            '1 generated post',
            'Limited generated images',
            'Video draft preview',
            'Download assets',
        ],
    },
    {
        id: 'starter',
        name: 'Starter',
        price: '₹999/month',
        description:
            'For creators and small businesses that want campaign assets from a focused AI Content Studio.',
        cta: 'Start with Starter',
        features: [
            '1 company workspace',
            'Up to 3 users',
            'Up to 50 projects',
            '1,000 studio actions/month',
            'Generated posts',
            'Asset review',
            'Project history',
        ],
    },
    {
        id: 'business',
        name: 'Business',
        price: '₹9,999/month',
        description:
            'For growing businesses that need higher project and generation capacity.',
        cta: 'Choose Business',
        popular: true,
        features: [
            'Up to 15 users',
            'Up to 500 projects',
            '10,000 studio actions/month',
            'Workspace controls',
            'Usage tracking',
            'Priority asset generation',
            'Admin controls',
            'Email support',
        ],
    },
];

export const demoUseCases = [
    'Campaign content studio',
    'Customer support campaign',
    'Asset review workflow',
    'Operations campaign',
    'Product campaign studio',
    'Consultant/client campaign workspace',
    'Other',
];

export const companySizes = ['1-10', '11-50', '51-200', '201-500', '501+'];
