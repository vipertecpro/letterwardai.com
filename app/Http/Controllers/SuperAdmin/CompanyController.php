<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/companies/index', [
            'companies' => Workspace::query()
                ->withCount(['users', 'projects'])
                ->latest()
                ->paginate(15)
                ->through(fn (Workspace $workspace): array => [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'email' => $workspace->company_email,
                    'website' => $workspace->company_website,
                    'status' => $workspace->status,
                    'plan' => $workspace->plan_name,
                    'users_count' => $workspace->users_count,
                    'projects_count' => $workspace->projects_count,
                    'creative_credits_this_month' => $workspace->usageRecords()
                        ->where('type', 'ai_credits_used')
                        ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                        ->sum('quantity'),
                    'created_at' => $workspace->created_at,
                ]),
        ]);
    }

    public function show(Request $request, Workspace $company): Response
    {
        abort_unless($request->user()->isSuperAdmin(), 403);

        return Inertia::render('super-admin/companies/show', [
            'company' => $company->loadCount(['users', 'projects']),
            'users' => $company->users()->latest('users.created_at')->limit(15)->get(['users.id', 'users.name', 'users.email', 'users.status', 'users.created_at']),
            'projects' => $company->projects()->latest()->limit(15)->get(['id', 'name', 'status', 'current_step', 'created_at']),
            'usage' => $company->usageRecords()->latest()->limit(15)->get(['id', 'type', 'quantity', 'created_at']),
        ]);
    }
}
